<?php

use App\Actions\Payments\ConfirmCheckoutSession;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Payments\BachsGateway;
use App\Support\Content\ContentLink;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);

        $this->order = $order->load(['plan', 'subscription', 'items.sellable', 'items.publisher']);
    }

    public function checkStatus(BachsGateway $gateway, ConfirmCheckoutSession $confirm): void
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
            $status = $confirm->handle($this->order, $session);
            $this->order = $this->order->refresh()->load(['plan', 'subscription', 'items.sellable', 'items.publisher']);

            $this->dispatch(
                'toast',
                type: $status === OrderStatus::Paid ? 'success' : 'info',
                message: match ($status) {
                    OrderStatus::Paid => $this->order->isPlanOrder()
                        ? 'Payment confirmed. Your subscription is active.'
                        : 'Payment confirmed. Your content is unlocked.',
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
};
?>

<div class="mx-auto max-w-[900px] px-4 py-10 md:px-6 md:py-16">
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
                <p class="mt-1 text-sm text-muted">{{ $order->plan->durationLabel() }} of full Praxcamp access.</p>
                @if ($order->subscription)
                    <p class="mt-2 text-sm text-muted">Access ends {{ $order->subscription->ends_at->format('j M Y, H:i') }}.</p>
                @endif
            </div>
        @else
            <ul class="mt-5 divide-y divide-line">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $item->sellable?->title ?? 'Item unavailable' }}</p>
                            <p class="text-sm text-muted">{{ ContentLink::typeLabel($item->sellable) }} · {{ $item->publisher?->name }}</p>
                        </div>
                        <span class="shrink-0 text-sm font-semibold">
                            <x-money :amount-minor="$item->unit_price_minor" :currency="$order->currency" />
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-4 flex items-center justify-between border-t border-line pt-4 font-bold">
            <span>Total</span>
            <span>{{ $order->formattedTotal() }}</span>
        </div>

        @if ($order->status === OrderStatus::Pending)
            <div class="mt-6 space-y-3">
                @if ($order->gateway_checkout_url)
                    <x-ui.button href="{{ $order->gateway_checkout_url }}" class="w-auto">
                        Pay now
                    </x-ui.button>
                @endif

                <x-ui.button type="button" wire:click="checkStatus" wire:loading.attr="disabled" wire:target="checkStatus" variant="secondary" class="w-auto">
                    <span wire:loading.remove wire:target="checkStatus">I have paid — check status</span>
                    <span wire:loading wire:target="checkStatus">Checking…</span>
                </x-ui.button>

                <p class="text-sm text-muted">
                    Payment confirmation can take a moment. Bachs notifies us securely; refreshing this page is safe.
                </p>
            </div>
        @elseif ($order->isPaid())
            <div class="mt-6 space-y-4">
                <p class="text-sm text-muted">
                    {{ $order->isPlanOrder() ? 'Your subscription is active. Every published Build, Course, Playlist and Path is unlocked.' : 'Your purchase is unlocked. Start with any item below.' }}
                </p>
                <div class="flex flex-wrap gap-2">
                    @if (! $order->isPlanOrder())
                        @foreach ($order->items as $item)
                            @php($url = ContentLink::url($item->sellable))
                            @if ($url)
                                <x-ui.button href="{{ $url }}" wire:navigate variant="secondary" class="w-auto">
                                    Open {{ $item->sellable->title }}
                                </x-ui.button>
                            @endif
                        @endforeach
                    @endif
                    <x-ui.button href="{{ route('me') }}" wire:navigate variant="secondary" class="w-auto">My learning</x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-6 space-y-3">
                <p class="text-sm text-muted">{{ $order->failure_reason ?? 'This order did not complete.' }}</p>
                <x-ui.button href="{{ route('explore') }}" wire:navigate variant="secondary" class="w-auto">Browse Explore</x-ui.button>
            </div>
        @endif
    </div>
</div>
