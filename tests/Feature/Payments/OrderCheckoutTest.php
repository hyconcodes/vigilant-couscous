<?php

use App\Actions\Payments\CreateOrder;
use App\Actions\Payments\StartCheckout;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Build;
use App\Models\Entitlement;
use App\Models\GatewayProduct;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use Illuminate\Validation\ValidationException;
use Tests\Support\FakeBachsGateway;

it('creates an order with a 15 percent commission snapshot', function () {
    $mentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid(1250000)->create();

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);

    $item = $order->items->first();

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total_minor)->toBe(1250000)
        ->and($order->currency)->toBe(Currency::Ngn)
        ->and($item->commission_bps)->toBe(1500)
        ->and($item->commission_minor)->toBe(187500)
        ->and($item->publisher_earning_minor)->toBe(1062500)
        ->and($item->publisher_id)->toBe($mentor->id);
});

it('blocks buying your own content', function () {
    $mentor = User::factory()->mentor()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid()->create();

    expect(fn () => app(CreateOrder::class)->handle($mentor, [$build], Currency::Ngn))
        ->toThrow(ValidationException::class);
});

it('blocks buying content that is already owned', function () {
    $buyer = User::factory()->create();
    $build = Build::factory()->published()->paid()->create();

    Entitlement::factory()->for($buyer)->create([
        'sellable_type' => Build::class,
        'sellable_id' => $build->id,
    ]);

    expect(fn () => app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn))
        ->toThrow(ValidationException::class);
});

it('blocks a currency without a price', function () {
    $buyer = User::factory()->create();
    $build = Build::factory()->published()->paid(1250000)->create();

    expect(fn () => app(CreateOrder::class)->handle($buyer, [$build], Currency::Usd))
        ->toThrow(ValidationException::class);
});

it('starts a Bachs checkout with a product per order line', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $buyer = User::factory()->create();
    $build = Build::factory()->published()->paid(1250000)->create(['title' => 'Paid Portfolio Build']);

    $order = app(StartCheckout::class)->handle($buyer, [$build], Currency::Ngn);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->gateway_reference)->toStartWith('chk_test_')
        ->and($order->gateway_checkout_url)->toStartWith('https://checkout.bachs.io/test/')
        ->and($gateway->createdProducts)->toHaveCount(1)
        ->and($gateway->createdProducts[0]['amount_minor'])->toBe(1250000)
        ->and($gateway->createdSessions[0]['order_id'])->toBe($order->id)
        ->and(GatewayProduct::query()->where('sellable_id', $build->id)->exists())->toBeTrue();
});

it('shows an order only to its owner', function () {
    $order = Order::factory()->create();

    $this->actingAs($order->user)
        ->get(route('checkout.show', $order))
        ->assertOk()
        ->assertSee('Order #'.$order->id);

    $this->actingAs(User::factory()->create())
        ->get(route('checkout.show', $order))
        ->assertForbidden();
});
