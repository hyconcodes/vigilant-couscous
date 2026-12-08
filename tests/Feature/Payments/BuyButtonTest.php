<?php

use App\Models\Build;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use Livewire\Livewire;
use Tests\Support\FakeBachsGateway;

it('starts checkout from the buy button and redirects to the order', function () {
    $gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $gateway);

    $buyer = User::factory()->create();
    $build = Build::factory()->published()->paid(1250000)->create();
    $this->actingAs($buyer);

    Livewire::test('buy-button', ['sellable' => $build])
        ->assertSet('currency', 'NGN')
        ->call('buy')
        ->assertHasNoErrors()
        ->assertRedirect(route('checkout.show', Order::query()->firstOrFail()));

    expect(Order::query()->where('user_id', $buyer->id)->count())->toBe(1);
});

it('shows that checkout is not open when the gateway is not configured', function () {
    $gateway = new FakeBachsGateway;
    $gateway->configured = false;
    $this->app->instance(BachsGateway::class, $gateway);

    $build = Build::factory()->published()->paid()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('buy-button', ['sellable' => $build])
        ->assertSee('Checkout is opening soon.');
});
