<?php

use App\Actions\Payments\ConfirmPassPayment;
use App\Actions\Payments\GrantPass;
use App\Actions\Payments\RevokePass;
use App\Actions\Payments\StartPassCheckout;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Pass;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Services\Payments\BachsClient;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\FakeBachsGateway;

beforeEach(function () {
    Mail::fake();
    Notification::fake();

    $this->plan = Plan::factory()->create([
        'name' => 'Day Pass',
        'description' => '24 hours of full access.',
        'duration_hours' => 24,
        'is_active' => true,
    ]);

    $this->price = PlanPrice::query()->where('plan_id', $this->plan->id)->firstOrFail();
    $this->price->forceFill(['amount_minor' => 200000, 'gateway_product_id' => null])->save();

    $this->gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $this->gateway);
});

it('starts a pass order with the server price and a Bachs checkout session', function () {
    $user = User::factory()->create();

    $order = app(StartPassCheckout::class)->handle($user, $this->plan);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->amount_minor)->toBe(200000)
        ->and($order->total_minor)->toBe(200000)
        ->and($order->gateway_reference)->toBe('chk_test_1')
        ->and($order->gateway_checkout_url)->toContain('checkout.bachs.test')
        ->and($this->gateway->checkoutSessions)->toHaveCount(1)
        ->and($this->gateway->checkoutSessions[0]['product_ids'])->toBe(['prod_test_1'])
        ->and($this->price->fresh()->gateway_product_id)->toBe('prod_test_1')
        ->and($this->price->fresh()->gateway_environment)->toBe('sandbox');
});

it('creates a new Bachs product when the configured environment changes', function () {
    app(StartPassCheckout::class)->handle(User::factory()->create(), $this->plan);

    expect($this->price->fresh()->gateway_environment)->toBe('sandbox')
        ->and($this->gateway->checkoutSessions[0]['product_ids'])->toBe(['prod_test_1']);

    $this->gateway->environment = 'live';

    app(StartPassCheckout::class)->handle(User::factory()->create(), $this->plan);
    app(StartPassCheckout::class)->handle(User::factory()->create(), $this->plan);

    expect($this->price->fresh()->gateway_environment)->toBe('live')
        ->and($this->price->fresh()->gateway_product_id)->toBe('prod_test_2')
        ->and($this->gateway->checkoutSessions[1]['product_ids'])->toBe(['prod_test_2'])
        ->and($this->gateway->checkoutSessions[2]['product_ids'])->toBe(['prod_test_2']);
});

it('detects the Bachs environment from the base URL and key', function () {
    config([
        'services.bachs.base_url' => 'https://sandbox-api.bachs.io',
        'services.bachs.api_key' => 'sk_sandbox_example',
    ]);

    expect(app(BachsClient::class)->environment())->toBe('sandbox');

    config([
        'services.bachs.base_url' => 'https://api.bachs.io',
        'services.bachs.api_key' => 'sk_live_example',
    ]);

    expect(app(BachsClient::class)->environment())->toBe('live');
});

it('blocks a new pass while one is active', function () {
    $user = User::factory()->create();

    Pass::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $this->plan->id,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(20),
    ]);

    expect(fn () => app(StartPassCheckout::class)->handle($user, $this->plan))
        ->toThrow(ValidationException::class);

    expect(Order::query()->count())->toBe(0)
        ->and($this->gateway->checkoutSessions)->toHaveCount(0);
});

it('allows a new pass once the previous one has ended', function () {
    $user = User::factory()->create();

    Pass::factory()->expired()->create([
        'user_id' => $user->id,
        'plan_id' => $this->plan->id,
    ]);

    $order = app(StartPassCheckout::class)->handle($user, $this->plan);

    expect($order->isPending())->toBeTrue();
});

it('shows an active pass notice instead of purchase buttons on billing', function () {
    $user = User::factory()->create();

    Pass::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $this->plan->id,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(20),
    ]);

    Livewire::actingAs($user)
        ->test('pages::account.billing')
        ->assertSee('Your pass is still running')
        ->assertDontSeeHtml('choose(')
        ->call('choose', $this->plan->id)
        ->assertHasNoErrors();
});

it('does not start checkout when Bachs is not configured', function () {
    $this->gateway->configured = false;
    $user = User::factory()->create();

    expect(fn () => app(StartPassCheckout::class)->handle($user, $this->plan))
        ->toThrow(RuntimeException::class, 'Payments are not configured yet.');

    expect(Order::query()->count())->toBe(0);
});

