<p><strong>Thanks for your purchase.</strong></p>

<p>Order #{{ $order->id }} · {{ $order->formattedTotal() }}</p>

@if ($order->plan)
    <p>Subscription: {{ $order->plan->name }} · {{ $order->plan->durationLabel() }}</p>
    <p>Your access is active in My learning.</p>
@else
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->sellable?->title ?? 'Item' }} — {{ \App\Support\MoneyFormatter::format($item->unit_price_minor, $order->currency) }}</li>
        @endforeach
    </ul>

    <p>Your content is unlocked in My learning.</p>
@endif
