<?php

use App\Actions\Auth\EmailOtpService;
use App\Actions\Auth\SendPasswordSetupCode;
use App\Actions\Profile\UpdateProfile;
use App\Enums\OtpPurpose;
use App\Rules\NotReservedUsername;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $country = '';

    public string $headline = '';

    public string $bio = '';

    public string $mentorBio = '';

    /** @var array<int, array{label: string, url: string}> */
    public array $links = [];

    public $avatar = null;

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    #[Computed]
    public function googleAccount()
    {
        return auth()->user()->socialAccounts()->where('provider', 'google')->first();
    }

    #[Computed]
    public function hasPassword(): bool
    {
        return auth()->user()->hasPassword();
    }

    public function mount(): void
    {
        $user = auth()->user()->loadMissing('profile');
        $profile = $user->profile;

        $this->name = $user->name;
        $this->username = $user->username ?? '';
        $this->email = $user->email;
        $this->country = $user->country ?? '';
        $this->headline = $profile?->headline ?? '';
        $this->bio = $profile?->bio ?? '';
        $this->mentorBio = $profile?->mentor_bio ?? '';

        $this->links = collect($profile?->links ?? [])
            ->map(fn (array $link): array => [
                'label' => (string) ($link['label'] ?? ''),
                'url' => (string) ($link['url'] ?? ''),
            ])
            ->values()
            ->all();

        if ($this->links === []) {
            $this->links = [['label' => '', 'url' => '']];
        }
    }

    public function addLink(): void
    {
        $this->links[] = ['label' => '', 'url' => ''];
    }

    public function removeLink(int $index): void
    {
        unset($this->links[$index]);
        $this->links = array_values($this->links);

        if ($this->links === []) {
            $this->links = [['label' => '', 'url' => '']];
        }
    }

    public function saveProfile(): void
    {
        $user = auth()->user();
        $emailChanged = Str::lower(trim($this->email)) !== $user->email;

        $this->username = Str::lower(trim($this->username));

        if ($this->username !== $user->username && $user->username_changed_at !== null) {
            $this->addError('username', 'You can only change your username once. This link is already set.');

            return;
        }

        $profile = $user->profile()->firstOrCreate();

        $this->authorize('update', $profile);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'lowercase',
                'min:3',
                'max:20',
                'regex:/^[a-z0-9_]+$/',
                new NotReservedUsername,
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'country' => ['required', 'string', 'size:2', Rule::in(array_keys(config('countries')))],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'mentorBio' => ['nullable', 'string', 'max:2000'],
            'links' => ['array', 'max:5'],
            'links.*.label' => ['nullable', 'string', 'max:40'],
            'links.*.url' => ['nullable', 'url', 'max:255'],
            'avatar' => ['nullable', 'image', 'max:30720'],
        ]);

        $links = collect($this->links)
            ->map(fn (array $link): array => [
                'label' => trim((string) ($link['label'] ?? '')),
                'url' => trim((string) ($link['url'] ?? '')),
            ])
            ->filter(fn (array $link): bool => $link['label'] !== '' && $link['url'] !== '')
            ->values()
            ->all();

        app(UpdateProfile::class)->handle($user, [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'country' => $validated['country'],
            'headline' => $validated['headline'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'links' => $links,
            'mentor_bio' => $validated['mentorBio'] ?? null,
        ]);

        if ($this->avatar) {
            $profile = $user->profile()->firstOrCreate();
            $oldPath = $profile->avatar_path;
            $oldDisk = $profile->avatar_source === 'google' ? 'public' : 'r2';

            try {
                $newPath = $this->avatar->store('avatars/'.$user->id, 'r2');
            } catch (\Throwable) {
                $newPath = false;
            }

            if (! $newPath) {
                $this->addError('avatar', 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Profile saved, but the avatar could not be uploaded.');

                return;
            }

            $profile->forceFill([
                'avatar_path' => $newPath,
                'avatar_source' => 'upload',
            ])->save();

            if ($oldPath) {
                try {
                    Storage::disk($oldDisk)->delete($oldPath);
                } catch (\Throwable) {
                    // The new avatar is already saved; a leftover old file is harmless.
                }
            }

            $this->avatar = null;
        }

        $user->refresh();

        if ($emailChanged) {
            app(EmailOtpService::class)->send($user, OtpPurpose::EmailVerification, false);

            session()->put('pending_verification_user_id', $user->id);

            $this->redirect(route('verification.notice'), navigate: true);

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Profile saved.');
    }

    public function removeAvatar(): void
    {
        $profile = auth()->user()->profile()->firstOrCreate();

        $this->authorize('update', $profile);

        if ($profile->avatar_path) {
            try {
                $disk = $profile->avatar_source === 'google' ? 'public' : 'r2';
                Storage::disk($disk)->delete($profile->avatar_path);
            } catch (\Throwable) {
                $this->addError('avatar', 'Could not delete the old avatar. Check the storage configuration.');

                return;
            }
        }

        $profile->forceFill(['avatar_path' => null, 'avatar_source' => null])->save();
        $this->avatar = null;
        $this->dispatch('toast', type: 'success', message: 'Avatar removed.');
    }

    public function updatePassword(): void
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = auth()->user();
        $user->forceFill([
            'password' => $validated['new_password'],
            'password_set_at' => now(),
        ])->save();

        $this->reset('current_password', 'new_password', 'new_password_confirmation');
        $this->dispatch('toast', type: 'success', message: 'Password updated.');
    }

    public function createPassword(SendPasswordSetupCode $sendCode): void
    {
        $user = auth()->user();

        if ($user->hasPassword()) {
            $this->dispatch('toast', type: 'error', message: 'This account already has a password. Use Change password instead.');

            return;
        }

        try {
            $sendCode->handle($user);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', type: 'error', message: collect($exception->errors())->flatten()->first() ?? 'Wait before requesting another code.');

            return;
        }

        $this->redirect(route('account.create-password'), navigate: true);
    }

    public function disconnectGoogle(): void
    {
        $user = auth()->user();

        if (! $user->hasPassword()) {
            $this->dispatch('toast', type: 'error', message: 'Create a password first so you can still sign in.');

            return;
        }

        $user->socialAccounts()->where('provider', 'google')->delete();
        unset($this->googleAccount);

        $this->dispatch('toast', type: 'success', message: 'Google disconnected.');
    }
};
?>

