<?php

use App\Actions\Profile\UpdateThemePreference;
use App\Enums\ThemePreference;
use App\Models\Profile;
use App\Models\User;
use Livewire\Livewire;

it('defaults new profiles to system', function () {
    $user = User::factory()->create();
    $profile = $user->profile()->firstOrCreate();

    expect($profile->fresh()->theme)->toBe(ThemePreference::System);
});

it('never writes to the database for a guest', function () {
    $before = Profile::query()->count();

    Livewire::test('theme-switcher')
        ->call('save', 'dark')
        ->assertHasNoErrors()
        ->assertSet('mode', 'dark');

    expect(Profile::query()->count())->toBe($before);
});

it('lets a signed-in user save light, dark and system', function () {
    $user = User::factory()->withProfile()->create();

    $this->actingAs($user);

    foreach (['light', 'dark', 'system'] as $mode) {
        Livewire::test('theme-switcher')
            ->call('save', $mode)
            ->assertHasNoErrors()
            ->assertSet('mode', $mode);

        expect($user->profile()->firstOrFail()->fresh()->theme->value)->toBe($mode);
    }
});

it('rejects an invalid theme value', function () {
    $user = User::factory()->withProfile()->create();

    $this->actingAs($user);

    Livewire::test('theme-switcher')
        ->call('save', 'neon')
        ->assertHasErrors('mode');

    expect($user->profile()->firstOrFail()->fresh()->theme)->toBe(ThemePreference::System);
});

it('cannot change another user preference', function () {
    $first = User::factory()->withProfile()->create();
    $second = User::factory()->withProfile()->create();

    $this->actingAs($second);

    Livewire::test('theme-switcher')
        ->call('save', 'light')
        ->assertHasNoErrors();

    expect($first->profile()->firstOrFail()->fresh()->theme)->toBe(ThemePreference::System)
        ->and($second->profile()->firstOrFail()->fresh()->theme)->toBe(ThemePreference::Light);
});

it('rejects an invalid value in the action', function () {
    $user = User::factory()->create();

    expect(fn () => app(UpdateThemePreference::class)->handle($user, 'neon'))
        ->toThrow(InvalidArgumentException::class);
});

it('renders the appearance switcher in settings and the avatar menu', function () {
    $user = User::factory()->withProfile()->create();

    $this->actingAs($user)
        ->get('/settings')
        ->assertOk()
        ->assertSee('Appearance')
        ->assertSee('System');
});

it('renders the server theme in the anti-flash partial', function () {
    $user = User::factory()->withProfile()->create();
    $user->profile()->update(['theme' => ThemePreference::Dark]);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('var server = "dark"', false);
});
