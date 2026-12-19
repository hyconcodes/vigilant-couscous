<?php

use App\Enums\BugStatus;
use App\Mail\BugReportSubmitted;
use App\Models\AuditLog;
use App\Models\BugReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
    config(['legal.contact_email' => 'support@praxcamp.test']);

    $this->user = User::factory()->create();
});

it('lets a learner submit a bug with a screenshot', function () {
    Livewire::actingAs($this->user)
        ->test('pages::report-bug')
        ->set('subject', 'Checkpoint did not save')
        ->set('description', 'I ticked every checkpoint and pressed Mark step done, but it stayed on Step 2.')
        ->set('errorOutput', 'POST /livewire/update 500')
        ->set('pageUrl', 'https://praxcamp.test/learn/your-first-git-project')
        ->set('screenshot', UploadedFile::fake()->image('error.png', 900, 600))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);

    $report = BugReport::query()->sole();

    expect($report->user_id)->toBe($this->user->id)
        ->and($report->status)->toBe(BugStatus::Open)
        ->and($report->error_output)->toBe('POST /livewire/update 500')
        ->and($report->hasScreenshot())->toBeTrue();

    Storage::disk('local')->assertExists($report->screenshot_path);

    Mail::assertQueued(BugReportSubmitted::class, fn (BugReportSubmitted $mail): bool => $mail->report->is($report));
});

it('accepts a report without a screenshot', function () {
    Livewire::actingAs($this->user)
        ->test('pages::report-bug')
        ->set('subject', 'Page looks broken')
        ->set('description', 'The Explore grid overlaps the footer on my phone.')
        ->call('submit')
        ->assertHasNoErrors();

    expect(BugReport::query()->count())->toBe(1)
        ->and(BugReport::query()->sole()->screenshot_path)->toBeNull();
});

it('requires a title and a description', function () {
    Livewire::actingAs($this->user)
        ->test('pages::report-bug')
        ->call('submit')
        ->assertHasErrors(['subject', 'description']);

    expect(BugReport::query()->count())->toBe(0);
});

it('rejects a file that is not an image', function () {
    Livewire::actingAs($this->user)
        ->test('pages::report-bug')
        ->set('subject', 'Broken export')
        ->set('description', 'The CSV export fails every time I click it.')
        ->set('screenshot', UploadedFile::fake()->create('invoice.pdf', 200, 'application/pdf'))
        ->call('submit')
        ->assertHasErrors('screenshot');

    expect(BugReport::query()->count())->toBe(0);
});

it('redirects guests to login', function () {
    $this->get(route('bugs.create'))->assertRedirect(route('login'));
});

it('shows the report with the person to the superadmin', function () {
    $admin = User::factory()->superadmin()->create();
    $report = BugReport::query()->create([
        'user_id' => $this->user->id,
        'subject' => 'Checkout button does nothing',
        'description' => 'Nothing happens when I press pay.',
        'status' => BugStatus::Open,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.bugs.index'))
        ->assertOk()
        ->assertSee('Checkout button does nothing')
        ->assertSee($this->user->email);

    $this->actingAs($admin)
        ->get(route('admin.bugs.show', $report))
        ->assertOk()
        ->assertSee('Checkout button does nothing')
        ->assertSee($this->user->email);
});

it('forbids learners from the admin bug pages', function () {
    $report = BugReport::query()->create([
        'user_id' => $this->user->id,
        'subject' => 'Something',
        'description' => 'Something happened here.',
        'status' => BugStatus::Open,
    ]);

    $this->actingAs($this->user)->get(route('admin.bugs.index'))->assertForbidden();
    $this->actingAs($this->user)->get(route('admin.bugs.show', $report))->assertForbidden();
    $this->actingAs($this->user)->get(route('admin.bugs.screenshot', $report))->assertForbidden();
});

it('lets the superadmin resolve a report and leave a note', function () {
    $admin = User::factory()->superadmin()->create();
    $report = BugReport::query()->create([
        'user_id' => $this->user->id,
        'subject' => 'Save fails',
        'description' => 'The save button spins forever.',
        'status' => BugStatus::Open,
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.bugs.show', ['bugReport' => $report])
        ->call('setStatus', 'resolved')
        ->assertHasNoErrors();

    $report->refresh();

    expect($report->status)->toBe(BugStatus::Resolved)
        ->and($report->resolved_at)->not->toBeNull()
        ->and($report->resolved_by)->toBe($admin->id)
        ->and(AuditLog::query()->where('action', 'bug.status')->exists())->toBeTrue();

    Livewire::actingAs($admin)
        ->test('pages::admin.bugs.show', ['bugReport' => $report])
        ->set('adminNote', 'Fixed in deploy d7fef9d.')
        ->call('saveNote')
        ->assertHasNoErrors();

    expect($report->fresh()->admin_note)->toBe('Fixed in deploy d7fef9d.');
});

it('serves the screenshot to a superadmin only', function () {
    $admin = User::factory()->superadmin()->create();

    $report = BugReport::query()->create([
        'user_id' => $this->user->id,
        'subject' => 'Screenshot',
        'description' => 'See attached.',
        'status' => BugStatus::Open,
        'screenshot_path' => 'bug-reports/1/test.png',
    ]);

    Storage::disk('local')->put('bug-reports/1/test.png', 'fake-image-bytes');

    $this->actingAs($admin)
        ->get(route('admin.bugs.screenshot', $report))
        ->assertOk();

    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('admin.bugs.screenshot', $report))
        ->assertForbidden();
});
