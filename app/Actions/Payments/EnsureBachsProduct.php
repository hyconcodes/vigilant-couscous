<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Payments\BachsGateway;

final class EnsureBachsProduct
{
    public function handle(PlanPrice $price, Plan $plan): string
    {
        $gateway = app(BachsGateway::class);
        $environment = $gateway->environment();

        if (is_string($price->gateway_product_id)
            && $price->gateway_product_id !== ''
            && $price->gateway_environment === $environment) {
            return $price->gateway_product_id;
        }

        $productId = $gateway->createProduct(
            'Praxcamp '.$plan->name,
            $plan->description ?: $plan->name.' access to every published item.',
            $price->currency,
            $price->amount_minor,
            [
                'plan_slug' => $plan->slug,
                'plan_id' => (string) $plan->id,
                'currency' => $price->currency->value,
                'environment' => $environment,
            ],
        );

        $price->forceFill([
            'gateway_product_id' => $productId,
            'gateway_environment' => $environment,
        ])->save();

        return $productId;
    }

    public function handleCustom(Plan $plan, Currency $currency, int $hours, int $amountMinor): string
    {
        return app(BachsGateway::class)->createProduct(
            'Praxcamp '.$plan->name.' · '.Plan::labelForHours($hours),
            Plan::labelForHours($hours).' of full access to every published item.',
            $currency,
            $amountMinor,
            [
                'plan_slug' => $plan->slug,
                'plan_id' => (string) $plan->id,
                'currency' => $currency->value,
                'duration_hours' => (string) $hours,
            ],
        );
    }
}
