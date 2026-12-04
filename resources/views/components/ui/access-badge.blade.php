@props(['item', 'currency' => null])

@php
    $price = $item->priceFor($currency ?? auth()->user()?->preferred_currency);
@endphp

@if ($item->isFree())
    <x-ui.badge tone="free">Free</x-ui.badge>
@elseif ($price)
    <x-ui.badge tone="paid">
        <x-money :amount-minor="$price->amount_minor" :currency="$price->currency" />
    </x-ui.badge>
@else
    <x-ui.badge tone="paid">Paid</x-ui.badge>
@endif
