<?php

use App\Actions\Community\ToggleFollow;
use App\Actions\Payments\CreateOrder;
use App\Actions\Payments\MarkOrderPaid;
use App\Enums\Currency;
use App\Models\Build;
use App\Models\Comment;
use App\Models\Step;
use App\Models\User;
use App\Notifications\WebPushNotification;
use App\Support\Notifications\NotificationPreferences;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('stores and removes a push subscription', function () {
    $user = User::factory()->subscribed()->create();
    $this->actingAs($user);

    $this->postJson(route('push.subscribe'), [
        'endpoint' => 'https://push.example.test/subscription/abc',
        'key' => 'p256dh-key',
        'token' => 'auth-token',
        'content_encoding' => 'aes128gcm',
    ])->assertOk();

    $this->assertDatabaseHas('push_subscriptions', [
        'subscribable_type' => User::class,
        'subscribable_id' => $user->id,
        'endpoint' => 'https://push.example.test/subscription/abc',
    ]);

    $this->postJson(route('push.unsubscribe'), [
        'endpoint' => 'https://push.example.test/subscription/abc',
    ])->assertOk();

    $this->assertDatabaseMissing('push_subscriptions', [
        'endpoint' => 'https://push.example.test/subscription/abc',
    ]);
});

it('saves notification preferences from settings', function () {
    $user = User::factory()->withProfile()->create();
    $this->actingAs($user);

    Livewire::test('push-settings')
        ->set('preferences.comment_reply', false)
        ->set('preferences.sale_made', false)
        ->call('save')
        ->assertHasNoErrors();

    expect(NotificationPreferences::allows($user->fresh(), 'comment_reply'))->toBeFalse()
        ->and(NotificationPreferences::allows($user->fresh(), 'sale_made'))->toBeFalse()
        ->and(NotificationPreferences::allows($user->fresh(), 'new_follower'))->toBeTrue();
});

it('notifies a user when someone follows them', function () {
    Notification::fake();

    $follower = User::factory()->subscribed()->create();
    $following = User::factory()->subscribed()->create();

    app(ToggleFollow::class)->handle($follower, $following);

    Notification::assertSentTo(
        $following,
        WebPushNotification::class,
        fn (WebPushNotification $notification): bool => $notification->type === 'new_follower',
    );
});

it('notifies the parent author when someone replies to a Step comment', function () {
    Notification::fake();

    $owner = User::factory()->subscribed()->create();
    $replier = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    $parent = Comment::factory()->create([
        'user_id' => $owner->id,
        'commentable_type' => Step::class,
        'commentable_id' => $step->id,
    ]);

    $this->actingAs($replier);

    Livewire::test('step-comments', ['step' => $step])
        ->call('reply', $parent->id)
        ->set('body', 'This is a helpful reply.')
        ->call('post')
        ->assertHasNoErrors();

    Notification::assertSentTo(
        $owner,
        WebPushNotification::class,
        fn (WebPushNotification $notification): bool => $notification->type === 'comment_reply',
    );
});

it('notifies buyer and publisher on a paid order and respects opt out', function () {
    Notification::fake();
    Mail::fake();

    $mentor = User::factory()->mentor()->withProfile()->create();
    $buyer = User::factory()->subscribed()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid(1250000)->create();

    $mentor->profile->forceFill([
        'notification_preferences' => ['sale_made' => false],
    ])->save();

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);

    Notification::assertSentTo(
        $buyer,
        WebPushNotification::class,
        fn (WebPushNotification $notification): bool => $notification->type === 'purchase_receipt',
    );

    Notification::assertNotSentTo(
        $mentor,
        WebPushNotification::class,
        fn (WebPushNotification $notification): bool => $notification->type === 'sale_made',
    );
});

it('ships the PWA manifest and service worker', function () {
    expect(file_exists(public_path('manifest.webmanifest')))->toBeTrue()
        ->and(file_exists(public_path('sw.js')))->toBeTrue();

    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest['name'])->toBe('Praxcamp')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['icons'])->not->toBeEmpty();
});
