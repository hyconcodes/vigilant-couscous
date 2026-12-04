<?php

namespace App\Models\Concerns;

use App\Enums\AccessType;
use App\Enums\Currency;
use App\Models\Price;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasPrices
{
    public function prices(): MorphMany
    {
        return $this->morphMany(Price::class, 'sellable');
    }

    public function priceFor(Currency|string|null $currency = null): ?Price
    {
        $prices = $this->relationLoaded('prices') ? $this->prices : $this->prices()->get();

        if ($currency === null) {
            return $prices->first();
        }

        $code = $currency instanceof Currency ? $currency->value : strtoupper($currency);

        return $prices->first(fn (Price $price): bool => $price->currency->value === $code);
    }

    public function isFree(): bool
    {
        return $this->access === AccessType::Free;
    }

    public function isPaid(): bool
    {
        return $this->access === AccessType::Paid;
    }
}
