<?php

use App\Actions\Auth\SendCreatePasswordLink;
use App\Models\User;
use App\Notifications\PasswordWasSetNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $state = 'form';

    public bool $resent = false;

    #[Computed]
    public function user()
    {
        return User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($this->email))])->first();
    }

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request('email', '');

        $user = $this->user;

        if (! $user || ! $this->tokenIsValid($user)) {
            $this->state = 'invalid';

            return;
        }

        if (auth()->check() && auth()->id() !== $user->id) {
            $this->state = 'invalid';
        }
    }

    public function resetPassword(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = $this->user;

        if (! $user || ! $this->tokenIsValid($user)) {
            $this->state = 'invalid';

            return;
        }

        $status = Password::broker('setup')->reset(
            [
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'password_set_at' => now(),
                ])->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
                $user->notify(new PasswordWasSetNotification);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->state = 'invalid';

            return;
        }

        if (! auth()->check()) {
            Auth::login($user, true);
            session()->regenerate();
        }

        session()->flash('status', 'Password created. You can now sign in with your email too.');

        $this->redirect(route('settings'), navigate: true);
    }

    public function resend(): void
    {
        $this->resent = false;

        $user = $this->user;

        if ($user) {
            app(SendCreatePasswordLink::class)->handle($user);
        }

        $this->resent = true;
    }

    private function tokenIsValid(User $user): bool
    {
        return $this->token !== ''
            && Password::broker('setup')->tokenExists($user, $this->token);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    @if ($state === 'form')
        <div class="space-y-2">
            <span class="chip">Optional</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Create your password</h1>
            <p class="text-muted">You can keep using Google, or sign in with this email and a password too.</p>
        </div>

        <form wire:submit="resetPassword" class="mt-8 space-y-4">
            <x-ui.field name="email" label="Email" type="email" wire:model="email" readonly />

            <x-ui.field name="password" label="New password" type="password" wire:model="password" autocomplete="new-password" help="Use at least 8 characters." required />
            <x-ui.field name="password_confirmation" label="Confirm new password" type="password" wire:model="password_confirmation" autocomplete="new-password" required />

            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="resetPassword">
                <span wire:loading.remove wire:target="resetPassword">Create password</span>
                <span wire:loading wire:target="resetPassword">Saving…</span>
            </x-ui.button>
        </form>
    @else
        <div class="space-y-2">
            <span class="chip">Password link</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">This link is no longer valid</h1>
            <p class="text-muted">It may have expired or already been used. You can request a fresh link below.</p>
        </div>

        @if ($resent)
            <x-ui.alert tone="success" class="mt-6">
                If this email belongs to a Praxcamp account, a fresh link is on its way. Check your inbox.
            </x-ui.alert>
        @endif

        @if ($email !== '')
            <div class="mt-6">
                <x-ui.button type="button" wire:click="resend" wire:loading.attr="disabled" wire:target="resend" class="w-full">
                    <span wire:loading.remove wire:target="resend">Send a fresh link</span>
                    <span wire:loading wire:target="resend">Sending…</span>
                </x-ui.button>
            </div>
        @endif

        <p class="mt-6 text-sm text-muted">
            <a href="{{ route('login') }}" wire:navigate class="font-medium text-brand-fg hover:underline">Back to log in</a>
        </p>
    @endif
</div>
