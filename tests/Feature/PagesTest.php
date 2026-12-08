<?php

use App\Enums\SettingKey;
use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('renders the landing page with the configured platform name', function () {
    Setting::set(SettingKey::PlatformName, 'Praxmind Test');
    Setting::set(SettingKey::AssistantName, 'Ava');

    $this->get('/')
        ->assertOk()
        ->assertSee('Praxmind Test')
        ->assertSee('Ask Ava');
});

it('uses the default Beth identity when no custom assistant is set', function () {
    expect(app(PlatformSettings::class)->assistantName())->toBe('Beth')
        ->and(app(PlatformSettings::class)->assistantAvatarUrl())->toContain('images/beth-avatar.svg');
});

it('renders the about and contact pages', function () {
    $this->get('/about')->assertOk();
    $this->get('/contact')->assertOk();
});

it('sends a contact message to the configured email', function () {
    Mail::fake();

    Setting::set(SettingKey::ContactEmail, 'hello@praxmind.app');

    expect(app(PlatformSettings::class)->contactEmail())->toBe('hello@praxmind.app');

    Livewire::test('pages::contact')
        ->set('name', 'Tobi')
        ->set('email', 'tobi@example.com')
        ->set('message', 'I need help choosing my first Build.')
        ->call('send')
        ->assertHasNoErrors();

    Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('hello@praxmind.app'));
});

it('blocks the contact form when no email is configured', function () {
    Setting::set(SettingKey::ContactEmail, null);

    Livewire::test('pages::contact')
        ->set('name', 'Tobi')
        ->set('email', 'tobi@example.com')
        ->set('message', 'I need help choosing my first Build.')
        ->call('send')
        ->assertHasErrors('message');
});

it('protects authenticated and admin routes', function () {
    $learner = User::factory()->create();

    $this->get('/settings')->assertRedirect('/login');

    $this->actingAs($learner)
        ->get('/admin')
        ->assertForbidden();
});
