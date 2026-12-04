@props(['amountMinor', 'currency'])

<span {{ $attributes->class('tabular-nums') }}>
    {{ \App\Support\MoneyFormatter::format((int) $amountMinor, $currency) }}
</span>