it('activates a pass when the payment is confirmed and stays idempotent', function () {
    $user = User::factory()->create();
    $order = app(StartPassCheckout::class)->handle($user, $this->plan);

    $session = [
        'checkout_id' => $order->gateway_reference,
        'status' => 'completed',
        'payment_status' => 'succeeded',
        'amount' => '2000.00',
        'currency' => 'NGN',
    ];

    $paid = app(ConfirmPassPayment::class)->handle($order, $session);

    expect($paid->status)->toBe(OrderStatus::Paid)
        ->and($paid->paid_at)->not->toBeNull()
        ->and($user->fresh()->hasActivePass())->toBeTrue()
        ->and(Pass::query()->where('user_id', $user->id)->count())->toBe(1);

    $pass = $user->fresh()->activePass();

    expect($pass->ends_at->diffInHours($pass->starts_at, true))->toBe(24.0);

    app(ConfirmPassPayment::class)->handle($paid, $session);

    expect(Pass::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('queues an admin-granted pass after the current pass ends', function () {
    $user = User::factory()->create();
    $admin = User::factory()->superadmin()->create();
    $existing = Pass::factory()->for($user)->for($this->plan)->create([
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(10),
    ]);

    app(GrantPass::class)->handle($admin, $user, $this->plan);

    $queued = $user->fresh()->queuedPass();

    expect($queued)->not->toBeNull()
        ->and($queued->starts_at->equalTo($existing->ends_at))->toBeTrue()
        ->and($queued->ends_at->diffInHours($queued->starts_at, true))->toBe(24.0);
});

it('rejects a confirmed payment with the wrong amount', function () {
    $order = Order::factory()->create([
        'currency' => Currency::Ngn,
        'amount_minor' => 200000,
        'total_minor' => 200000,
        'plan_id' => $this->plan->id,
    ]);

    $session = [
        'status' => 'completed',
        'payment_status' => 'succeeded',
        'amount' => '500.00',
        'currency' => 'NGN',
    ];

    expect(fn () => app(ConfirmPassPayment::class)->handle($order, $session))
        ->toThrow(RuntimeException::class, 'The paid amount does not match the order amount.');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('lets a superadmin grant and revoke a pass', function () {
    $admin = User::factory()->superadmin()->create();
    $learner = User::factory()->create();

    $pass = app(GrantPass::class)->handle($admin, $learner, $this->plan);

    expect($pass->source)->toBe(Pass::SOURCE_ADMIN_GRANT)
        ->and($learner->fresh()->activePass())->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'pass.granted')->exists())->toBeTrue();

    app(RevokePass::class)->handle($admin, $pass, 'Test revoke');

    expect($pass->fresh()->revoked_at)->not->toBeNull()
        ->and($learner->fresh()->activePass())->toBeNull()
        ->and(AuditLog::query()->where('action', 'pass.revoked')->exists())->toBeTrue();
});

it('shows the pay now button and automatic status polling on the checkout page', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $this->plan->id,
        'gateway_checkout_url' => 'https://checkout.bachs.test/chk_test',
    ]);

    $this->actingAs($user)
        ->get(route('checkout.show', $order))
        ->assertOk()
        ->assertSee('Pay now with Bachs')
        ->assertSee('Check status now')
        ->assertSeeHtml('wire:poll.5s="refreshStatus"');
});

it('updates the checkout page automatically when the webhook confirms the order', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $this->plan->id,
        'amount_minor' => 200000,
        'total_minor' => 200000,
        'gateway_reference' => 'chk_auto_confirm_1',
    ]);

    $this->actingAs($user);

    $component = Livewire::test('pages::checkout.show', ['order' => $order])
        ->assertSee('Complete your payment')
        ->assertSeeHtml('wire:poll.5s="refreshStatus"');

    app(ConfirmPassPayment::class)->handle($order, [
        'checkout_id' => 'chk_auto_confirm_1',
        'status' => 'completed',
        'payment_status' => 'succeeded',
        'amount' => '2000.00',
        'currency' => 'NGN',
    ]);

    $component
        ->call('refreshStatus')
        ->assertSee('Payment confirmed')
        ->assertSee('Your pass is ready.')
        ->assertDontSeeHtml('wire:poll.5s="refreshStatus"');
});
