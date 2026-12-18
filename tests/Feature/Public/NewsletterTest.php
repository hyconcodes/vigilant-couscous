<?php

use App\Models\NewsletterSubscriber;
use App\Models\User;

it('shows the learning tips signup in the public footer', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Get learning tips and updates')
        ->assertSee('Subscribe');
});

it('stores a footer subscriber and avoids duplicates', function () {
    $this->post(route('newsletter.subscribe'), [
        'newsletter_email' => 'Reader@Example.com',
    ])->assertRedirect();

    $this->assertDatabaseHas('newsletter_subscribers', [
        'email' => 'reader@example.com',
        'source' => 'footer',
    ]);

    $this->post(route('newsletter.subscribe'), [
        'newsletter_email' => 'reader@example.com',
    ])->assertRedirect();

    expect(NewsletterSubscriber::query()->where('email', 'reader@example.com')->count())->toBe(1);
});

it('rejects an invalid footer email', function () {
    $this->from(route('home'))
        ->post(route('newsletter.subscribe'), [
            'newsletter_email' => 'not-an-email',
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('newsletter_email');
});

it('lets an admin see and export learning tips subscribers', function () {
    $admin = User::factory()->superadmin()->create();
    $subscriber = NewsletterSubscriber::factory()->create([
        'email' => 'tips@example.com',
        'subscribed_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.subscribers.index'))
        ->assertOk()
        ->assertSee('tips@example.com');

    $export = $this->actingAs($admin)->get(route('admin.subscribers.export'));

    $export->assertOk();

    expect($export->streamedContent())->toContain($subscriber->email);
});

it('blocks non-admins from the subscriber list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.subscribers.index'))
        ->assertForbidden();
});
