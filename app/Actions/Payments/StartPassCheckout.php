<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use App\Support\FlexPassPricing;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class StartPassCheckout
{
    public function __construct(private readonly EnsureBachsProduct $ensureProduct) {}

    public function handle(User $user, Plan $plan, Currency $currency = Currency::Ngn, ?int $durationHours = null): Order
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => 'This pass is not available right now.',
            ]);
        }

        $hours = $plan->durationHours();
        $price = null;

        if ($plan->isFlexPass()) {
            $hours = $durationHours ?? $plan->durationHours();
            $flexPricing = app(FlexPassPricing::class);

            if (! $flexPricing->isValidHours($hours)) {
                throw ValidationException::withMessages([
                    'hours' => 'Choose a duration from 24 to '
                        .$flexPricing->maxHours().' hours in 24-hour blocks.',
                ]);
            }

            if ($flexPricing->dayRate($currency) === null) {
                throw ValidationException::withMessages([
                    'plan' => 'This pass is not priced yet. Please try again later.',
                ]);
            }

            $amountMinor = $flexPricing->priceForHours($hours, $currency);
        } else {
            $price = PlanPrice::query()
                ->where('plan_id', $plan->id)
                ->where('currency', $currency->value)
                ->first();

            if (! $price || $price->amount_minor <= 0) {
                throw ValidationException::withMessages([
                    'plan' => 'This pass is not priced yet. Please try again later.',
                ]);
            }

            $amountMinor = $price->amount_minor;
        }

        $activePass = $user->activePass();

        if ($activePass !== null) {
            throw ValidationException::withMessages([
                'plan' => 'You already have an active pass ending '
                    .$activePass->ends_at?->timezone('Africa/Lagos')->format('j M Y, H:i').' (Lagos time). '
                    .'You can buy another pass once it ends.',
            ]);
        }

        $gateway = app(BachsGateway::class);

        if (! $gateway->isConfigured()) {
            throw new RuntimeException('Payments are not configured yet.');
        }

        $order = Order::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'duration_hours' => $hours,
            'currency' => $currency,
            'total_minor' => $amountMinor,
            'amount_minor' => $amountMinor,
            'status' => OrderStatus::Pending,
            'gateway' => 'bachs',
            'expires_at' => now()->addMinutes(30),
        ]);

        try {
            $productId = $plan->isFlexPass()
                ? $this->ensureProduct->handleCustom($plan, $currency, $hours, $amountMinor)
                : $this->ensureProduct->handle($price, $plan);
            $session = $gateway->createCheckoutSession($order, [$productId]);

            $order->forceFill([
                'gateway_reference' => $session['checkout_id'],
                'gateway_checkout_url' => $session['checkout_url'],
            ])->save();
        } catch (\Throwable $exception) {
            $order->forceFill([
                'status' => OrderStatus::Failed,
                'failure_reason' => Str::limit($exception->getMessage(), 250),
            ])->save();

            throw $exception;
        }

        return $order->refresh();
    }
}
