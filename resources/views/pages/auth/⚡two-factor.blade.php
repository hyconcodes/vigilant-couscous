<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Models\User;
use App\Support\Auth\LoginDestination;
use App\Support\Http\RateLimit;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $code = '';

    public bool $recovery = false;

    public function mount(): void
    {
        if (! session()->has('login.id')) {
            $this->redirect(route('login'), navigate: true);
        }
    }

    public function verify(TwoFactorAuthenticationProvider $provider, RecordAuditEntry $audit): void
    {
        $user = $this->pendingUser();

        if (! $user) {
            return;
        }

        $this->validate(['code' => ['required', 'string', 'max:64']]);

        $identity = $user->id.'|'.request()->ip();

        if (($seconds = RateLimit::remaining('two_factor', $identity)) !== null) {
            $this->addError('code', 'Too many attempts. Try again in '.$seconds.' seconds.');

            return;
        }

        if ($this->recovery) {
            $code = trim($this->code);

            if (! in_array($code, $user->recoveryCodes(), true)) {
                RateLimit::hit('two_factor', $identity);
                $this->addError('code', 'That recovery code is not valid.');

                return;
            }

            $user->replaceRecoveryCode($code);
            $audit->handle($user, 'security.recovery_code_used', $user);
        } else {
            $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

            if (! $provider->verify($secret, trim($this->code))) {
                RateLimit::hit('two_factor', $identity);
                $this->addError('code', 'That code is not valid.');

                return;
            }
        }

        RateLimit::clear('two_factor', $identity);

        $this->complete($user);
    }

    public function useRecoveryCode(): void
    {
        $this->recovery = true;
        $this->code = '';
        $this->resetValidation();
    }

    public function useApp(): void
    {
        $this->recovery = false;
        $this->code = '';
        $this->resetValidation();
    }

    public function cancel(): void
    {
        session()->forget(['login.id', 'login.remember']);

        $this->redirect(route('login'), navigate: true);
    }

    private function pendingUser(): ?User
    {
        $id = (int) session('login.id');
        $user = $id > 0 ? User::query()->find($id) : null;

        if (! $user || ! $user->hasEnabledTwoFactorAuthentication()) {
            session()->forget(['login.id', 'login.remember']);

            $this->redirect(route('login'), navigate: true);

            return null;
        }

        return $user;
    }

    private function complete(User $user): void
    {
        Auth::login($user, (bool) session('login.remember'));

        session()->forget(['login.id', 'login.remember']);
        session()->regenerate();

        $this->redirectIntended(app(LoginDestination::class)->for($user), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <span class="chip">One more step</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Two-factor check</h1>
        <p class="text-muted">
            @if ($recovery)
                Enter one of the recovery codes you saved when you turned on two-factor.
            @else
                Enter the 6-digit code from your authenticator app.
            @endif
        </p>
    </div>

    <form wire:submit="verify" class="card mt-8 space-y-4 p-5 md:p-6">
        <label class="block">
            <span class="text-sm font-medium text-fg">
                {{ $recovery ? 'Recovery code' : 'Authentication code' }}
            </span>
            <input
                type="text"
                wire:model="code"
                inputmode="{{ $recovery ? 'text' : 'numeric' }}"
                autocomplete="one-time-code"
                maxlength="{{ $recovery ? 20 : 6 }}"
                autofocus
                @class([
                    'field mt-1.5 text-center font-mono text-lg tracking-[0.3em]',
                    'field-error' => $errors->has('code'),
                ])
            >
            @error('code')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </label>

        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="verify" class="w-full">
            <span wire:loading.remove wire:target="verify">Verify and continue</span>
            <span wire:loading wire:target="verify">Checking…</span>
        </x-ui.button>

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            @if ($recovery)
                <button type="button" wire:click="useApp" class="font-medium text-brand-fg hover:underline">
                    Use the app instead
                </button>
            @else
                <button type="button" wire:click="useRecoveryCode" class="font-medium text-brand-fg hover:underline">
                    Use a recovery code
                </button>
            @endif

            <button type="button" wire:click="cancel" class="font-medium text-muted hover:text-fg">
                Cancel
            </button>        </div>
    </form>

    <p class="mt-6 text-xs leading-relaxed text-muted">
        Lost your device and your recovery codes? Contact support from the Contact page and we will verify your account before resetting two-factor.
    </p>
</div>