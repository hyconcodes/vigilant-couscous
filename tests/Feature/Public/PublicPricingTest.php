<?php

use App\Models\Build;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Showcase;
use App\Models\User;

it('renders pass prices from the database on home and pricing', function () {
    $day = Plan::query()->where('slug', 'day-pass')->firstOrFail();
    $day->forceFill([
        'name' => 'Day Pass',
        'description' => '24 hours of full access. Learn anything, at any hour that suits you.',
        'duration_hours' => 24,
        'sort_order' => 1,
        'is_active' => true,
        'is_highlighted' => false,
    ])->save();

    PlanPrice::query()->updateOrCreate(
        ['plan_id' => $day->id, 'currency' => 'NGN'],
        ['amount_minor' => 250000],
    );

    $week = Plan::query()->where('slug', 'week-pass')->firstOrFail();
    $week->forceFill([
        'name' => 'Week Pass',
        'description' => '7 days of full access. Build the habit and finish a Build.',
        'duration_hours' => 168,
        'sort_order' => 2,
        'is_active' => true,
        'is_highlighted' => true,
    ])->save();

    PlanPrice::query()->updateOrCreate(
        ['plan_id' => $week->id, 'currency' => 'NGN'],
        ['amount_minor' => 1250000],
    );

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('Day Pass')
        ->assertSee('Week Pass')
        ->assertSee('2,500')
        ->assertSee('12,500')
        ->assertSee('Get Day Pass')
        ->assertSee('Get Week Pass')
        ->assertSee('Best for building a habit');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('2,500')
        ->assertSee('12,500');
});

it('does not hardcode a pass amount', function () {
    $plan = Plan::query()->where('slug', 'day-pass')->firstOrFail();
    $plan->forceFill(['name' => 'Day Pass', 'duration_hours' => 24, 'is_active' => true])->save();

    PlanPrice::query()->updateOrCreate(
        ['plan_id' => $plan->id, 'currency' => 'NGN'],
        ['amount_minor' => 999900],
    );

    $this->get(route('pricing'))
        ->assertSee('9,999')
        ->assertDontSee('₦2,000');
});

it('hides pass sections when no plans are active', function () {
    PlanPrice::query()->delete();
    Plan::query()->delete();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Pick a pass. Learn at your own hours.');

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('No passes are available yet');
});

it('shows up to three free published builds and hides the section when empty', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Start with a free Build');

    foreach ([1 => 'Free Build One', 2 => 'Free Build Two', 3 => 'Free Build Three', 4 => 'Free Build Four'] as $offset => $title) {
        Build::factory()->published()->create([
            'title' => $title,
            'published_at' => now()->subMinutes($offset),
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Start with a free Build')
        ->assertSee('Free Build One')
        ->assertSee('Free Build Two')
        ->assertSee('Free Build Three')
        ->assertDontSee('Free Build Four')
        ->assertSee('Create a free account');
});

it('shows an example showcase button only when a public showcase exists', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('See an example Showcase');

    $showcase = Showcase::factory()->create(['title' => 'My public Showcase']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('See an example Showcase')
        ->assertSee(route('portfolio.showcase', ['user' => $showcase->user, 'showcase' => $showcase]), false);
});

it('stores a chosen plan and sends guests to sign up', function () {
    $this->post(route('plans.select', 'day-pass'))
        ->assertRedirect(route('register'))
        ->assertSessionHas('pending_plan');
});

it('shows the launch state for signed-in visitors when checkout is disabled', function () {
    config(['features.pass_checkout' => false]);

    $this->actingAs(User::factory()->create())
        ->get(route('pricing'))
        ->assertOk()
        ->assertSee('Available at launch');

    $this->post(route('plans.select', 'day-pass'))
        ->assertRedirect(route('pricing'))
        ->assertSessionHas('status', 'Passes are available at launch.');
});
