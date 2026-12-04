<?php

namespace App\Models;

use App\Enums\Currency;
use App\Support\MoneyFormatter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['sellable_type', 'sellable_id', 'currency', 'amount_minor'])]
class Price extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'amount_minor' => 'integer',
        ];
    }

    public function sellable(): MorphTo
    {
        return $this->morphTo();
    }

    public function formatted(): string
    {
        return MoneyFormatter::format($this->amount_minor, $this->currency);
    }
}
