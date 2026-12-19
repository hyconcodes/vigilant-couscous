<?php

use App\Enums\Role;
use App\Models\Order;
use App\Models\Pass;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use Livewire\Livewire;

it('forbids learners from the metrics board', function () {
    $learner = User::factory()->create(['role' => Role::Learner]);

    $this->actingAs($learner)->get(route('admin.metrics'))->assertForbidden();
});

it('renders every metrics section for the superadmin', function () {
    $admin = User::factory()->superadmin()->create();

    $plan = Plan::factory()->create(['is_active' => true]);
    PlanPrice::query()->where('plan_id', $plan->id)->first()?->forceFill(['amount_minor' => 200000])->save();

    $learner = User::factory()->create(['role' => Role::Learner]);
    Pass::factory()->create(['user_id' => $learner->id, 'plan_id' => $plan->id]);
    Order::query()->create([
        'user_id' => $learner->id,
        'plan_id' => $plan->id,
        'currency' => 'NGN',
        'total_minor' => 200000,
        'amount_minor' => 200000,
        'status' => 'paid',
        'gateway' => 'bachs',
        'paid_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.metrics'))
        ->assertOk()
        ->assertSee('Metrics')
        ->assertSee('People')
        ->assertSee('Payments')
        ->assertSee('AI usage')
        ->assertSee('Email and audience')
        ->assertSee('Community')
        ->assertSee('Content')
        ->assertSee('Learning')
        ->assertSee('Active passes');
});

it('counts active passes in the money section', function () {
    $admin = User::factory()->superadmin()->create();
    $plan = Plan::factory()->create(['is_active' => true]);

    Pass::factory()->count(2)->create(['plan_id' => $plan->id]);
    Pass::factory()->expired()->create(['plan_id' => $plan->id]);

    $component = Livewire::actingAs($admin)->test('pages::admin.metrics');

    expect($component->instance()->dashboard['money']['active_passes'])->toBe(2);
});
