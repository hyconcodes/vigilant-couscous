<?php

use App\Actions\Payments\StartPlanCheckout;
use App\Enums\Currency;
use App\Models\Plan;
use App\Support\Seo\PageMeta;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $currency = Currency::Ngn->value;

    public function mount(): void
    {
        if (auth()->check() && auth()->user()->preferred_currency === Currency::Usd) {
            $this->currency = Currency::Usd->value;
        }

        PageMeta::share(
            'Pricing: Praxcamp',
            'One subscription unlocks every Praxcamp Build, Course, Playlist and Path. Choose daily, weekly, monthly or longer access.',
        );
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->active()->orderBy('sort_order')->orderBy('price_ngn_minor')->get();
    }

    #[Computed]
    public function subscription()
    {
        return auth()->user()?->activeSubscription();
    }

    public function subscribe(int $planId, StartPlanCheckout $checkout): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $plan = Plan::query()->active()->findOrFail($planId);
        $currency = Currency::from($this->currency);

        try {
            $order = $checkout->handle(auth()->user(), $plan, $currency);

            $this->redirect(route('checkout.show', $order), navigate: true);
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Checkout could not start. Please try again.');
        }
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="max-w-2xl space-y-2">
        <span class="chip">Pricing</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">One plan. Every Build.</h1>
        <p class="text-muted">
            Subscribe once and unlock every published Build, Course, Playlist and Path. No per-course payments.
            Your access ends when the plan ends.
        </p>
    </div>

    @if ($this->subscription)
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-5">
            <div>
                <p class="font-bold">Your access is active</p>
                <p class="mt-1 text-sm text-muted">
                    {{ $this->subscription->plan_name }} · ends {{ $this->subscription->ends_at->format('j M Y, H:i') }}
                </p>
            </div>
            <x-ui.button href="{{ route('me') }}" wire:navigate variant="secondary" class="w-auto">My learning</x-ui.button>
        </div>
    @endif

    <div class="mt-6 flex flex-wrap items-center gap-2">
        <span class="text-sm font-medium text-muted">Show prices in</span>
        @foreach (Currency::cases() as $option)
            <button
                type="button"
                wire:click="$set('currency', '{{ $option->value }}')"
                @class(['chip', 'chip-on' => $currency === $option->value])
                aria-pressed="{{ $currency === $option->value ? 'true' : 'false' }}"
            >
                {{ $option->value }}
            </button>
        @endforeach
    </div>

    @if ($this->plans->isEmpty())
        <div class="card mt-8 p-8 text-center">
            <h2 class="text-lg font-bold">No plans are available yet</h2>
            <p class="mt-1 text-sm text-muted">An admin needs to publish a subscription plan.</p>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->plans as $plan)
                @php($price = $plan->priceFor($currency))
                <article class="card flex flex-col p-5">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="text-lg font-bold">{{ $plan->name }}</h2>
                        <x-ui.badge tone="doc">{{ $plan->durationLabel() }}</x-ui.badge>
                    </div>

                    <p class="mt-5 text-3xl font-extrabold tracking-[-0.01em] tabular-nums">
                        {{ $price ? \App\Support\MoneyFormatter::format($price, Currency::from($currency)) : 'Not available' }}
                    </p>
                    <p class="mt-1 text-sm text-muted">One-time payment · no automatic renewal.</p>

                    <p class="mt-4 flex-1 text-sm text-muted">{{ $plan->description }}</p>

                    <x-ui.button
                        type="button"
                        wire:click="subscribe({{ $plan->id }})"
                        wire:loading.attr="disabled"
                        wire:target="subscribe"
                        class="mt-5 w-full"
                    >
                        {{ $this->subscription ? 'Extend access' : 'Subscribe' }}
                    </x-ui.button>
                </article>
            @endforeach
        </div>
    @endif

    <p class="mt-8 text-sm text-muted">
        Buying another plan while active adds the new duration after your current end date.
        Community, public Portfolios and public Showcases stay free to browse.
    </p>
</div>
