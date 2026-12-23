<?php

use App\Actions\Payments\StartPassCheckout;
use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Support\Seo\PageMeta;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        PageMeta::share('Billing: Praxcamp', 'Your pass, queued pass and receipts.');
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->active()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function activePass()
    {
        return auth()->user()->activePass();
    }

    #[Computed]
    public function queuedPass()
    {
        return auth()->user()->queuedPass();
    }

    #[Computed]
    public function receipts()
    {
        return Order::query()
            ->where('user_id', auth()->id())
            ->where('status', OrderStatus::Paid->value)
            ->whereNotNull('plan_id')
            ->with('plan')
            ->latest('paid_at')
            ->take(12)
            ->get();
    }

    #[Computed]
    public function hasEndedPass(): bool
    {
        return ! $this->activePass
            && auth()->user()->passes()->where('ends_at', '<=', now())->exists();
    }

    public function choose(int $planId, StartPassCheckout $checkout): void
    {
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

<div class="mx-auto max-w-[900px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Billing</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Your pass</h1>
            <p class="text-muted">Current pass, queued pass and receipts. Passes never renew automatically.</p>
        </div>
        <x-ui.pass-status :pass="$this->activePass" :show-empty="true" />
    </div>

    @if (session('status'))
        <x-ui.alert tone="info" class="mt-6">{{ session('status') }}</x-ui.alert>
    @endif

    <section class="card mt-8 p-5 md:p-6">
        <h2 class="text-lg font-bold">Current pass</h2>

        @if ($this->activePass)
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <p class="font-semibold">{{ $this->activePass->plan?->name }}
                    <span class="text-sm font-normal text-muted">&middot; {{ $this->activePass->durationLabel() }}</span>
                </p>
                <x-ui.pass-timer :ends-at="$this->activePass->ends_at" />
            </div>
            <p class="mt-2 text-sm text-muted">
                Ends {{ $this->activePass->ends_at->timezone('Africa/Lagos')->format('j M Y, H:i') }} (Lagos time).
            </p>
        @else
            <p class="mt-2 text-sm text-muted">
                @if ($this->hasEndedPass)
                    Your pass has ended. Pick up where you left off. Choose another window when you are ready.
                @else
                    You do not have an active pass. Your first Build is free, and free-preview Steps stay open.
                @endif
            </p>
            <p class="mt-1 text-sm text-muted">
                Your Showcases, Portfolio and saved answers are yours, always.
            </p>
        @endif
    </section>

    <section class="card mt-4 p-5 md:p-6">
        <h2 class="text-lg font-bold">Queued pass</h2>

        @if ($this->queuedPass)
            <p class="mt-2 font-semibold">{{ $this->queuedPass->plan?->name }}
                <span class="text-sm font-normal text-muted">&middot; {{ $this->queuedPass->durationLabel() }}</span>
            </p>
            <p class="mt-1 text-sm text-muted">
                Starts {{ $this->queuedPass->starts_at->timezone('Africa/Lagos')->format('j M Y, H:i') }}
                and ends {{ $this->queuedPass->ends_at->timezone('Africa/Lagos')->format('j M Y, H:i') }} (Lagos time).
            </p>
        @else
            <p class="mt-2 text-sm text-muted">No pass is waiting. A new pass starts when the current one ends.</p>
        @endif
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-bold">Pick a pass</h2>

        @if ($this->activePass)
            <div class="card mt-4 p-5" role="status">
                <p class="font-semibold">Your pass is still running</p>
                <p class="mt-1 text-sm text-muted">
                    You already have an active pass ending
                    {{ $this->activePass->ends_at->timezone('Africa/Lagos')->format('j M Y, H:i') }} (Lagos time).
                    Buy another pass once it ends. Passes never renew automatically.
                </p>
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ($this->plans as $plan)
                    <x-ui.plan-card :plan="$plan" :action="'choose('.$plan->id.')'" />
                @endforeach
            </div>
            <p class="mt-4 text-sm text-muted">
                Passes don't renew automatically. Your Showcases and Portfolio stay yours, always.
            </p>
        @endif
    </section>

    <section class="card mt-8 p-5 md:p-6">
        <h2 class="text-lg font-bold">Receipts</h2>

        @if ($this->receipts->isEmpty())
            <p class="mt-2 text-sm text-muted">Your receipts will appear here after a pass is confirmed.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Date</th>
                            <th class="px-3 py-2 font-semibold">Pass</th>
                            <th class="px-3 py-2 text-right font-semibold">Amount</th>
                            <th class="px-3 py-2 text-right font-semibold">Order</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($this->receipts as $receipt)
                            <tr>
                                <td class="px-3 py-3 text-muted">{{ $receipt->paid_at?->timezone('Africa/Lagos')->format('j M Y, H:i') }}</td>
                                <td class="px-3 py-3">{{ $receipt->plan?->name ?? 'Pass' }}
                                    <span class="text-xs text-muted">&middot; {{ $receipt->durationLabel() }}</span>
                                </td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $receipt->formattedTotal() }}</td>
                                <td class="px-3 py-3 text-right text-muted tabular-nums">#{{ $receipt->id }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
