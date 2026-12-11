<?php

use App\Actions\Payments\StartPassCheckout;
use App\Enums\Currency;
use App\Models\Plan;
use App\Support\Seo\PageMeta;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        PageMeta::share(
            'Pricing: Praxcamp',
            'A Day Pass or Week Pass unlocks every Praxcamp Build, Course, Playlist and Path. Your first Build is free.',
        );
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Plan>
     */
    #[Computed]
    public function plans()
    {
        return Plan::query()->active()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function activePass()
    {
        return auth()->user()?->activePass();
    }

    public function choose(int $planId, StartPassCheckout $checkout): void
    {
        if (! auth()->check()) {
            $this->redirect(route('register'), navigate: true);

            return;
        }

        $plan = Plan::query()->active()->findOrFail($planId);

        try {
            $order = $checkout->handle(auth()->user(), $plan, Currency::Ngn);

            $this->redirect(route('checkout.show', $order), navigate: true);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', type: 'warning', message: collect($exception->errors())->flatten()->first());
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Checkout could not start. Please try again.');
        }
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="max-w-2xl space-y-3">
        <span class="chip">Pricing</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">One pass. Every Build.</h1>
        <p class="text-muted">
            Pick a short window and give it your full attention. A pass unlocks every published Build, Course,
            Playlist and Path while it lasts.
        </p>
        @auth
            <x-ui.pass-status :pass="$this->activePass" />
        @endauth
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        @forelse ($this->plans as $plan)
            <x-ui.plan-card :plan="$plan" :action="'choose('.$plan->id.')'" />
        @empty
            <div class="card p-8 text-center sm:col-span-2">
                <h2 class="text-lg font-bold">No passes are available yet</h2>
                <p class="mt-1 text-sm text-muted">The superadmin needs to publish the Day Pass and Week Pass.</p>
            </div>
        @endforelse
    </div>

    <p class="mt-4 text-sm text-muted">
        Passes don't renew automatically. Your Showcases and Portfolio stay yours, always.
    </p>

    <section class="mt-10 grid gap-4 md:grid-cols-2">
        <div class="card p-5">
            <h2 class="text-lg font-bold">What stays free?</h2>
            <p class="mt-2 text-sm text-muted">
                Your first Build is free, selected Steps are free previews, and every public Path overview and
                Showcase stays open. Your own Showcases, Portfolio and saved answers are never locked.
            </p>
        </div>
        <div class="card p-5">
            <h2 class="text-lg font-bold">Do passes renew?</h2>
            <p class="mt-2 text-sm text-muted">
                No. A pass ends on its own. If you buy another pass while one is active, the new pass waits
                and starts when the current one ends.
            </p>
        </div>
    </section>

    <div class="mt-8 flex flex-wrap gap-3">
        <x-ui.button href="{{ route('explore') }}" wire:navigate variant="secondary" class="w-auto">Explore free content</x-ui.button>
        @guest
            <x-ui.button href="{{ route('register') }}" wire:navigate variant="secondary" class="w-auto">Create an account</x-ui.button>
        @endguest
    </div>
</div>
