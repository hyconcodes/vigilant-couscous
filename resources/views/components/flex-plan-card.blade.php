@props(['plan', 'highlighted' => false, 'available' => true])

@php
    $pricing = app(\App\Support\FlexPassPricing::class);
    $blockHours = \App\Support\FlexPassPricing::BLOCK_HOURS;
    $maxHours = $pricing->maxHours();
    $rate = $plan->priceFor(\App\Enums\Currency::Ngn);
    $rate = $rate !== null && $rate > 0 ? $rate : null;
    $initialHours = (int) $plan->duration_hours;
    $initialHours = intdiv(max($blockHours, $initialHours), $blockHours) * $blockHours;
    $initialHours = min($maxHours, max($blockHours, $initialHours));
    $initialAmount = $rate !== null ? intdiv($initialHours, $blockHours) * $rate : null;
    $canBuy = $rate !== null && (! auth()->check() || $available);
@endphp

<article
    @class([
        'card flex flex-col p-5 md:p-6',
        'border border-brand-600' => $highlighted,
    ])
    data-flex-pass
    data-block-hours="{{ $blockHours }}"
    data-min-hours="{{ $blockHours }}"
    data-max-hours="{{ $maxHours }}"
    data-rate-minor="{{ (int) ($rate ?? 0) }}"
    data-currency-symbol="{{ \App\Enums\Currency::Ngn->symbol() }}"
>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h3 class="text-xl font-bold">{{ $plan->name }}</h3>
            <p class="mt-1 text-sm text-muted">
                {{ $blockHours }}–{{ $maxHours }} hours of full access
            </p>
        </div>
        @if ($highlighted)
            <x-ui.badge tone="free">Best for building a habit</x-ui.badge>
        @endif
    </div>

    <p class="mt-6 text-4xl font-extrabold tracking-[-0.02em] tabular-nums">
        @if ($initialAmount !== null)
            <span data-flex-price>{{ \App\Support\MoneyFormatter::format($initialAmount, \App\Enums\Currency::Ngn) }}</span>
        @else
            &mdash;
        @endif
    </p>

    <p class="mt-1 text-xs font-medium text-muted">
        <span data-flex-duration>{{ \App\Models\Plan::labelForHours($initialHours) }}</span> of full access
        @if ($rate !== null)
            &middot; {{ \App\Support\MoneyFormatter::format($rate, \App\Enums\Currency::Ngn) }} per 24 hours
        @endif
    </p>

    <p class="mt-3 flex-1 text-sm leading-relaxed text-muted">{{ $plan->description }}</p>

    @if ($rate !== null)
        <div class="mt-4">
            <div class="inline-flex items-center gap-1 rounded-pill border border-line bg-canvas p-1" role="group" aria-label="Flex Pass duration">
                <button
                    type="button"
                    data-flex-decrease
                    aria-label="Decrease Flex Pass duration"
                    class="grid size-9 place-items-center rounded-pill text-fg transition hover:bg-chip disabled:cursor-not-allowed disabled:opacity-40"
                    @disabled($initialHours <= $blockHours)
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14" stroke-linecap="round" />
                    </svg>
                </button>

                <span class="min-w-[86px] text-center text-sm font-semibold tabular-nums" data-flex-label aria-live="polite">
                    {{ \App\Models\Plan::labelForHours($initialHours) }}
                </span>

                <button
                    type="button"
                    data-flex-increase
                    aria-label="Increase Flex Pass duration"
                    class="grid size-9 place-items-center rounded-pill text-fg transition hover:bg-chip disabled:cursor-not-allowed disabled:opacity-40"
                    @disabled($initialHours >= $maxHours)
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <p class="mt-2 text-xs text-muted">
                Add or remove 24-hour blocks. Up to {{ $maxHours }} hours. The price follows the Day Pass rate.
            </p>
        </div>
    @endif

    @if (! $canBuy)
        <button type="button" disabled class="btn btn-commit mt-6 w-full cursor-not-allowed opacity-50">
            Available at launch
        </button>
    @else
        <form method="POST" action="{{ route('plans.select', $plan) }}" class="mt-6">
            @csrf
            <input type="hidden" name="hours" value="{{ $initialHours }}" data-flex-input>
            <x-ui.button type="submit" variant="commit" class="w-full">
                Get {{ $plan->name }}
            </x-ui.button>
        </form>
    @endif
</article>
