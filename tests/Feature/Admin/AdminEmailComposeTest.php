<?php

use App\Enums\AdminEmailStatus;
use App\Jobs\SendAdminEmail;
use App\Mail\AdminBroadcastEmail;
use App\Models\AdminEmail;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('lets an admin compose to users, mentors and subscribers', function () {
    Queue::fake();
    Storage::fake('r2');

    $admin = User::factory()->superadmin()->create();
    $learner = User::factory()->create(['email' => 'learner@example.com']);
    $mentor = User::factory()->mentor()->create(['email' => 'mentor@example.com']);
    $subscriber = NewsletterSubscriber::factory()->create(['email' => 'tips@example.com']);

    $this->actingAs($admin);

    Livewire::test('pages::admin.emails.index')
        ->set('subject', 'A small update')
        ->set('body', "Hello,\n\nHere is something useful.")
        ->set('selectedUserIds', [$learner->id, $mentor->id])
        ->set('selectedSubscriberIds', [$subscriber->id])
        ->set('attachments', [UploadedFile::fake()->image('flyer.png')])
        ->call('send')
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    $campaign = AdminEmail::query()->firstOrFail();

    expect($campaign->recipients_count)->toBe(3)
        ->and(collect($campaign->recipients)->pluck('email')->all())->toContain(
            'learner@example.com',
            'mentor@example.com',
            'tips@example.com',
        )
        ->and($campaign->attachments)->toHaveCount(1)
        ->and(Storage::disk('r2')->exists($campaign->attachments[0]['path']))->toBeTrue();

    Queue::assertPushed(SendAdminEmail::class);
});

it('renders attached images in the email preview', function () {
    Storage::fake('r2');

    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    $component = Livewire::test('pages::admin.emails.index')
        ->set('subject', 'A visual update')
        ->set('body', 'Take a look at this.')
        ->set('attachments', [UploadedFile::fake()->image('flyer.png')])
        ->assertSee('flyer.png')
        ->assertSee('Attachments (1)');

    $attachment = $component->get('attachments')[0];

    expect($component->instance()->attachmentPreviewUrl($attachment))->toBeString()
        ->and($component->instance()->attachmentIsImage($attachment))->toBeTrue();
});

it('queues the campaign mail for each recipient', function () {
    Mail::fake();

    $campaign = AdminEmail::factory()->create([
        'recipients' => [
            ['email' => 'one@example.com', 'name' => 'One'],
            ['email' => 'two@example.com', 'name' => 'Two'],
        ],
        'recipients_count' => 2,
    ]);

    (new SendAdminEmail($campaign->id))->handle();

    Mail::assertQueued(AdminBroadcastEmail::class, 2);

    expect($campaign->fresh()->status)->toBe(AdminEmailStatus::Sent)
        ->and($campaign->fresh()->sent_at)->not->toBeNull();
});

it('blocks non-admins from the compose screen', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.emails.index'))
        ->assertForbidden();
});
