<?php

use App\Enums\Currency;
use App\Models\Build;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $day = Plan::query()->updateOrCreate(
        ['slug' => 'day-pass'],
        [
            'name' => 'Day Pass',
            'description' => '24 hours of full access. Learn anything, at any hour that suits you.',
            'duration_hours' => 24,
            'sort_order' => 1,
            'is_active' => true,
            'is_highlighted' => false,
        ],
    );

    PlanPrice::query()->updateOrCreate(
        ['plan_id' => $day->id, 'currency' => Currency::Ngn->value],
        ['amount_minor' => 200000],
    );

    $week = Plan::query()->updateOrCreate(
        ['slug' => 'week-pass'],
        [
            'name' => 'Week Pass',
            'description' => '7 days of full access. Build the habit and finish a Build.',
            'duration_hours' => 168,
            'sort_order' => 2,
            'is_active' => true,
            'is_highlighted' => true,
        ],
    );

    PlanPrice::query()->updateOrCreate(
        ['plan_id' => $week->id, 'currency' => Currency::Ngn->value],
        ['amount_minor' => 1200000],
    );
});

it('shows the two pass cards with NGN prices and no currency switcher', function () {
    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('Day Pass')
        ->assertSee('Week Pass')
        ->assertSee('2,000')
        ->assertSee('12,000')
        ->assertSee('Get Day Pass')
        ->assertSee('Get Week Pass')
        ->assertSee('Best for building a habit')
        ->assertDontSee('USD');
});

it('renders plan prices from the database', function () {
    $plan = Plan::query()->where('slug', 'day-pass')->firstOrFail();
    PlanPrice::query()->where('plan_id', $plan->id)->update(['amount_minor' => 250000]);

    $this->get(route('pricing'))->assertSee('2,500');
});

it('lets a superadmin edit a pass duration and NGN price', function () {
    $admin = User::factory()->superadmin()->create();
    $plan = Plan::query()->where('slug', 'week-pass')->firstOrFail();

    $this->actingAs($admin);

    Livewire::test('pages::admin.plans.index')
        ->call('edit', $plan->id)
        ->set('durationHours', '72')
        ->set('priceNgn', '15,000')
        ->call('save')
        ->assertHasNoErrors();

    expect($plan->fresh()->duration_hours)->toBe(72)
        ->and($plan->fresh()->priceFor(Currency::Ngn))->toBe(1500000);
});

it('shows billing only to signed-in learners', function () {
    $this->get(route('account.billing'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('account.billing'))
        ->assertOk()
        ->assertSee('Your pass')
        ->assertSee('No active pass');
});

it('shows the paywall on pass-only content and not on free content', function () {
    $passOnly = Build::factory()->published()->passOnly()->create();
    $free = Build::factory()->published()->create();

    $this->get(route('builds.show', $passOnly))
        ->assertOk()
        ->assertSee('Unlock with a pass')
        ->assertSee('Get Day Pass');

    $this->get(route('builds.show', $free))
        ->assertOk()
        ->assertDontSee('Unlock with a pass');
});
