<?php

use App\Actions\Payments\StartCheckout;
use App\Enums\Currency;
use App\Services\Payments\BachsGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public $sellable;

    public string $currency = '';

    public string $continueUrl = '';

    public string $continueLabel = 'Continue';

    public function mount(Model $sellable, ?string $continueUrl = null, string $continueLabel = 'Continue'): void
    {
        $this->sellable = $sellable;
        $this->continueUrl = $continueUrl ?? '';
        $this->continueLabel = $continueLabel;

        $prices = $this->sellable->prices()->get();
        $preferred = auth()->user()?->preferred_currency;

        $this->currency = ($preferred ? $prices->firstWhere('currency', $preferred)?->currency->value : null)
            ?? $prices->first()?->currency->value
            ?? Currency::Ngn->value;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Price>
     */
    #[Computed]
    public function prices()
    {
        $preferred = auth()->user()?->preferred_currency;

        return $this->sellable->prices()->get()
            ->sortBy(fn ($price): int => $price->currency === $preferred ? 0 : 1)
            ->values();
    }

    #[Computed]
    public function selectedPrice()
    {
        return $this->prices->firstWhere(fn ($price): bool => $price->currency->value === $this->currency);
    }

    #[Computed]
    public function owned(): bool
    {
        return auth()->check()
            && (auth()->user()->hasEntitlement($this->sellable)
                || (int) $this->sellable->getAttribute('owner_id') === auth()->id());
    }

    #[Computed]
    public function paymentReady(): bool
    {
        return app(BachsGateway::class)->isConfigured();
    }

    public function buy(): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'));

            return;
        }

        $this->validate([
            'currency' => ['required', Rule::in(Currency::values())],
        ]);

        try {
            $order = app(StartCheckout::class)->handle(
                auth()->user(),
                [$this->sellable],
                Currency::from($this->currency),
            );
        } catch (ValidationException $exception) {
            $this->addError('cart', collect($exception->errors())->flatten()->first());

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Checkout could not start. Please try again.');

            return;
        }

        $this->redirect(route('checkout.show', $order), navigate: true);
    }
};
?>

<div class="space-y-2">
    @if ($this->owned)
        @if ($continueUrl !== '')
            <x-ui.button href="{{ $continueUrl }}" wire:navigate class="w-auto">{{ $continueLabel }}</x-ui.button>
        @endif
    @elseif (! auth()->check())
        <x-ui.button href="{{ route('login') }}" wire:navigate class="w-auto">Log in to buy</x-ui.button>
    @elseif (! $this->paymentReady)
        <x-ui.button type="button" disabled class="w-auto">
            {{ $this->selectedPrice ? 'Buy' : 'Paid' }}
        </x-ui.button>
        <p class="text-sm text-muted">Checkout is opening soon.</p>
    @else
        <div class="flex flex-wrap items-center gap-3">
            @if ($this->prices->count() > 1)
                <select wire:model.live="currency" class="field w-auto" aria-label="Currency">
                    @foreach ($this->prices as $price)
                        <option value="{{ $price->currency->value }}">{{ $price->currency->value }}</option>
                    @endforeach
                </select>
            @endif

            <x-ui.button type="button" wire:click="buy" wire:loading.attr="disabled" wire:target="buy" class="w-auto">
                <span wire:loading.remove wire:target="buy">
                    Buy for
                    @if ($this->selectedPrice)
                        <x-money :amount-minor="$this->selectedPrice->amount_minor" :currency="$this->selectedPrice->currency" />
                    @endif
                </span>
                <span wire:loading wire:target="buy">Starting checkout…</span>
            </x-ui.button>
        </div>
    @endif

    @error('cart')
        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
    @enderror
</div>
