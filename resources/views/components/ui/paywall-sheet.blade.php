@props(['plans' => null, 'href' => null])

@php
    $plans ??= \App\Models\Plan::query()->active()->orderBy('sort_order')->get();
    $href ??= route('pricing');
@endphp

<section {{ $attributes->class('card border border-brand-100 p-5 md:p-6') }} aria-labelledby="paywall-title">
    <div class="max-w-xl space-y-2">
        <span class="chip">Passes</span>
        <h2 id="paywall-title" class="text-xl font-bold tracking-[-0.01em]">Unlock with a pass</h2>
        <p class="text-sm text-muted">Get full access to every Path, Course and Build, at any hour you like.</p>
        <p class="text-sm text-muted">A focused window to finish this Build, at the hours you choose.</p>
    </div>

    @if ($plans->isNotEmpty())
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <x-ui.plan-card :plan="$plan" :href="$href" />
            @endforeach
        </div>
    @endif

    <p class="mt-4 text-xs text-muted">
        Passes don't renew automatically. Your Showcases and Portfolio stay yours, always.
    </p>
</section>
