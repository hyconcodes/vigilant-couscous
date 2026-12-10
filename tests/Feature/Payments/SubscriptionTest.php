<?php

use App\Actions\Payments\MarkOrderPaid;
use App\Actions\Payments\StartPlanCheckout;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Build;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\FakeBachsGateway;

it('lets an active subscriber access content and blocks an expired subscriber', function () {
    $build = Build::factory()->published()->withSteps(2)->create();

    $subscriber = User::factory()->subscribed()->create();
    $expired = User::factory()->create();
    Subscription::factory()->for($expired)->expired()->create();

    expect($build->accessibleStepsFor($subscriber))->toHaveCount(2)
        ->and($build->accessibleStepsFor($expired))->toBeEmpty();

    $this->actingAs($subscriber)
        ->get(route('learn.show', $build))
        ->assertOk();

    $this->actingAs($expired)
        ->get(route('learn.show', $build))
        ->assertForbidden();
});

it('extends a subscription from the current expiry', function () {
    Mail::fake();
    Notification::fake();

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'duration_unit' => 'month',
        'duration_value' => 1,
        'price_ngn_minor' => 2500000,
        'price_usd_minor' => 1500,
    ]);
    $currentEndsAt = now()->addDays(10)->startOfSecond();

    Subscription::factory()->for($user)->create([
        'plan_name' => 'Current plan',
        'ends_at' => $currentEndsAt,
    ]);

    $order = Order::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'total_minor' => 2500000,
        'status' => OrderStatus::Pending,
    ]);

    app(MarkOrderPaid::class)->handle($order);

    $subscription = Subscription::query()->where('order_id', $order->id)->firstOrFail();

    expect($subscription->starts_at->equalTo($currentEndsAt))->toBeTrue()
        ->and($subscription->ends_at->equalTo($currentEndsAt->copy()->addMonth()))->toBeTrue()
        ->and($subscription->status->value)->toBe('active');
});

it('creates a plan order and Bachs checkout', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'name' => '3 Months',
        'duration_unit' => 'month',
        'duration_value' => 3,
        'price_ngn_minor' => 6000000,
        'price_usd_minor' => 3900,
    ]);

    $order = app(StartPlanCheckout::class)->handle($user, $plan, Currency::Ngn);

    expect($order->plan_id)->toBe($plan->id)
        ->and($order->total_minor)->toBe(6000000)
        ->and($order->gateway_reference)->toStartWith('chk_test_')
        ->and($gateway->createdProducts)->toHaveCount(1)
        ->and($gateway->createdProducts[0]['name'])->toBe('3 Months')
        ->and($gateway->createdProducts[0]['amount_minor'])->toBe(6000000);
});

it('activates access and creates no per-item entitlements for a plan order', function () {
    Mail::fake();
    Notification::fake();

    $user = User::factory()->create();
    $plan = Plan::factory()->create();
    $order = Order::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'total_minor' => $plan->price_ngn_minor,
    ]);

    app(MarkOrderPaid::class)->handle($order);

    expect($user->fresh()->hasActiveSubscription())->toBeTrue()
        ->and($user->fresh()->entitlements()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('shows pricing plans and subscription CTAs', function () {
    $plan = Plan::factory()->create([
        'name' => 'Monthly QA Plan',
        'price_ngn_minor' => 2500000,
        'price_usd_minor' => 1500,
    ]);
    $build = Build::factory()->published()->create();

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('Monthly QA Plan')
        ->assertSee('One plan. Every Build.');

    $this->get(route('builds.show', $build))
        ->assertOk()
        ->assertSee('Subscribe to start')
        ->assertSee('Included');

    $this->actingAs(User::factory()->subscribed()->create())
        ->get(route('builds.show', $build))
        ->assertSee('Start learning');
});

it('chooses checkout currency from country and requires a country', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $plan = Plan::factory()->create([
        'price_ngn_minor' => 2500000,
        'price_usd_minor' => 1500,
    ]);

    $nigerian = User::factory()->create(['country' => 'NG']);
    $this->actingAs($nigerian);

    Livewire::test('pages::pricing.index')
        ->call('subscribe', $plan->id)
        ->assertRedirect();

    expect(Order::query()->latest('id')->firstOrFail()->currency)->toBe(Currency::Ngn);

    $american = User::factory()->create(['country' => 'US']);
    $this->actingAs($american);

    Livewire::test('pages::pricing.index')
        ->call('subscribe', $plan->id)
        ->assertRedirect();

    expect(Order::query()->latest('id')->firstOrFail()->currency)->toBe(Currency::Usd);

    $unknown = User::factory()->create(['country' => null]);
    $this->actingAs($unknown);

    Livewire::test('pages::pricing.index')
        ->call('subscribe', $plan->id)
        ->assertRedirect(route('settings'));
});

it('lets an admin create and pause a plan', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.plans.index')
        ->set('name', 'Test Admin Plan')
        ->set('description', 'A plan created in the admin test.')
        ->set('durationUnit', 'month')
        ->set('durationValue', '4')
        ->set('priceNgn', '30000')
        ->set('priceUsd', '20.00')
        ->set('sortOrder', '9')
        ->set('isActive', true)
        ->call('save')
        ->assertHasNoErrors();

    $plan = Plan::query()->where('name', 'Test Admin Plan')->firstOrFail();

    expect($plan->price_ngn_minor)->toBe(3000000)
        ->and($plan->price_usd_minor)->toBe(2000)
        ->and($plan->duration_value)->toBe(4)
        ->and($plan->is_active)->toBeTrue();

    Livewire::test('pages::admin.plans.index')
        ->call('toggleActive', $plan->id)
        ->assertHasNoErrors();

    expect($plan->fresh()->is_active)->toBeFalse();
});
