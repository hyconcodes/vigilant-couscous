<?php

namespace App\Models;

use App\Enums\Currency;
use App\Support\MoneyFormatter;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'description', 'duration_unit', 'duration_value', 'price_ngn_minor', 'price_usd_minor', 'is_active', 'sort_order'])]
class Plan extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_value' => 'integer',
            'price_ngn_minor' => 'integer',
            'price_usd_minor' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function priceFor(Currency|string|null $currency = null): ?int
    {
        $currency = $currency instanceof Currency ? $currency : Currency::tryFrom(strtoupper((string) $currency));

        return match ($currency) {
            Currency::Ngn => $this->price_ngn_minor,
            Currency::Usd => $this->price_usd_minor,
            default => $this->price_ngn_minor,
        };
    }

    public function formattedPrice(Currency $currency): string
    {
        return MoneyFormatter::format((int) $this->priceFor($currency), $currency);
    }

    public function durationLabel(): string
    {
        $unit = $this->duration_value === 1
            ? rtrim($this->duration_unit, 's')
            : $this->duration_unit.'s';

        return match ($this->duration_unit) {
            'day' => $this->duration_value === 1 ? '24 hours' : $this->duration_value.' days',
            'week' => $this->duration_value === 1 ? '7 days' : $this->duration_value.' weeks',
            'month' => $this->duration_value.' '.($this->duration_value === 1 ? 'month' : 'months'),
            default => $this->duration_value.' '.$unit,
        };
    }

    public function endsAtFrom(CarbonInterface $start): CarbonInterface
    {
        return match ($this->duration_unit) {
            'day' => $start->copy()->addDays($this->duration_value),
            'week' => $start->copy()->addWeeks($this->duration_value),
            'month' => $start->copy()->addMonths($this->duration_value),
            default => $start->copy()->addDays($this->duration_value),
        };
    }
}
