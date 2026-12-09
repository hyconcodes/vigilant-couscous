<?php

use App\Actions\Community\ReportContent;
use App\Enums\CommentStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\Report;
use App\Models\User;
use Livewire\Livewire;

it('reports content and blocks self reports', function () {
    $reporter = User::factory()->create();
    $comment = Comment::factory()->create();

    $report = app(ReportContent::class)->handle($reporter, $comment, ReportReason::Spam, 'Looks like an ad.');

    expect($report->status)->toBe(ReportStatus::Open)
        ->and($report->reason)->toBe('spam');

    expect(fn () => app(ReportContent::class)->handle($comment->user, $comment, ReportReason::Spam))
        ->toThrow(InvalidArgumentException::class);
});

it('sends a report from the report button', function () {
    $reporter = User::factory()->create();
    $comment = Comment::factory()->create();
    $this->actingAs($reporter);

    Livewire::test('report-button', ['reportable' => $comment])
        ->call('openModal')
        ->assertSet('open', true)
        ->set('reason', 'harassment')
        ->set('details', 'This targets another learner.')
        ->call('report')
        ->assertHasNoErrors()
        ->assertSet('open', false);

    expect(Report::query()->where('reporter_id', $reporter->id)->where('reportable_id', $comment->id)->exists())->toBeTrue();
});

it('lets an admin hide reported content', function () {
    $admin = User::factory()->superadmin()->create();
    $comment = Comment::factory()->create();
    $report = Report::factory()->create([
        'reportable_type' => Comment::class,
        'reportable_id' => $comment->id,
    ]);

    $this->actingAs($admin);

    Livewire::test('pages::admin.reports.index')
        ->call('hide', $report->id)
        ->assertHasNoErrors();

    expect($comment->fresh()->status)->toBe(CommentStatus::Hidden)
        ->and($report->fresh()->status)->toBe(ReportStatus::Resolved)
        ->and($report->fresh()->reviewed_by)->toBe($admin->id);
});

it('lets an admin dismiss a report', function () {
    $admin = User::factory()->superadmin()->create();
    $report = Report::factory()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.reports.index')
        ->call('dismiss', $report->id)
        ->assertHasNoErrors();

    expect($report->fresh()->status)->toBe(ReportStatus::Dismissed);
});

it('forbids non-admins from the reports queue', function () {
    $mentor = User::factory()->mentor()->create();

    $this->actingAs($mentor)
        ->get(route('admin.reports.index'))
        ->assertForbidden();
});
