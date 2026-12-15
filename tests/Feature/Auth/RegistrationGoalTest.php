<?php

use App\Models\User;
use Livewire\Livewire;

it('sends a new email registration to the quiz when a goal is waiting', function () {
    $this->withSession(['pending_goal' => 'Learn CSS']);

    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->set('username', 'amaka_goal')
        ->set('email', 'amaka.goal@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('quiz.show'));

    expect(User::query()->where('email', 'amaka.goal@example.com')->exists())->toBeTrue()
        ->and(session('pending_goal'))->toBe('Learn CSS');
});
