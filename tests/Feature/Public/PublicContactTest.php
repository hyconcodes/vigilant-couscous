<?php

use App\Enums\SettingKey;
use App\Mail\ContactMessage;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('sends the contact form to the env contact email first', function () {
    Mail::fake();
    config(['legal.contact_email' => 'env@public.test']);
    Setting::set(SettingKey::ContactEmail, 'settings@public.test');

    Livewire::test('contact-form')
        ->set('name', 'Tobi')
        ->set('email', 'tobi@example.com')
        ->set('message', 'I need help choosing my first Build.')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('env@public.test'));
});

it('falls back to the settings contact email', function () {
    Mail::fake();
    config(['legal.contact_email' => null]);
    Setting::set(SettingKey::ContactEmail, 'settings@public.test');

    Livewire::test('contact-form')
        ->set('name', 'Tobi')
        ->set('email', 'tobi@example.com')
        ->set('message', 'I need help choosing my first Build.')
        ->call('send')
        ->assertHasNoErrors();

    Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('settings@public.test'));
});

it('explains when no contact email is configured', function () {
    config(['legal.contact_email' => null]);
    Setting::set(SettingKey::ContactEmail, null);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('Contact email is not configured yet');
});
