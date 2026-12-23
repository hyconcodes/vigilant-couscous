<?php

use App\Enums\SettingKey;
use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('renders the landing page with the configured platform name', function () {
    Setting::set(SettingKey::PlatformName, 'Praxcamp Test');

    $this->get('/')
        ->assertOk()
        ->assertSee('Praxcamp Test')
        ->assertSee('Start from zero. Learn by building')
        ->assertSee('<title>Praxcamp Test: Start from Zero. Learn by Building</title>', false)
        ->assertSee('Small steps, real projects, and a portfolio you can share.')
        ->assertDontSee('Ask Ava');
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
    config(['legal.contact_email' => null]);

    Setting::set(SettingKey::ContactEmail, 'hello@praxcamp.app');

    expect(app(PlatformSettings::class)->contactEmail())->toBe('hello@praxcamp.app');

    Livewire::test('contact-form')
        ->set('name', 'Tobi')
        ->set('email', 'tobi@example.com')
        ->set('message', 'I need help choosing my first Build.')
        ->call('send')
        ->assertHasNoErrors();

    Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('hello@praxcamp.app'));
});

it('blocks the contact form when no email is configured', function () {
    config(['legal.contact_email' => null]);
    Setting::set(SettingKey::ContactEmail, null);

    Livewire::test('contact-form')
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

it('shows the main public navigation and configured social links', function () {
    Setting::set(SettingKey::PlatformName, 'Praxcamp Test');
    Setting::set(SettingKey::SocialInstagram, 'https://instagram.com/praxcamp');
    Setting::set(SettingKey::SocialLinks, [
        ['label' => 'Substack', 'url' => 'https://example.com/substack'],
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee(route('explore'))
        ->assertSee(route('community.index'))
        ->assertSee(route('about'))
        ->assertSee(route('contact'))
        ->assertSee('https://instagram.com/praxcamp')
        ->assertSee('Substack');

    $this->get('/about')
        ->assertOk()
        ->assertSee('Find us online')
        ->assertSee('Instagram')
        ->assertSee('Substack');
});

it('markets the pass model as a focused deadline', function () {
    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('A pass is a finish line, not a subscription.')
        ->assertSee('Your hours')
        ->assertSee('Your rhythm')
        ->assertSee('Your finish line')
        ->assertSee('Is a pass a subscription?')
        ->assertSee('What if I don');
});
