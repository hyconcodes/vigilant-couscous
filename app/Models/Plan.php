<?php

namespace App\Models;

use App\Enums\Currency;
use App\Support\MoneyFormatter;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'duration_hours', 'is_active', 'is_highlighted', 'sort_order'])]
class Plan extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'is_active' => 'boolean',
            'is_highlighted' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function planPrices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function priceFor(Currency|string|null $currency = null): ?int
    {
        $currency = $currency instanceof Currency ? $currency : Currency::tryFrom(strtoupper((string) $currency));
        $currency ??= Currency::Ngn;

        return $this->planPrices()
            ->where('currency', $currency->value)
            ->value('amount_minor');
    }

    public function formattedPrice(Currency $currency): string
    {
        $amount = $this->priceFor($currency);

        return $amount === null ? '—' : MoneyFormatter::format($amount, $currency);
    }

    public function durationLabel(): string
    {
        $hours = max(1, (int) $this->duration_hours);

        if ($hours === 24) {
            return '24 hours';
        }

        if ($hours % 24 === 0) {
            return ($hours / 24).' days';
        }

        return $hours.' hours';
    }

    public function endsAtFrom(CarbonInterface $start): CarbonInterface
    {
        return $start->copy()->addHours((int) $this->duration_hours);
    }
}
