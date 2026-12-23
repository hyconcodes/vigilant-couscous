@props(['plan', 'action' => null, 'href' => null])

@if ($plan->isFlexPass())
    <x-flex-plan-card :plan="$plan" :highlighted="$plan->is_highlighted" :available="(bool) config('features.pass_checkout', true)" />
@else
@php
    $amount = $plan->priceFor(\App\Enums\Currency::Ngn);
    $label = 'Get '.$plan->name;
@endphp

<article {{ $attributes->class(['card flex flex-col p-5', 'border-brand-600' => $plan->is_highlighted]) }}>
    <div class="flex items-start justify-between gap-2">
        <div>
            <h3 class="text-lg font-bold">{{ $plan->name }}</h3>
            <p class="text-sm text-muted">{{ $plan->durationLabel() }} of full access</p>
        </div>
        @if ($plan->is_highlighted)
            <x-ui.badge tone="free">Best for building a habit</x-ui.badge>
        @endif
    </div>

    <p class="mt-5 text-3xl font-extrabold tracking-[-0.01em]">
        @if ($amount !== null)
            <x-money :amount-minor="$amount" :currency="\App\Enums\Currency::Ngn" />
        @else
            —
        @endif
    </p>

    <p class="mt-2 flex-1 text-sm text-muted">{{ $plan->description }}</p>

    @if ($action)
        <x-ui.button type="button" wire:click="{{ $action }}" wire:loading.attr="disabled" variant="commit" class="mt-5 w-full">
            {{ $label }}
        </x-ui.button>
    @else
        <x-ui.button :href="$href ?? route('pricing')" wire:navigate variant="commit" class="mt-5 w-full">
            {{ $label }}
        </x-ui.button>
    @endif
</article>
@endif
