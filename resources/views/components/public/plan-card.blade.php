@props(['plan', 'highlighted' => false, 'available' => true])

@php
    $amount = $plan->priceFor(\App\Enums\Currency::Ngn);
    $isWeek = $plan->slug === 'week-pass';
    $badge = $isWeek ? 'Best for building a habit' : 'Recommended';
@endphp

<article @class([
    'card flex flex-col p-5 md:p-6',
    'border border-brand-600' => $highlighted,
])>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-xl font-bold">{{ $plan->name }}</h3>
            <p class="mt-1 text-sm text-muted">{{ $plan->durationLabel() }} of full access</p>
        </div>
        @if ($highlighted)
            <x-ui.badge tone="free">{{ $badge }}</x-ui.badge>
        @endif
    </div>

    <p class="mt-6 text-4xl font-extrabold tracking-[-0.02em]">
        @if ($amount !== null)
            <x-money :amount-minor="$amount" :currency="\App\Enums\Currency::Ngn" />
        @else
            &mdash;
        @endif
    </p>

    <p class="mt-3 flex-1 text-sm leading-relaxed text-muted">{{ $plan->description }}</p>

    @if ($amount === null)
        <button type="button" disabled class="btn btn-commit mt-6 w-full cursor-not-allowed opacity-50">
            Available at launch
        </button>
    @elseif (auth()->check() && ! $available)
        <button type="button" disabled class="btn btn-commit mt-6 w-full cursor-not-allowed opacity-50">
            Available at launch
        </button>
    @else
        <form method="POST" action="{{ route('plans.select', $plan) }}" class="mt-6">
            @csrf
            <x-ui.button type="submit" variant="commit" class="w-full">
                Get {{ $plan->name }}
            </x-ui.button>
        </form>
    @endif
</article>
