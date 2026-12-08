<?php

use App\Actions\Payments\StartCheckout;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Mail\OrderReceipt;
use App\Mail\SaleMade;
use App\Models\Build;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Models\WalletLedgerEntry;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeBachsGateway;

function sendBachsWebhook(array $payload, string $secret = 'test-secret'): TestResponse
{
    $raw = json_encode($payload);

    return test()->call('POST', route('webhooks.bachs'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_BACHS_SIGNATURE' => hash_hmac('sha256', $raw, $secret),
    ], $raw);
}

function paidOrder(FakeBachsGateway $gateway): Order
{
    $buyer = User::factory()->create();
    $build = Build::factory()->published()->paid(1250000)->create();

    return app(StartCheckout::class)->handle($buyer, [$build], Currency::Ngn);
}

it('rejects a webhook with an invalid signature', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    sendBachsWebhook([
        'id' => 'evt_bad',
        'type' => 'checkout.completed',
        'data' => ['checkout_id' => 'chk_missing'],
    ], 'wrong-secret')->assertStatus(400);

    expect(PaymentWebhookEvent::query()->count())->toBe(0);
});

it('marks an order paid and grants entitlements from a verified webhook', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $order = paidOrder($gateway);

    sendBachsWebhook([
        'id' => 'evt_paid_1',
        'type' => 'checkout.completed',
        'data' => ['checkout_id' => $order->gateway_reference],
    ])->assertOk()->assertJson(['received' => true]);

    $event = PaymentWebhookEvent::query()->where('provider_event_id', 'evt_paid_1')->firstOrFail();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($event->processed_at)->not->toBeNull()
        ->and(Entitlement::query()->where('user_id', $order->user_id)->count())->toBe(1)
        ->and(WalletLedgerEntry::query()->count())->toBe(2);
});

it('processes duplicate webhook deliveries only once', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $order = paidOrder($gateway);

    $payload = [
        'id' => 'evt_duplicate',
        'type' => 'checkout.completed',
        'data' => ['checkout_id' => $order->gateway_reference],
    ];

    sendBachsWebhook($payload)->assertOk();
    sendBachsWebhook($payload)->assertOk();

    expect(PaymentWebhookEvent::query()->count())->toBe(1)
        ->and(Entitlement::query()->where('user_id', $order->user_id)->count())->toBe(1)
        ->and(WalletLedgerEntry::query()->count())->toBe(2);
});

it('does not grant access until the gateway confirms payment', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $order = paidOrder($gateway);
    $gateway->sessionResponses[$order->gateway_reference] = [
        'checkout_id' => $order->gateway_reference,
        'status' => 'open',
        'payment_status' => 'pending',
    ];

    sendBachsWebhook([
        'id' => 'evt_pending',
        'type' => 'checkout.completed',
        'data' => ['checkout_id' => $order->gateway_reference],
    ])->assertOk();

    $event = PaymentWebhookEvent::query()->where('provider_event_id', 'evt_pending')->firstOrFail();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($event->processed_at)->toBeNull()
        ->and($event->error)->not->toBeNull()
        ->and(Entitlement::query()->count())->toBe(0);
});

it('marks an order failed from a failed collection event', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $order = paidOrder($gateway);

    sendBachsWebhook([
        'id' => 'evt_failed',
        'type' => 'collection.failed',
        'data' => ['checkout_id' => $order->gateway_reference],
    ])->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Failed);
});

it('queues a receipt for the buyer and a sale notice for the publisher', function () {
    Mail::fake();

    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $order = paidOrder($gateway);
    $publisher = $order->items->first()->publisher;

    sendBachsWebhook([
        'id' => 'evt_mail',
        'type' => 'checkout.completed',
        'data' => ['checkout_id' => $order->gateway_reference],
    ])->assertOk();

    Mail::assertQueued(OrderReceipt::class, fn (OrderReceipt $mail): bool => $mail->hasTo($order->user->email));
    Mail::assertQueued(SaleMade::class, fn (SaleMade $mail): bool => $mail->hasTo($publisher->email));
});
