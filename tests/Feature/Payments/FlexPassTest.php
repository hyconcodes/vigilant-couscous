<?php

use App\Actions\Payments\ConfirmPassPayment;
use App\Actions\Payments\StartPassCheckout;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\SettingKey;
use App\Models\Order;
use App\Models\Pass;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Setting;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use App\Support\FlexPassPricing;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\FakeBachsGateway;

beforeEach(function () {
    Mail::fake();
    Notification::fake();

    $this->gateway = new FakeBachsGateway;
    $this->app->instance(BachsGateway::class, $this->gateway);

    $this->flex = Plan::query()->where('slug', Plan::FLEX_PASS_SLUG)->firstOrFail();
});

it('derives the flex price from the day pass 24-hour price', function () {
    $pricing = app(FlexPassPricing::class);

    expect($pricing->maxHours())->toBe(192)
        ->and($pricing->priceForHours(24))->toBe(150000)
        ->and($pricing->priceForHours(48))->toBe(300000)
        ->and($pricing->priceForHours(72))->toBe(450000)
        ->and($pricing->priceForHours(192))->toBe(1200000);

    $day = Plan::query()->where('slug', Plan::DAY_PASS_SLUG)->firstOrFail();
    PlanPrice::query()->where('plan_id', $day->id)->update(['amount_minor' => 200000]);

    expect($pricing->priceForHours(72))->toBe(600000);
});

it('creates a flex order with the chosen duration and a custom product', function () {
    $user = User::factory()->create();

    $order = app(StartPassCheckout::class)->handle($user, $this->flex, Currency::Ngn, 72);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->duration_hours)->toBe(72)
        ->and($order->durationLabel())->toBe('3 days')
        ->and($order->amount_minor)->toBe(450000)
        ->and($order->total_minor)->toBe(450000)
        ->and($this->gateway->checkoutSessions)->toHaveCount(1)
        ->and($this->gateway->checkoutSessions[0]['product_ids'])->toBe(['prod_test_1']);
});

it('rejects flex durations outside 24-hour blocks', function (int $hours) {
    $user = User::factory()->create();

    expect(fn () => app(StartPassCheckout::class)->handle($user, $this->flex, Currency::Ngn, $hours))
        ->toThrow(ValidationException::class);

    expect(Order::query()->count())->toBe(0);
})->with([0, 12, 25, 216]);

it('activates the pass with the snapshotted flex duration', function () {
    $user = User::factory()->create();
    $order = app(StartPassCheckout::class)->handle($user, $this->flex, Currency::Ngn, 72);

    $paid = app(ConfirmPassPayment::class)->handle($order, [
        'checkout_id' => $order->gateway_reference,
        'status' => 'completed',
        'payment_status' => 'succeeded',
        'amount' => '4500.00',
        'currency' => 'NGN',
    ]);

    $pass = $paid->pass()->firstOrFail();

    expect($paid->status)->toBe(OrderStatus::Paid)
        ->and($pass->duration_hours)->toBe(72)
        ->and($pass->durationLabel())->toBe('3 days')
        ->and($pass->ends_at->diffInHours($pass->starts_at, true))->toBe(72.0);
});

it('keeps the day pass duration when hours are posted for a fixed plan', function () {
    $user = User::factory()->create();
    $day = Plan::query()->where('slug', Plan::DAY_PASS_SLUG)->firstOrFail();

    $order = app(StartPassCheckout::class)->handle($user, $day, Currency::Ngn, 72);

    expect($order->duration_hours)->toBe(24)
        ->and($order->amount_minor)->toBe(150000);
});

it('lets the superadmin extend the flex maximum hours', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('flexPassMaxHours', '240')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::FlexPassMaxHours))->toBe(240)
        ->and(app(PlatformSettings::class)->flexPassMaxHours())->toBe(240)
        ->and(app(FlexPassPricing::class)->isValidHours(240))->toBeTrue()
        ->and(app(FlexPassPricing::class)->isValidHours(264))->toBeFalse();

    $user = User::factory()->create();
    $order = app(StartPassCheckout::class)->handle($user, $this->flex, Currency::Ngn, 240);

    expect($order->amount_minor)->toBe(1500000);
});

it('rejects a flex maximum that is not a block of 24 hours', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('flexPassMaxHours', '200')
        ->call('save')
        ->assertHasErrors('flexPassMaxHours');
});

it('falls back to 192 hours when the flex maximum is cleared', function () {
    Setting::set(SettingKey::FlexPassMaxHours, null);

    expect(app(PlatformSettings::class)->flexPassMaxHours())->toBe(192);
});

it('keeps the flex price tied to the day pass price in admin', function () {
    $admin = User::factory()->superadmin()->create();
    $day = Plan::query()->where('slug', Plan::DAY_PASS_SLUG)->firstOrFail();

    $this->actingAs($admin);

    Livewire::test('pages::admin.plans.index')
        ->call('edit', $day->id)
        ->set('priceNgn', '2,000')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->flex->fresh()->priceFor(Currency::Ngn))->toBe(200000)
        ->and(app(FlexPassPricing::class)->priceForHours(48))->toBe(400000);
});

it('posts the chosen flex hours from the public pricing page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('plans.select', Plan::FLEX_PASS_SLUG), ['hours' => 48])
        ->assertRedirect();

    $order = Order::query()->firstOrFail();

    expect($order->duration_hours)->toBe(48)
        ->and($order->amount_minor)->toBe(300000);
});

it('renders the flex selector with the admin maximum on the pricing page', function () {
    Setting::set(SettingKey::FlexPassMaxHours, 240);

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('Flex Pass')
        ->assertSee('Get Flex Pass')
        ->assertSee('data-flex-pass', false)
        ->assertSee('data-max-hours="240"', false)
        ->assertSee('per 24 hours');
});

it('blocks a flex pass while another pass is active', function () {
    $user = User::factory()->create();

    Pass::factory()->create([
        'user_id' => $user->id,
        'plan_id' => $this->flex->id,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(20),
    ]);

    expect(fn () => app(StartPassCheckout::class)->handle($user, $this->flex, Currency::Ngn, 48))
        ->toThrow(ValidationException::class);

    expect(Order::query()->count())->toBe(0);
});
