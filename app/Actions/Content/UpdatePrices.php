<?php

namespace App\Actions\Content;

use App\Enums\Currency;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdatePrices
{
    /**
     * @param  array<string, int|string|null>  $prices  Keyed by currency code, amount in minor units.
     */
    public function handle(Build|Course|Playlist|Path $sellable, array $prices): void
    {
        DB::transaction(function () use ($sellable, $prices): void {
            foreach (Currency::cases() as $currency) {
                $amount = $prices[$currency->value] ?? null;

                if ($amount === null || $amount === '') {
                    $sellable->prices()->where('currency', $currency->value)->delete();

                    continue;
                }

                $amountMinor = (int) $amount;

                if ($amountMinor <= 0) {
                    throw new InvalidArgumentException('A price must be greater than zero.');
                }

                $sellable->prices()->updateOrCreate(
                    ['currency' => $currency->value],
                    ['amount_minor' => $amountMinor],
                );
            }
        });
    }
}
