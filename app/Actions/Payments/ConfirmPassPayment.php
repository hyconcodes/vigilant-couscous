<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Mail\OrderReceipt;
use App\Models\Order;
use App\Models\Pass;
use App\Notifications\WebPushNotification;
use App\Support\MoneyFormatter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

final class ConfirmPassPayment
{
    /**
     * @param  array<string, mixed>  $session
     */
    public function handle(Order $order, array $session): Order
    {
        return DB::transaction(function () use ($order, $session): Order {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $status = strtolower((string) ($session['status'] ?? ''));
            $paymentStatus = strtolower((string) ($session['payment_status'] ?? ''));

            if ($status === 'expired') {
                if ($order->isPending()) {
                    $order->forceFill(['status' => OrderStatus::Expired])->save();
                }

                return $order;
            }

            if (in_array($status, ['failed', 'cancelled'], true) || $paymentStatus === 'failed') {
                if ($order->isPending()) {
                    $order->forceFill([
                        'status' => OrderStatus::Failed,
                        'failure_reason' => 'The payment did not complete.',
                    ])->save();
                }

                return $order;
            }

            if ($status !== 'completed' && $paymentStatus !== 'succeeded') {
                return $order;
            }

            $this->assertAmountMatches($order, $session);

            $wasPending = $order->isPending();

            if ($wasPending) {
                $order->forceFill([
                    'status' => OrderStatus::Paid,
                    'paid_at' => now(),
                    'failure_reason' => null,
                ])->save();
            }

            $pass = $this->createPass($order);

            if ($wasPending) {
                $this->sendReceipt($order, $pass);
            }

            return $order->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function assertAmountMatches(Order $order, array $session): void
    {
        $amount = $session['amount'] ?? null;

        if (! is_string($amount) && ! is_numeric($amount)) {
            throw new RuntimeException('Bachs did not return a payment amount.');
        }

        $sessionMinor = MoneyFormatter::toMinor((string) $amount, $order->currency);
        $expectedMinor = (int) ($order->amount_minor ?? $order->total_minor);

        if ($sessionMinor !== $expectedMinor) {
            throw new RuntimeException('The paid amount does not match the order amount.');
        }
    }

    private function createPass(Order $order): Pass
    {
        $existing = $order->pass()->first();

        if ($existing) {
            return $existing;
        }

        $order->loadMissing('plan', 'user');

        if (! $order->plan) {
            throw new RuntimeException('The order has no pass plan.');
        }

        $latestEnds = $order->user->passes()
            ->notRevoked()
            ->where('ends_at', '>', now())
            ->max('ends_at');

        $startsAt = $latestEnds ? Carbon::parse($latestEnds) : now();
        $durationHours = $order->durationHours();
        $endsAt = $startsAt->copy()->addHours($durationHours);

        return Pass::query()->create([
            'user_id' => $order->user_id,
            'plan_id' => $order->plan_id,
            'duration_hours' => $durationHours,
            'order_id' => $order->id,
            'source' => Pass::SOURCE_PURCHASE,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);
    }

    private function sendReceipt(Order $order, Pass $pass): void
    {
        $order->loadMissing('plan', 'user');

        if (! $order->user || ! $order->plan) {
            return;
        }

        Mail::to($order->user->email)->queue(new OrderReceipt($order));

        $endsAt = $pass->ends_at->copy()->timezone('Africa/Lagos')->format('j M Y, H:i');

        $order->user->notify(new WebPushNotification(
            'purchase_receipt',
            'Pass confirmed',
            $order->plan->name.' ('.$order->durationLabel().') is active. Your access ends '.$endsAt.' (Lagos time).',
            route('account.billing'),
        ));
    }
}
