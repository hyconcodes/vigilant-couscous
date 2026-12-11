<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Pass;
use App\Models\PaymentWebhookEvent;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeBachsGateway;

beforeEach(function () {
    Mail::fake();
    Notification::fake();

    $this->plan = Plan::factory()->create(['duration_hours' => 24]);
    $this->price = PlanPrice::query()->where('plan_id', $this->plan->id)->firstOrFail();
    $this->price->forceFill(['amount_minor' => 200000])->save();

    $this->gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $this->gateway);
});

function checkoutPayload(string $checkoutId, string $eventId = 'evt_test_1'): array
{
    return [
        'id' => $eventId,
        'type' => 'checkout.completed',
        'created_at' => now()->toIso8601String(),
        'data' => [
            'checkout_id' => $checkoutId,
        ],
    ];
}

it('accepts a signed checkout.completed webhook and activates the pass', function () {
    $order = Order::factory()->create([
        'plan_id' => $this->plan->id,
        'amount_minor' => 200000,
        'total_minor' => 200000,
        'gateway_reference' => 'chk_webhook_1',
    ]);

    $this->gateway->sessions['chk_webhook_1'] = [
        'checkout_id' => 'chk_webhook_1',
        'status' => 'completed',
        'payment_status' => 'succeeded',
        'amount' => '2000.00',
        'currency' => 'NGN',
    ];

    $this->postJson(route('webhooks.bachs'), checkoutPayload('chk_webhook_1'), [
        'X-Bachs-Signature' => 'test-signature',
    ])->assertOk()->assertJson(['received' => true]);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Pass::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and(PaymentWebhookEvent::query()->where('provider_event_id', 'evt_test_1')->whereNotNull('processed_at')->exists())->toBeTrue();
});

it('processes a duplicate webhook only once', function () {
    $order = Order::factory()->create([
        'plan_id' => $this->plan->id,
        'amount_minor' => 200000,
        'total_minor' => 200000,
        'gateway_reference' => 'chk_webhook_2',
    ]);

    $this->gateway->sessions['chk_webhook_2'] = [
        'checkout_id' => 'chk_webhook_2',
        'status' => 'completed',
        'payment_status' => 'succeeded',
        'amount' => '2000.00',
        'currency' => 'NGN',
    ];

    $payload = checkoutPayload('chk_webhook_2', 'evt_test_2');

    $this->postJson(route('webhooks.bachs'), $payload, ['X-Bachs-Signature' => 'sig'])->assertOk();
    $this->postJson(route('webhooks.bachs'), $payload, ['X-Bachs-Signature' => 'sig'])->assertOk();

    expect(Pass::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and(PaymentWebhookEvent::query()->where('provider_event_id', 'evt_test_2')->count())->toBe(1);
});

it('rejects an unsigned webhook', function () {
    $this->gateway->signatureValid = false;

    $this->postJson(route('webhooks.bachs'), checkoutPayload('chk_webhook_3'), [
        'X-Bachs-Signature' => 'bad',
    ])->assertUnauthorized();

    expect(PaymentWebhookEvent::query()->count())->toBe(0);
});

it('expires a pending order when checkout.expired arrives', function () {
    $order = Order::factory()->create([
        'plan_id' => $this->plan->id,
        'gateway_reference' => 'chk_webhook_4',
        'status' => OrderStatus::Pending,
    ]);

    $this->postJson(route('webhooks.bachs'), [
        'id' => 'evt_test_4',
        'type' => 'checkout.expired',
        'data' => ['checkout_id' => 'chk_webhook_4'],
    ], ['X-Bachs-Signature' => 'sig'])->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Expired);
});
