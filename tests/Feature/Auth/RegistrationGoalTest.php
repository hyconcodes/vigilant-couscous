<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('keeps the goal while sending a new email registration to verification', function () {
    Notification::fake();

    $this->withSession(['pending_goal' => 'Learn CSS']);

    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->set('username', 'amaka_goal')
        ->set('email', 'amaka.goal@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    expect(User::query()->where('email', 'amaka.goal@example.com')->exists())->toBeTrue()
        ->and(session('pending_goal'))->toBe('Learn CSS');
});
