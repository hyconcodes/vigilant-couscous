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

    public const DAY_PASS_SLUG = 'day-pass';

    public const WEEK_PASS_SLUG = 'week-pass';

    public const FLEX_PASS_SLUG = 'flex-pass';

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

        if ($this->isFlexPass()) {
            $dayPass = self::query()->where('slug', self::DAY_PASS_SLUG)->first();

            return $dayPass?->storedPriceFor($currency);
        }

        return $this->storedPriceFor($currency);
    }

    public function isFlexPass(): bool
    {
        return $this->slug === self::FLEX_PASS_SLUG;
    }

    public function durationHours(): int
    {
        return max(1, (int) $this->duration_hours);
    }

    public function formattedPrice(Currency $currency): string
    {
        $amount = $this->priceFor($currency);

        return $amount === null ? '—' : MoneyFormatter::format($amount, $currency);
    }

    public static function labelForHours(int $hours): string
    {
        $hours = max(1, $hours);

        if ($hours === 24) {
            return '24 hours';
        }

        if ($hours % 24 === 0) {
            return ($hours / 24).' days';
        }

        return $hours.' hours';
    }

    public function durationLabel(): string
    {
        return self::labelForHours($this->durationHours());
    }

    public function endsAtFrom(CarbonInterface $start): CarbonInterface
    {
        return $start->copy()->addHours($this->durationHours());
    }

    private function storedPriceFor(Currency $currency): ?int
    {
        return $this->planPrices()
            ->where('currency', $currency->value)
            ->value('amount_minor');
    }
}
