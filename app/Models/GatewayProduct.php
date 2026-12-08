<?php

namespace App\Models;

use App\Enums\Currency;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['provider', 'sellable_type', 'sellable_id', 'currency', 'amount_minor', 'product_id'])]
class GatewayProduct extends Model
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
}
