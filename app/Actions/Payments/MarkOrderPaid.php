<?php

namespace App\Actions\Payments;

use App\Enums\LedgerEntryStatus;
use App\Enums\OrderStatus;
use App\Enums\WalletEntryType;
use App\Mail\OrderReceipt;
use App\Mail\SaleMade;
use App\Models\Order;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Services\Payments\PaymentSettings;
use App\Support\Notifications\PushNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class MarkOrderPaid
{
    public function __construct(
        private readonly GrantEntitlements $grantEntitlements,
        private readonly ReleaseWalletEarnings $releaseEarnings,
        private readonly ActivateSubscription $activateSubscription,
        private readonly PaymentSettings $settings,
        private readonly PushNotifier $push,
    ) {}

    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === OrderStatus::Paid) {
                return $locked->load(['plan', 'items']);
            }

            $locked->forceFill([
                'status' => OrderStatus::Paid,
                'paid_at' => $locked->paid_at ?? now(),
                'failure_reason' => null,
            ])->save();

            if ($locked->isPlanOrder()) {
                $locked->load('plan', 'user');
                $subscription = $this->activateSubscription->handle($locked);

                try {
                    Mail::to($locked->user->email)->queue(new OrderReceipt($locked));
                } catch (\Throwable $exception) {
                    report($exception);
                }

                $this->push->send(
                    $locked->user,
                    'purchase_receipt',
                    'Subscription active',
                    'Your Praxcamp access is active until '.$subscription->ends_at->format('j M Y').'.',
                    route('me'),
                );

                return $locked->refresh()->load('plan', 'user');
            }

            $locked->load('items.sellable', 'items.publisher', 'user');
            $this->grantEntitlements->handle($locked);

            $availableAt = now()->addDays($this->settings->holdDays());

            foreach ($locked->items as $item) {
                if ($item->publisher_earning_minor <= 0) {
                    continue;
                }

                $wallet = Wallet::query()->firstOrCreate([
                    'user_id' => $item->publisher_id,
                    'currency' => $locked->currency,
                ]);

                WalletLedgerEntry::query()->create([
                    'wallet_id' => $wallet->id,
                    'type' => WalletEntryType::SaleCredit,
                    'amount_minor' => $item->publisher_earning_minor,
                    'status' => LedgerEntryStatus::Pending,
                    'available_at' => $availableAt,
                    'order_item_id' => $item->id,
                    'reference' => 'order:'.$locked->id,
                ]);

                $this->releaseEarnings->handle($wallet);
            }

            try {
                Mail::to($locked->user->email)->queue(new OrderReceipt($locked));

                $locked->items
                    ->pluck('publisher')
                    ->filter()
                    ->unique('id')
                    ->each(fn ($publisher) => Mail::to($publisher->email)->queue(new SaleMade($locked, $publisher)));
            } catch (\Throwable $exception) {
                report($exception);
            }

            $this->push->send(
                $locked->user,
                'purchase_receipt',
                'Purchase confirmed',
                'Your content is ready in My learning.',
                route('me'),
            );

            $locked->items
                ->pluck('publisher')
                ->filter()
                ->unique('id')
                ->each(fn ($publisher) => $this->push->send(
                    $publisher,
                    'sale_made',
                    'You made a sale',
                    'A learner bought your content.',
                    route('studio.wallet'),
                ));

            return $locked->refresh()->load('items');
        });
    }
}
