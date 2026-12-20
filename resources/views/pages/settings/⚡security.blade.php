<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public string $currentPassword = '';

    public string $code = '';

    public bool $showRecovery = false;

    public string $passkeyName = '';

    public string $passkeyPassword = '';

    public function mount(): void
    {
        $this->user = auth()->user()->fresh();
        $this->passkeyName = (string) session()->pull('reauth.passkey_name', '');
    }

    public function enabled(): bool
    {
        return $this->user->hasEnabledTwoFactorAuthentication();
    }

    public function pending(): bool
    {
        return ! $this->enabled() && filled($this->user->two_factor_secret);
    }

    public function qrSvg(): ?string
    {
        return $this->pending() ? $this->user->twoFactorQrCodeSvg() : null;
    }

    public function secret(): ?string
    {
        if (! $this->pending()) {
            return null;
        }

        return Fortify::currentEncrypter()->decrypt($this->user->two_factor_secret);
    }

    /**
     * @return list<string>
     */
    public function recoveryCodes(): array
    {
        return $this->enabled() ? array_values($this->user->recoveryCodes()) : [];
    }

    public function enable(EnableTwoFactorAuthentication $enable, RecordAuditEntry $audit): void
    {
        if (! $this->passwordConfirmed()) {
            return;
        }

        $enable($this->user);

        $audit->handle($this->user, 'security.2fa_started', $this->user);
        $this->refreshUser();

        $this->dispatch('toast', type: 'success', message: 'Scan the QR code, then confirm with a code.');
    }

    public function confirm(ConfirmTwoFactorAuthentication $confirm, RecordAuditEntry $audit): void
    {
        $this->validate(['code' => ['required', 'digits:6']]);

        try {
            $confirm($this->user, $this->code);
        } catch (ValidationException $exception) {
            $this->addError('code', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $audit->handle($this->user, 'security.2fa_enabled', $this->user);
        $this->refreshUser();
        $this->code = '';
        $this->showRecovery = true;

        $this->dispatch('toast', type: 'success', message: 'Two-factor authentication is on.');
    }

    public function disable(DisableTwoFactorAuthentication $disable, RecordAuditEntry $audit): void
    {
        if (! $this->passwordConfirmed()) {
            return;
        }

        $disable($this->user);

        $audit->handle($this->user, 'security.2fa_disabled', $this->user);
        $this->refreshUser();
        $this->showRecovery = false;

        $this->dispatch('toast', type: 'warning', message: 'Two-factor authentication is off.');
    }

    public function regenerate(GenerateNewRecoveryCodes $regenerate, RecordAuditEntry $audit): void
    {
        if (! $this->enabled()) {
            return;
        }

        $regenerate($this->user);

        $audit->handle($this->user, 'security.recovery_codes_regenerated', $this->user);
        $this->refreshUser();
        $this->showRecovery = true;

        $this->dispatch('toast', type: 'success', message: 'New recovery codes generated. The old ones no longer work.');
    }

    /**
     * @return list<array{id: int, name: string, authenticator: string|null, created_at: string|null, last_used_at: string|null}>
     */
    public function passkeys(): array
    {
        return auth()->user()->passkeys()->latest()->get()
            ->map(fn ($passkey): array => [
                'id' => (int) $passkey->id,
                'name' => (string) $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at' => $passkey->created_at?->toFormattedDateString(),
                'last_used_at' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->all();
    }

    public function startPasskeyRegistration(): void
    {
        $this->validate(['passkeyName' => ['required', 'string', 'max:60']]);

        if ($this->user->hasPassword()) {
            $this->validate(['passkeyPassword' => ['required', 'string']]);

            if (! Hash::check($this->passkeyPassword, (string) $this->user->password)) {
                $this->addError('passkeyPassword', 'That password is not correct.');

                return;
            }

            $this->passkeyPassword = '';
        } elseif (! $this->recentlyReauthenticated()) {
            session(['reauth.passkey_name' => trim($this->passkeyName)]);

            $this->redirect(route('auth.google.redirect', ['intent' => 'reauth']));

            return;
        }

        // Fortify's password.confirm middleware reads this marker before the
        // browser calls the passkey endpoints. Password accounts were checked
        // above; Google-only accounts checked in with Google in the last 15
        // minutes, or were sent back through Google just now.
        session(['auth.password_confirmed_at' => time()]);

        $this->dispatch('passkey-register', name: trim($this->passkeyName));
    }

    public function deletePasskey(int $passkeyId, DeletePasskey $delete, RecordAuditEntry $audit): void
    {
        if (! $this->user->hasPassword() && ! $this->recentlyReauthenticated()) {
            $this->redirect(route('auth.google.redirect', ['intent' => 'reauth']));

            return;
        }

        $passkey = auth()->user()->passkeys()->whereKey($passkeyId)->first();

        if (! $passkey) {
            return;
        }

        $delete($this->user, $passkey);

        $audit->handle($this->user, 'security.passkey_deleted', $this->user);

        $this->dispatch('toast', type: 'warning', message: 'Passkey removed.');
    }

    private function recentlyReauthenticated(): bool
    {
        $at = (int) session('auth.reauthenticated_at', 0);

        return $at > 0 && (time() - $at) <= (int) config('auth.password_timeout', 900);
    }

    private function passwordConfirmed(): bool
    {
        if (! $this->user->hasPassword()) {
            $this->addError('currentPassword', 'Add a password to your account before using two-factor authentication.');

            return false;
        }

        $this->validate(['currentPassword' => ['required', 'string']]);

        if (! Hash::check($this->currentPassword, $this->user->password)) {
            $this->addError('currentPassword', 'That password is not correct.');

            return false;
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->currentPassword = '';

        return true;
    }

    private function refreshUser(): void
    {
        $this->user = $this->user->fresh();
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16" x-on:passkey-registered.window="$wire.set('passkeyName', ''); $wire.$refresh()">
    <div class="space-y-2">
        @if (! $user->requiresSecondFactor() || $user->hasSecondFactor())
            <a href="{{ route('settings') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to settings</a>
        @endif
        <span class="chip">Security</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Security</h1>
        <p class="max-w-2xl text-muted">
            Protect your account with two-factor authentication and sign in faster with a passkey stored on your device.
            Google sign-in is already protected by Google and is not affected.
        </p>
    </div>

    @error('google')
        <x-ui.alert tone="danger" class="mt-6">{{ $message }}</x-ui.alert>
    @enderror

    @if ($user->requiresSecondFactor() && ! $user->hasSecondFactor())
        <x-ui.alert tone="warning" class="mt-6">
            Your role requires a second factor. Add an authenticator app or a passkey below to keep using Praxcamp.
        </x-ui.alert>
    @endif

    @unless ($user->hasPassword())
        <div class="card mt-6 p-5">
            <p class="text-sm text-muted">
                Your account signs in with Google and has no password yet. Add a password first, then come back to turn on two-factor.
            </p>
            <div class="mt-4">
                <x-ui.button href="{{ route('account.create-password') }}" wire:navigate variant="secondary" class="w-auto">Set a password</x-ui.button>
            </div>
        </div>
    @else
        <section class="card mt-6 p-5 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold">Authenticator app</h2>
                    <p class="mt-1 text-sm text-muted">
                        @if ($this->enabled())
                            On. A code is required after your password.
                        @elseif ($this->pending())
                            Scan the code below, then confirm with a 6-digit code.
                        @else
                            Off. Your password is the only step.
                        @endif
                    </p>
                </div>

                <x-ui.badge :tone="$this->enabled() ? 'free' : ($this->pending() ? 'paid' : 'locked')">
                    {{ $this->enabled() ? 'On' : ($this->pending() ? 'Setup started' : 'Off') }}
                </x-ui.badge>
            </div>

            @if ($this->pending())
                <div class="mt-5 grid gap-5 sm:grid-cols-[200px_1fr] sm:items-start">
                    <div class="rounded-control border border-line bg-white p-3">
                        {!! $this->qrSvg() !!}
                    </div>

                    <div class="space-y-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Or enter this key</p>
                            <p class="mt-1 break-all font-mono text-sm">{{ $this->secret() }}</p>
                        </div>

                        <form wire:submit="confirm" class="space-y-3">
                            <label class="block">
                                <span class="text-sm font-medium text-fg">Code from the app</span>
                                <input
                                    type="text"
                                    wire:model="code"
                                    inputmode="numeric"
                                    maxlength="6"
                                    autocomplete="one-time-code"
                                    @class(['field mt-1.5 text-center font-mono text-lg tracking-[0.3em]', 'field-error' => $errors->has('code')])
                                >
                                @error('code')
                                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                                @enderror
                            </label>

                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="confirm" class="w-auto">
                                Turn on two-factor
                            </x-ui.button>
                        </form>

                        <button type="button" wire:click="disable" class="text-sm font-medium text-muted hover:text-danger-ink">
                            Cancel setup
                        </button>
                    </div>
                </div>
            @elseif ($this->enabled())
                @if ($showRecovery)
                    <div class="mt-5 rounded-control border border-amber-soft bg-amber-soft p-4 text-amber-ink">
                        <p class="text-sm font-semibold">Save these recovery codes now</p>
                        <p class="mt-1 text-xs">Each code works once. They are the only way in if you lose the device.</p>

                        <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">
                            @foreach ($this->recoveryCodes() as $recoveryCode)
                                <span class="rounded-control bg-white/60 px-2 py-1 text-center">{{ $recoveryCode }}</span>
                            @endforeach
                        </div>

                        <a
                            href="data:text/plain;charset=utf-8,{{ rawurlencode(implode("\n", $this->recoveryCodes())) }}"
                            download="praxcamp-recovery-codes.txt"
                            class="mt-3 inline-flex text-sm font-semibold underline"
                        >
                            Download as a text file
                        </a>
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="regenerate" wire:confirm="Generate new recovery codes? The old ones stop working." class="text-sm font-medium text-brand-fg hover:underline">
                        New recovery codes
                    </button>
                    <span class="text-subtle" aria-hidden="true">·</span>
                    <button type="button" wire:click="$set('showRecovery', {{ $showRecovery ? 'false' : 'true' }})" class="text-sm font-medium text-brand-fg hover:underline">
                        {{ $showRecovery ? 'Hide recovery codes' : 'Show recovery codes' }}
                    </button>
                </div>

                <form wire:submit="disable" class="mt-6 space-y-3 border-t border-line pt-5">
                    <p class="text-sm text-muted">Turn two-factor off. This needs your current password.</p>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <label class="block flex-1">
                            <span class="text-sm font-medium text-fg">Current password</span>
                            <input type="password" wire:model="currentPassword" autocomplete="current-password" @class(['field mt-1.5', 'field-error' => $errors->has('currentPassword')])>
                        </label>

                        <x-ui.button type="submit" wire:confirm="Turn off two-factor authentication?" variant="secondary" class="w-full sm:w-auto">
                            Turn off
                        </x-ui.button>
                    </div>

                    @error('currentPassword')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                </form>
            @else
                <form wire:submit="enable" class="mt-5 space-y-3">
                    <label class="block max-w-sm">
                        <span class="text-sm font-medium text-fg">Current password</span>
                        <input type="password" wire:model="currentPassword" autocomplete="current-password" @class(['field mt-1.5', 'field-error' => $errors->has('currentPassword')])>
                    </label>

                    @error('currentPassword')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror

                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="enable" class="w-auto">
                        Set up two-factor
                    </x-ui.button>
                </form>
            @endif
        </section>
    @endunless

    @php($passkeys = $this->passkeys())

    <section class="card mt-6 p-5 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold">Passkeys</h2>
                <p class="mt-1 text-sm text-muted">
                    Sign in with Face ID, Touch ID, Windows Hello or your device PIN instead of typing a password.
                </p>
            </div>

            <x-ui.badge :tone="$passkeys !== [] ? 'free' : 'locked'">
                {{ $passkeys !== [] ? count($passkeys).' added' : 'Off' }}
            </x-ui.badge>
        </div>

        @if ($passkeys !== [])
            <ul class="mt-5 divide-y divide-line overflow-hidden rounded-control border border-line">
                @foreach ($passkeys as $passkey)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="text-sm font-semibold text-fg">{{ $passkey['name'] }}</p>
                            <p class="text-xs text-muted">
                                {{ $passkey['authenticator'] ?? 'Passkey' }}
                                <span aria-hidden="true">·</span>
                                @if ($passkey['last_used_at'])
                                    Last used {{ $passkey['last_used_at'] }}
                                @else
                                    Never used
                                @endif
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="deletePasskey({{ $passkey['id'] }})"
                            wire:confirm="Remove this passkey? You will not be able to use it to sign in again."
                            class="text-sm font-medium text-muted hover:text-danger-ink"
                        >
                            Remove
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        <form wire:submit="startPasskeyRegistration" class="mt-5 space-y-4 border-t border-line pt-5">
            <p class="text-sm text-muted">
                @if ($user->hasPassword())
                    Give the passkey a name you will recognise later, then confirm with your current password.
                @else
                    Give the passkey a name you will recognise later. We confirm passkey changes with a quick Google sign-in.
                @endif
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium text-fg">Passkey name</span>
                    <input
                        type="text"
                        wire:model="passkeyName"
                        maxlength="60"
                        placeholder="My phone"
                        autocomplete="off"
                        @class(['field mt-1.5', 'field-error' => $errors->has('passkeyName')])
                    >
                    @error('passkeyName')
                        <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                </label>

                @if ($user->hasPassword())
                    <label class="block">
                        <span class="text-sm font-medium text-fg">Current password</span>
                        <input
                            type="password"
                            wire:model="passkeyPassword"
                            autocomplete="current-password"
                            @class(['field mt-1.5', 'field-error' => $errors->has('passkeyPassword')])
                        >
                        @error('passkeyPassword')
                            <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                    </label>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="submit" class="w-auto" wire:loading.attr="disabled" wire:target="startPasskeyRegistration">
                    <span wire:loading.remove wire:target="startPasskeyRegistration">Add a passkey</span>
                    <span wire:loading wire:target="startPasskeyRegistration">Waiting for your device…</span>
                </x-ui.button>

                <span class="text-xs text-muted" data-passkey-status aria-live="polite"></span>
            </div>
        </form>
    </section>

    <p class="mt-6 text-xs leading-relaxed text-muted">
        Lost your device, recovery codes or passkey? Contact support and we will verify your account before restoring access.
    </p>
</div>