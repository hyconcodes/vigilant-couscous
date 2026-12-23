<?php

use App\Actions\Payments\ConfirmPassPayment;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);

        $this->order = $order->load(['plan', 'pass']);

        $activePass = auth()->user()->activePass();

        if ($this->order->isPending() && $activePass !== null) {
            session()->flash('status', 'You already have an active pass ending '
                .$activePass->ends_at?->timezone('Africa/Lagos')->format('j M Y, H:i').' (Lagos time). '
                .'Buy another pass once it ends.');

            $this->redirect(route('account.billing'), navigate: true);
        }
    }

    public function checkStatus(BachsGateway $gateway, ConfirmPassPayment $confirm): void
    {
        Gate::authorize('view', $this->order);

        if (! $this->order->isPending()) {
            return;
        }

        if (! $this->order->gateway_reference) {
            $this->dispatch('toast', type: 'warning', message: 'This order has no checkout reference yet.');

            return;
        }

        if (! $gateway->isConfigured()) {
            $this->dispatch('toast', type: 'warning', message: 'Payments are not configured yet.');

            return;
        }

        try {
            $session = $gateway->retrieveCheckoutSession($this->order->gateway_reference);
            $this->order = $confirm->handle($this->order, $session)->load(['plan', 'pass']);

            $this->dispatch(
                'toast',
                type: $this->order->isPaid() ? 'success' : 'info',
                message: match ($this->order->status) {
                    OrderStatus::Paid => 'Payment confirmed. Your pass is ready.',
                    OrderStatus::Failed => 'The payment failed. You can start a new checkout.',
                    OrderStatus::Expired => 'This checkout expired. Start a new one.',
                    default => 'Still waiting for Bachs to confirm. Try again in a moment.',
                },
            );
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Could not check the payment status. Try again.');
        }
    }

    /**
     * The Bachs webhook confirms the order in the background. Poll only the
     * local order so the page switches to "paid" without a manual click.
     */
    public function refreshStatus(): void
    {
        if (! $this->order->isPending()) {
            return;
        }

        $this->order = $this->order->fresh(['plan', 'pass']);

        if ($this->order->isPending()) {
            return;
        }

        $this->dispatch(
            'toast',
            type: $this->order->isPaid() ? 'success' : 'info',
            message: match ($this->order->status) {
                OrderStatus::Paid => 'Payment confirmed. Your pass is ready.',
                OrderStatus::Failed => 'The payment did not complete. You can start a new checkout.',
                OrderStatus::Expired => 'This checkout expired. Start a new one.',
                default => 'Payment status updated.',
            },
        );
    }
};
?>

<div
    class="mx-auto max-w-[900px] px-4 py-10 md:px-6 md:py-16"
    @if ($order->status === OrderStatus::Pending) wire:poll.5s="refreshStatus" @endif
>
    <div class="space-y-2">
        <span class="chip">Checkout</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">
            {{ $order->isPaid() ? 'Payment confirmed' : 'Complete your payment' }}
        </h1>
        <p class="text-muted">Order #{{ $order->id }} · {{ $order->formattedTotal() }}</p>
    </div>

    <div class="card mt-8 p-5 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.badge :tone="$order->isPaid() ? 'free' : ($order->status === OrderStatus::Pending ? 'paid' : 'locked')">
                {{ $order->status->label() }}
            </x-ui.badge>
            <span class="text-sm text-muted">{{ $order->created_at?->format('j M Y, H:i') }}</span>
        </div>

        @if ($order->plan)
            <div class="mt-5 rounded-control border border-line bg-canvas p-4">
                <p class="font-semibold">{{ $order->plan->name }}</p>
                <p class="mt-1 text-sm text-muted">{{ $order->durationLabel() }} of full Praxcamp access.</p>
                <p class="mt-2 text-xs text-muted">One payment. No auto-renewal. Your Showcases and Portfolio stay yours.</p>

                @if ($order->pass)
                    <p class="mt-2 text-sm text-muted">
                        @if ($order->pass->isActive())
                            Active now. Ends {{ $order->pass->ends_at->timezone('Africa/Lagos')->format('j M Y, H:i') }} (Lagos time).
                        @else
                            Queued. Starts {{ $order->pass->starts_at->timezone('Africa/Lagos')->format('j M Y, H:i') }}
                            and ends {{ $order->pass->ends_at->timezone('Africa/Lagos')->format('j M Y, H:i') }} (Lagos time).
                        @endif
                    </p>
                @endif
            </div>
        @endif

        <div class="mt-4 flex items-center justify-between border-t border-line pt-4 font-bold">
            <span>Total</span>
            <span>{{ $order->formattedTotal() }}</span>
        </div>

        @if ($order->status === OrderStatus::Pending)
            <div class="mt-6 space-y-3">
                @if ($order->gateway_checkout_url)
                    <x-ui.button href="{{ $order->gateway_checkout_url }}" variant="commit" class="w-auto">
                        Pay now with Bachs
                    </x-ui.button>
                @endif

                <x-ui.button type="button" wire:click="checkStatus" wire:loading.attr="disabled" wire:target="checkStatus" variant="secondary" class="w-auto">
                    <span wire:loading.remove wire:target="checkStatus">Check status now</span>
                    <span wire:loading wire:target="checkStatus">Checking…</span>
                </x-ui.button>

                <p class="text-sm text-muted">
                    Keep this page open. It updates automatically when Bachs confirms your payment.
                    You can also check now; refreshing is safe.
                </p>
            </div>
        @elseif ($order->isPaid())
            <div class="mt-6 space-y-4">
                <p class="text-sm text-muted">
                    Your pass is ready. Every published Build, Course, Playlist and Path is unlocked while it is active.
                </p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button href="{{ route('explore') }}" wire:navigate class="w-auto">Start learning</x-ui.button>
                    <x-ui.button href="{{ route('account.billing') }}" wire:navigate variant="secondary" class="w-auto">View billing</x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-6 space-y-3">
                <p class="text-sm text-muted">{{ $order->failure_reason ?? 'This order did not complete.' }}</p>
                <x-ui.button href="{{ route('pricing') }}" wire:navigate variant="secondary" class="w-auto">Choose a pass again</x-ui.button>
            </div>
        @endif
    </div>
</div>
