<?php

use App\Actions\Payments\RequestWithdrawal;
use App\Actions\Payments\SavePayoutAccount;
use App\Enums\Currency;
use App\Models\Wallet;
use App\Services\Payments\PaymentSettings;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $bankName = '';

    public string $bankCode = '';

    public string $accountNumber = '';

    public string $accountName = '';

    /** @var array<string, string> */
    public array $withdrawAmounts = ['NGN' => '', 'USD' => ''];

    public function mount(): void
    {
        Gate::authorize('access-studio');

        $this->fillPayoutAccount();
    }

    /**
     * @return array<string, Wallet>
     */
    #[Computed]
    public function wallets(): array
    {
        $wallets = [];

        foreach (Currency::cases() as $currency) {
            $wallets[$currency->value] = Wallet::query()->firstOrCreate([
                'user_id' => auth()->id(),
                'currency' => $currency,
            ]);
        }

        return $wallets;
    }

    #[Computed]
    public function minimums(): array
    {
        $settings = app(PaymentSettings::class);
        $minimums = [];

        foreach (Currency::cases() as $currency) {
            $minimums[$currency->value] = $settings->minWithdrawal($currency);
        }

        return $minimums;
    }

    #[Computed]
    public function withdrawals()
    {
        return auth()->user()->withdrawalRequests()->latest()->get();
    }

    public function savePayoutAccount(SavePayoutAccount $save): void
    {
        Gate::authorize('access-studio');

        $existing = auth()->user()->payoutAccount;

        $validated = $this->validate([
            'bankName' => ['required', 'string', 'max:120'],
            'bankCode' => ['nullable', 'string', 'max:20'],
            'accountNumber' => [$existing ? 'nullable' : 'required', 'string', 'min:6', 'max:34'],
            'accountName' => ['required', 'string', 'max:160'],
        ]);

        $data = [
            'bank_name' => $validated['bankName'],
            'bank_code' => $validated['bankCode'] ?: null,
            'account_name' => $validated['accountName'],
        ];

        if ($validated['accountNumber']) {
            $data['account_number'] = $validated['accountNumber'];
        }

        $account = $save->handle(auth()->user(), $data);

        $this->accountNumber = '';
        $this->fillPayoutAccount();
        $this->dispatch('toast', type: 'success', message: $existing ? 'Payout account updated.' : 'Payout account saved.');
    }

    public function requestWithdrawal(string $currency, RequestWithdrawal $request): void
    {
        Gate::authorize('access-studio');

        $currency = Currency::tryFrom($currency);

        if (! $currency) {
            return;
        }

        $raw = trim((string) ($this->withdrawAmounts[$currency->value] ?? ''));

        try {
            $amountMinor = MoneyFormatter::toMinor($raw, $currency);
            $request->handle(auth()->user(), $currency, $amountMinor);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->addError('withdraw.'.$currency->value, $messages[0]);
            }

            return;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('withdraw.'.$currency->value, $exception->getMessage());

            return;
        }

        $this->withdrawAmounts[$currency->value] = '';
        unset($this->wallets, $this->withdrawals);
        $this->dispatch('toast', type: 'success', message: 'Withdrawal requested. An admin will review it.');
    }

    private function fillPayoutAccount(): void
    {
        $account = auth()->user()->payoutAccount;

        if (! $account) {
            return;
        }

        $this->bankName = $account->bank_name;
        $this->bankCode = $account->bank_code ?? '';
        $this->accountName = $account->account_name;
        $this->accountNumber = '';
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Studio</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Wallet</h1>
            <p class="max-w-2xl text-muted">Sales credit your wallet minus commission. Withdrawals are reviewed by an admin.</p>
        </div>
        <x-ui.button href="{{ route('studio.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Studio</x-ui.button>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        @foreach (Currency::cases() as $currency)
            @php($wallet = $this->wallets[$currency->value])
            <section class="card p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold">{{ $currency->value }}</h2>
                    <x-ui.badge tone="paid">{{ $currency->label() }}</x-ui.badge>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Available</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $wallet->formattedAvailable() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Pending</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $wallet->formattedPending() }}</dd>
                    </div>
                </dl>
            </section>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1fr]">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Payout account</h2>
            <p class="mt-1 text-sm text-muted">
                Bank details are encrypted. We only show the last four digits.
            </p>

            @php($account = auth()->user()->payoutAccount)
            @if ($account)
                <div class="mt-4 rounded-control bg-chip px-4 py-3 text-sm">
                    <p class="font-semibold">{{ $account->bank_name }}</p>
                    <p class="text-muted">{{ $account->account_name }} · {{ $account->maskedAccountNumber() }}</p>
                </div>
            @endif

            <form wire:submit="savePayoutAccount" class="mt-4 space-y-4">
                <x-ui.field name="bankName" label="Bank name" wire:model="bankName" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field name="bankCode" label="Bank code" wire:model="bankCode" />
                    <x-ui.field
                        name="accountName"
                        label="Account name"
                        wire:model="accountName"
                        required
                    />
                </div>
                <x-ui.field
                    name="accountNumber"
                    label="Account number"
                    wire:model="accountNumber"
                    :help="$account ? 'Leave blank to keep the saved number.' : 'Your bank account number.'"
                    :required="! $account"
                />

                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="savePayoutAccount" class="w-auto">
                    {{ $account ? 'Update account' : 'Save account' }}
                </x-ui.button>
            </form>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Request a withdrawal</h2>
            <p class="mt-1 text-sm text-muted">Requests reserve the amount immediately. Rejected requests are returned to your available balance.</p>

            @if (! $account)
                <div class="mt-4 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Add a payout account before requesting a withdrawal.
                </div>
            @endif

            <div class="mt-4 space-y-4">
                @foreach (Currency::cases() as $currency)
                    @php($wallet = $this->wallets[$currency->value])
                    @php($minimum = $this->minimums[$currency->value])
                    <div class="rounded-control border border-line p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold">{{ $currency->value }}</span>
                            <span class="text-sm text-muted tabular-nums">{{ $wallet->formattedAvailable() }} available</span>
                        </div>

                        @if ($minimum === null)
                            <p class="mt-2 text-sm text-muted">Withdrawals open once an admin sets the minimum.</p>
                        @else
                            <p class="mt-1 text-xs text-muted">Minimum {{ MoneyFormatter::format($minimum, $currency) }}</p>
                            <div class="mt-2 flex gap-2">
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    wire:model="withdrawAmounts.{{ $currency->value }}"
                                    class="field"
                                    placeholder="{{ MoneyFormatter::toMajor($minimum, $currency) }}"
                                    aria-label="Withdrawal amount in {{ $currency->value }}"
                                >
                                <x-ui.button type="button" wire:click="requestWithdrawal('{{ $currency->value }}')" variant="secondary" class="w-auto">
                                    Request
                                </x-ui.button>
                            </div>
                            @error('withdraw.'.$currency->value)
                                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="mt-8">
        <h2 class="text-xl font-bold">Withdrawal history</h2>

        @if ($this->withdrawals->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">No withdrawals yet.</div>
        @else
            <div class="card mt-4 divide-y divide-line">
                @foreach ($this->withdrawals as $withdrawal)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-semibold tabular-nums">{{ $withdrawal->formattedAmount() }}</p>
                            <p class="text-xs text-muted">{{ $withdrawal->created_at?->format('j M Y, H:i') }}</p>
                            @if ($withdrawal->note)
                                <p class="mt-1 text-xs text-muted">{{ $withdrawal->note }}</p>
                            @endif
                        </div>
                        <x-ui.badge :tone="$withdrawal->status->isOpen() ? 'paid' : 'free'">
                            {{ $withdrawal->status->label() }}
                        </x-ui.badge>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
