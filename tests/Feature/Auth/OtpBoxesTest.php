<?php

use App\Models\User;
use Livewire\Livewire;

it('renders six one-time-code boxes on the verification screen', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    session()->put('pending_verification_user_id', $user->id);

    $html = Livewire::test('pages::auth.verify-email')->html();

    expect(substr_count($html, 'id="code-digit-'))->toBe(6)
        ->and($html)->toContain('aria-label="Digit 1 of 6"')
        ->and($html)->toContain('aria-label="Digit 6 of 6"')
        ->and($html)->toContain('wire:model="code"')
        ->and($html)->toContain('autocomplete="one-time-code"')
        ->and($html)->toContain('x-data="otpInput(');
});
