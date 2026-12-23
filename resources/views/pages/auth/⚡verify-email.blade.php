<?php

use App\Actions\Auth\EmailOtpService;
use App\Actions\Auth\SendWelcomeEmail;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Support\Auth\LoginDestination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $email = '';

    public string $code = '';

    #[Computed]
    public function user(): ?User
    {
        if (auth()->check()) {
            return auth()->user();
        }

        $id = session('pending_verification_user_id');

        return $id ? User::query()->find($id) : null;
    }

    public function mount(): void
    {
        $user = $this->user;

        if (! $user) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        if ($user->hasVerifiedEmail()) {
            if (! auth()->check()) {
                Auth::login($user, true);
                session()->regenerate();
            }

            $this->redirect(app(LoginDestination::class)->for($user), navigate: true);

            return;
        }

        $this->email = $user->email;
    }

    public function verify(): void
    {
        $user = $this->user;

        if (! $user) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $this->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
        ]);

        try {
            app(EmailOtpService::class)->verify($user, OtpPurpose::EmailVerification, $this->code);
        } catch (ValidationException $exception) {
            $this->addError('code', collect($exception->errors())->flatten()->first() ?? 'That code is not valid.');

            return;
        }

        $alreadySignedIn = auth()->check();
        $goal = session('pending_goal');

        $user->markEmailAsVerified();

        if (! $alreadySignedIn) {
            Auth::login($user, true);
            session()->regenerate();
        }

        session()->forget('pending_verification_user_id');

        app(SendWelcomeEmail::class)->handle($user->fresh(), is_string($goal) ? $goal : null);

        $this->redirect(
            $alreadySignedIn ? route('settings') : app(LoginDestination::class)->for($user),
            navigate: true,
        );
    }

    public function resend(): void
    {
        $user = $this->user;

        if (! $user) {
            return;
        }

        try {
            app(EmailOtpService::class)->send($user, OtpPurpose::EmailVerification);
        } catch (ValidationException $exception) {
            $this->addError('code', collect($exception->errors())->flatten()->first() ?? 'Wait before requesting another code.');

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'A fresh 6-digit code is on its way.');
    }

    public function useDifferentAccount(): void
    {
        if (auth()->check()) {
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
        }

        session()->forget('pending_verification_user_id');
        $this->redirect(route('login'), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <x-auth.steps :current="3" :total="3" label="Verify your email" class="mb-6" />

    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Verify your email</h1>
        <p class="text-muted">
            We sent a 6-digit code to <span class="font-medium text-fg">{{ $email }}</span>.
        </p>
    </div>

    <form wire:submit="verify" class="mt-8 space-y-4">
        <x-ui.otp
            name="code"
            :value="$code"
            help="The code expires in 10 minutes."
            required
        />

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="verify">
            <span wire:loading.remove wire:target="verify">Verify and continue</span>
            <span wire:loading wire:target="verify">Verifying…</span>
        </x-ui.button>
    </form>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <button type="button" wire:click="resend" wire:loading.attr="disabled" wire:target="resend" class="text-sm font-medium text-brand-fg hover:underline">
            Send a new code
        </button>
        <button type="button" wire:click="useDifferentAccount" class="text-sm font-medium text-muted hover:text-fg">
            Use a different account
        </button>
    </div>

    <p class="mt-6 text-xs leading-relaxed text-muted">
        Check your spam folder if the code does not arrive. Codes are single-use and expire after 10 minutes.
    </p>
</div>
