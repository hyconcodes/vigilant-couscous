<p><strong>Thanks for your purchase.</strong></p>

<p>Order #{{ $order->id }} · {{ $order->formattedTotal() }}</p>

@if ($order->plan)
    <p>Pass: {{ $order->plan->name }} · {{ $order->plan->durationLabel() }}</p>
    <p>Your pass is active in Billing.</p>
@else
    <p>Your pass is being prepared. Open Billing to check the status.</p>
@endif
