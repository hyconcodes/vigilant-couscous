<?php

use App\Actions\Auth\GenerateUsername;
use App\Events\ProfileCompleted;
use App\Rules\NotReservedUsername;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $username = '';

    public bool $termsAccepted = false;

    #[Computed]
    public function profile()
    {
        return auth()->user()->profile()->firstOrCreate();
    }

    #[Computed]
    public function missing(): array
    {
        return $this->profile->missingFields();
    }

    public function mount(): void
    {
        $profile = $this->profile;
        $user = auth()->user();

        if ($profile->isComplete()) {
            $this->redirectIntended(route('me'), navigate: true);

            return;
        }

        $this->name = trim((string) $user->name) ?: $profile->suggestedNameFromEmail();
        $this->username = (string) ($user->username ?: app(GenerateUsername::class)->handle($user->email));
        $this->termsAccepted = $profile->terms_accepted_at !== null;
    }

    public function complete(): void
    {
        $profile = $this->profile;
        $user = auth()->user();
        $missing = $profile->missingFields();

        $this->username = Str::lower(trim($this->username));
        $this->name = trim($this->name);

        $rules = [];

        if (in_array('name', $missing, true)) {
            $rules['name'] = ['required', 'string', 'max:100'];
        }

        if (in_array('username', $missing, true)) {
            $rules['username'] = [
                'required',
                'string',
                'lowercase',
                'min:3',
                'max:20',
                'regex:/^[a-z0-9_]+$/',
                new NotReservedUsername,
                Rule::unique('users', 'username')->ignore($user->id),
            ];
        }

        if (in_array('terms_accepted_at', $missing, true)) {
            $rules['termsAccepted'] = ['accepted'];
        }

        if ($rules !== []) {
            $this->validate($rules);
        }

        if (in_array('name', $missing, true)) {
            $user->name = $this->name;
        }

        if (in_array('username', $missing, true)) {
            $user->username = $this->username;
        }

        $user->save();

        if (in_array('terms_accepted_at', $missing, true)) {
            $profile->forceFill([
                'terms_accepted_at' => now(),
                'terms_version' => config('legal.terms_version'),
            ])->save();
        }

        event(new ProfileCompleted($user->fresh()));

        $newUser = (bool) session()->pull('auth.new_user', false);
        $intended = session()->pull('url.intended');
        $hasGoal = session()->has('pending_goal');

        $this->redirect($intended ?: (($newUser || $hasGoal) ? route('quiz.show') : route('me')), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <span class="chip">One last step</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Finish your profile</h1>
        <p class="text-muted">We only need the missing pieces before you start.</p>
    </div>

    <form wire:submit="complete" class="mt-8 space-y-4">
        @if (in_array('name', $this->missing, true))
            <x-ui.field name="name" label="Your name" wire:model="name" autocomplete="name" required />
        @endif

        @if (in_array('username', $this->missing, true))
            <x-ui.field
                name="username"
                label="Username"
                wire:model="username"
                autocomplete="username"
                help="3–20 characters: lowercase letters, numbers or underscores. This is your public link: /u/username."
                required
            />
        @endif

        @if (in_array('terms_accepted_at', $this->missing, true))
            <label class="flex items-start gap-2 text-sm text-muted">
                <input type="checkbox" wire:model="termsAccepted" class="mt-0.5 size-4 rounded border-edge text-brand-fg focus:ring-brand-600" required>
                <span>
                    I agree to the
                    <a href="{{ route('terms') }}" class="font-medium text-brand-fg hover:underline">Terms</a>
                    and
                    <a href="{{ route('privacy') }}" class="font-medium text-brand-fg hover:underline">Privacy Policy</a>.
                </span>
            </label>
            @error('termsAccepted')
                <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        @endif

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="complete">
            <span wire:loading.remove wire:target="complete">Continue</span>
            <span wire:loading wire:target="complete">Saving…</span>
        </x-ui.button>
    </form>
</div>