@php($profile = auth()->user()->profile)

<div class="mx-auto max-w-[920px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">{{ auth()->user()->role->label() }}</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Settings</h1>
        <p class="text-muted">Your profile, account details and sign-in methods.</p>
        <a href="{{ route('quiz.show') }}" wire:navigate class="inline-flex text-sm font-medium text-brand-fg hover:underline">
            Retake the onboarding quiz
        </a>
    </div>

    @error('google')
        <x-ui.alert tone="danger" class="mt-6">{{ $message }}</x-ui.alert>
    @enderror

    <form wire:submit="saveProfile" class="mt-8 space-y-6">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Profile</h2>
            <p class="mt-1 text-sm text-muted">This is what other learners see on your Portfolio.</p>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($avatar)
                    <img src="{{ $avatar->temporaryUrl() }}" alt="New avatar preview" class="size-16 rounded-full object-cover">
                @elseif ($profile?->avatarUrl())
                    <img src="{{ $profile->avatarUrl() }}" alt="{{ auth()->user()->name }}" class="size-16 rounded-full object-cover">
                @else
                    <x-ui.avatar :user="auth()->user()" size="lg" />
                @endif

                <div class="space-y-2">
                    <label for="avatar" class="block text-sm font-medium text-fg">Avatar</label>
                    <input
                        id="avatar"
                        type="file"
                        wire:model="avatar"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                    >
                    <p class="text-xs text-muted">JPG, PNG or WebP, up to 30 MB. Stored on Cloudflare R2.</p>
                    @error('avatar')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if ($profile?->avatar_path)
                        <button type="button" wire:click="removeAvatar" class="text-sm font-medium text-danger-ink hover:underline">
                            Remove avatar
                        </button>
                    @endif
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <x-ui.field name="name" label="Name" wire:model="name" autocomplete="name" required />
                <x-ui.field
                    name="username"
                    label="Username"
                    wire:model="username"
                    autocomplete="username"
                    help="3–20 characters: lowercase letters, numbers or underscores. This is your public link: /u/username."
                    :readonly="auth()->user()->username_changed_at !== null"
                    required
                />
                <p class="text-xs text-muted">
                    @if (auth()->user()->username_changed_at)
                        You have used your one username change. Your public link is /u/{{ auth()->user()->username }}.
                    @else
                        You can change your username once. Your public link will change to /u/your-new-name.
                    @endif
                </p>
                <x-ui.field name="email" label="Email" type="email" wire:model="email" autocomplete="email" required />

                <div class="relative" x-data="{ open: false, query: '' }">
                    <label class="block text-sm font-medium text-fg">Country <span class="text-danger-ink" aria-hidden="true">*</span></label>
                    <button
                        type="button"
                        class="field mt-1.5 flex items-center gap-3 text-left"
                        @click="open = !open"
                        :aria-expanded="open"
                    >
                        @if ($country && isset(config('countries')[$country]))
                            <img src="/flags/4x3/{{ strtolower($country) }}.svg" alt="" class="h-4 w-6 rounded-sm object-cover">
                            <span>{{ config('countries')[$country] }}</span>
                        @else
                            <span class="text-muted">Select your country</span>
                        @endif
                        <svg class="ml-auto size-4 shrink-0 text-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"></path>
                        </svg>
                    </button>

                    <div x-cloak x-show="open" @click.outside="open = false" class="absolute z-30 mt-2 w-full rounded-control border border-line bg-raised p-2 shadow-lift">
                        <label for="country-search" class="sr-only">Search countries</label>
                        <input id="country-search" type="search" x-model="query" class="field h-10" placeholder="Search countries">
                        <div class="mt-2 max-h-64 overflow-y-auto">
                            @foreach (config('countries') as $code => $name)
                                <button
                                    type="button"
                                    wire:click="$set('country', '{{ $code }}')"
                                    @click="open = false; query = ''"
                                    x-show='query === "" || @js(strtolower($name)).includes(query.toLowerCase())'
                                    class="flex w-full items-center gap-3 rounded-control px-2 py-2 text-left text-sm hover:bg-chip"
                                >
                                    <img src="/flags/4x3/{{ strtolower($code) }}.svg" alt="" class="h-4 w-6 shrink-0 rounded-sm object-cover">
                                    <span>{{ $name }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @error('country') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-xs text-muted">Used for your flag and to show you in your country.</p>
                </div>

                <x-ui.field name="headline" label="Headline" wire:model="headline" help="One short line about what you are learning or building." />
            </div>

            <div class="mt-4 space-y-4">
                <x-ui.textarea name="bio" label="Bio" wire:model="bio" rows="4" help="Optional. Keep it short and useful." />

                @if (auth()->user()->isMentor())
                    <x-ui.textarea name="mentorBio" label="Mentor bio" wire:model="mentorBio" rows="4" help="Shown on your published content." />
                @endif
            </div>

            <fieldset class="mt-6 space-y-2">
                <legend class="text-sm font-medium text-fg">Links</legend>
                <p class="text-xs text-muted">Up to 5 links. A label and a full URL are both required for a link to be saved.</p>

                @foreach ($links as $index => $link)
                    <div class="grid gap-2 sm:grid-cols-[1fr_1.5fr_auto]" wire:key="profile-link-{{ $index }}">
                        <input
                            type="text"
                            wire:model="links.{{ $index }}.label"
                            class="field"
                            placeholder="Label"
                            aria-label="Link label {{ $index + 1 }}"
                        >
                        <input
                            type="url"
                            wire:model="links.{{ $index }}.url"
                            class="field"
                            placeholder="https://"
                            aria-label="Link URL {{ $index + 1 }}"
                        >
                        <button type="button" wire:click="removeLink({{ $index }})" class="icon-btn" aria-label="Remove link {{ $index + 1 }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke-linecap="round"/></svg>
                        </button>
                        @error('links.'.$index.'.label')
                            <p class="text-xs font-medium text-danger-ink sm:col-span-2">{{ $message }}</p>
                        @enderror
                        @error('links.'.$index.'.url')
                            <p class="text-xs font-medium text-danger-ink sm:col-span-2">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                @if (count($links) < 5)
                    <button type="button" wire:click="addLink" class="text-sm font-medium text-brand-fg hover:underline">
                        Add another link
                    </button>
                @endif
            </fieldset>

            <div class="mt-6">
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveProfile,avatar">
                    <span wire:loading.remove wire:target="saveProfile,avatar">Save profile</span>
                    <span wire:loading wire:target="saveProfile,avatar">Saving…</span>
                </x-ui.button>
            </div>
        </section>
    </form>

    <div class="mt-6">
        <livewire:push-settings />
    </div>

    <section class="card mt-6 p-5 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold">Billing</h2>
                <p class="mt-1 text-sm text-muted">Your current pass, queued pass and receipts.</p>
            </div>
            <x-ui.button href="{{ route('account.billing') }}" wire:navigate variant="secondary" class="w-auto">Open billing</x-ui.button>
        </div>
    </section>

    <section class="card mt-6 p-5 md:p-6">
        <h2 class="text-lg font-bold">Appearance</h2>
        <p class="mt-1 text-sm text-muted">Choose Light, Dark or System. System follows your device setting.</p>
        <div class="mt-4 max-w-md">
            <livewire:theme-switcher />
        </div>
    </section>

    <section class="card mt-6 p-5 md:p-6">
        <h2 class="text-lg font-bold">Sign-in methods</h2>
        <p class="mt-1 text-sm text-muted">Google is the primary sign-in. A password is optional.</p>

        <div class="mt-5 divide-y divide-line">
            <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div class="flex items-center gap-3">
                    <img src="/brand/google-g.svg" alt="" width="20" height="20" aria-hidden="true">
                    <div>
                        <p class="font-semibold">Google</p>
                        @if ($this->googleAccount)
                            <p class="text-sm text-muted">{{ $this->googleAccount->email }}</p>
                        @else
                            <p class="text-sm text-muted">Not connected</p>
                        @endif
                    </div>
                </div>

                @if ($this->googleAccount)
                    <button
                        type="button"
                        wire:click="disconnectGoogle"
                        wire:confirm="Disconnect Google from this account?"
                        @disabled(! $this->hasPassword)
                        class="text-sm font-medium text-danger-ink hover:underline disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Disconnect
                    </button>
                @else
                    <x-ui.button href="{{ route('auth.google.redirect', ['intent' => 'link']) }}" variant="secondary" class="w-auto">
                        Connect
                    </x-ui.button>
                @endif
            </div>

            @if ($this->googleAccount && ! $this->hasPassword)
                <p class="py-2 text-xs text-muted">
                    Add a password before disconnecting Google, otherwise you will have no way to sign in. We will email you a 6-digit code.
                </p>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div>
                    <p class="font-semibold">Password</p>
                    <p class="text-sm text-muted">{{ $this->hasPassword ? 'Set' : 'Not set' }}</p>
                </div>

                @if ($this->hasPassword)
                    <a href="#password" class="text-sm font-medium text-brand-fg hover:underline">Change password</a>
                @else
                    <button type="button" wire:click="createPassword" wire:loading.attr="disabled" wire:target="createPassword" class="text-sm font-medium text-brand-fg hover:underline">
                        Create a password
                    </button>
                @endif
            </div>
        </div>
    </section>

    @if ($this->hasPassword)
        <section id="password" class="card mt-6 scroll-mt-20 p-5 md:p-6">
            <h2 class="text-lg font-bold">Change password</h2>
            <p class="mt-1 text-sm text-muted">Use at least 8 characters. You will stay logged in after changing it.</p>

            <form wire:submit="updatePassword" class="mt-5 space-y-4">
                <x-ui.field name="current_password" label="Current password" type="password" wire:model="current_password" autocomplete="current-password" required />
                <x-ui.field name="new_password" label="New password" type="password" wire:model="new_password" autocomplete="new-password" required />
                <x-ui.field name="new_password_confirmation" label="Confirm new password" type="password" wire:model="new_password_confirmation" autocomplete="new-password" required />

                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="updatePassword">
                    <span wire:loading.remove wire:target="updatePassword">Update password</span>
                    <span wire:loading wire:target="updatePassword">Updating…</span>
                </x-ui.button>
            </form>
        </section>
    @endif
</div>
