<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Models\Order;

final class ConfirmCheckoutSession
{
    public function __construct(private readonly MarkOrderPaid $markOrderPaid) {}

    /**
     * @param  array<string, mixed>  $session
     */
    public function handle(Order $order, array $session): OrderStatus
    {
        $status = mb_strtolower((string) ($session['status'] ?? ''));
        $paymentStatus = mb_strtolower((string) ($session['payment_status'] ?? ''));

        if (in_array($status, ['failed', 'expired', 'cancelled'], true)) {
            $next = $status === 'expired' ? OrderStatus::Expired : OrderStatus::Failed;

            $order->forceFill([
                'status' => $next,
                'failure_reason' => 'The checkout did not complete.',
            ])->save();

            return $next;
        }

        $paid = in_array($status, ['completed', 'succeeded', 'paid'], true)
            || in_array($paymentStatus, ['succeeded', 'paid', 'completed'], true);

        if (! $paid) {
            return OrderStatus::Pending;
        }

        $this->markOrderPaid->handle($order);

        return OrderStatus::Paid;
    }
}
