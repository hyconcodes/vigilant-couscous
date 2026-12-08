<p><strong>You made a sale.</strong></p>

<p>{{ $order->user->name }} bought:</p>

<ul>
    @foreach ($order->items->where('publisher_id', $publisher->id) as $item)
        <li>{{ $item->sellable?->title ?? 'Item' }} — earning {{ \App\Support\MoneyFormatter::format($item->publisher_earning_minor, $order->currency) }}</li>
    @endforeach
</ul>

<p>The earning is in your wallet, subject to the platform hold period.</p>
