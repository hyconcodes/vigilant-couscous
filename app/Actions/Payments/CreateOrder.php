<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\User;
use App\Services\Payments\PaymentSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class CreateOrder
{
    public function __construct(private readonly PaymentSettings $settings) {}

    /**
     * @param  list<Model>  $sellables
     */
    public function handle(User $user, array $sellables, Currency $currency): Order
    {
        $unique = collect($sellables)
            ->filter()
            ->unique(fn (Model $sellable): string => $sellable->getMorphClass().':'.$sellable->getKey())
            ->values();

        if ($unique->isEmpty()) {
            throw new InvalidArgumentException('Choose at least one paid item.');
        }

        $commissionBps = $this->settings->commissionBps();
        $lines = [];

        foreach ($unique as $sellable) {
            if (! $sellable instanceof Build && ! $sellable instanceof Course && ! $sellable instanceof Playlist && ! $sellable instanceof Path) {
                throw new InvalidArgumentException('That item cannot be purchased.');
            }

            if (! $sellable->isPublished() || ! $sellable->isPaid()) {
                throw new InvalidArgumentException('Only published paid content can be purchased.');
            }

            if ((int) $sellable->owner_id === $user->id) {
                throw ValidationException::withMessages(['cart' => 'You cannot buy your own content.']);
            }

            if (Entitlement::query()
                ->where('user_id', $user->id)
                ->where('sellable_type', $sellable->getMorphClass())
                ->where('sellable_id', $sellable->getKey())
                ->active()
                ->exists()) {
                throw ValidationException::withMessages(['cart' => 'You already own '.$sellable->title.'.']);
            }

            $price = $sellable->priceFor($currency);

            if (! $price || $price->amount_minor <= 0) {
                throw ValidationException::withMessages(['cart' => $sellable->title.' has no '.$currency->value.' price yet.']);
            }

            $commissionMinor = intdiv($price->amount_minor * $commissionBps, 10000);

            $lines[] = [
                'sellable' => $sellable,
                'unit_price_minor' => $price->amount_minor,
                'commission_minor' => $commissionMinor,
                'publisher_earning_minor' => $price->amount_minor - $commissionMinor,
            ];
        }

        return DB::transaction(function () use ($user, $currency, $commissionBps, $lines): Order {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'currency' => $currency,
                'total_minor' => array_sum(array_column($lines, 'unit_price_minor')),
                'status' => OrderStatus::Pending,
                'gateway' => 'bachs',
                'expires_at' => now()->addHour(),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'sellable_type' => $line['sellable']->getMorphClass(),
                    'sellable_id' => $line['sellable']->getKey(),
                    'publisher_id' => $line['sellable']->owner_id,
                    'unit_price_minor' => $line['unit_price_minor'],
                    'commission_bps' => $commissionBps,
                    'commission_minor' => $line['commission_minor'],
                    'publisher_earning_minor' => $line['publisher_earning_minor'],
                ]);
            }

            return $order->refresh()->load(['items.sellable', 'user']);
        });
    }
}
