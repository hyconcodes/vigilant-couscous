<?php

use App\Actions\Settings\UpdateSettings;
use App\Enums\SettingKey;
use App\Models\Setting;
use App\Support\Branding\AppIconProcessor;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $platformName = '';

    public string $platformTagline = '';

    public string $contactEmail = '';

    public bool $googleLoginEnabled = false;

    public string $publicThemeToggle = 'xmas';

    public string $assistantName = 'Beth';

    public $assistantAvatar = null;

    public string $socialInstagram = '';

    public string $socialLinkedIn = '';

    public string $socialX = '';

    public string $socialYouTube = '';

    public string $socialTikTok = '';

    /** @var list<array{label: string, url: string}> */
    public array $socialLinks = [];

    public $authArtLight = null;

    public $authArtDark = null;

    public string $freePreviewsPerBuild = '';

    public string $dayPassReminderHours = '';

    public string $weekPassReminderHours = '';

    public string $flexPassMaxHours = '';

    public string $aiDailyBuildQuota = '';

    public string $aiDailyAssistQuota = '';

    public string $aiProvider = '';

    public string $aiModel = '';

    public string $aiBaseUrl = '';

    public string $aiApiKey = '';

    public bool $hasAiApiKey = false;

    public $logoLight = null;

    public $logoDark = null;

    public $appIcon = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Setting::class);

        $this->loadSettings();
    }

    public function save(): void
    {
        $this->authorize('update', Setting::class);

        $this->validate([
            'platformName' => ['required', 'string', 'max:60'],
            'platformTagline' => ['required', 'string', 'max:120'],
            'contactEmail' => ['nullable', 'email', 'max:255'],
            'googleLoginEnabled' => ['boolean'],
            'publicThemeToggle' => ['required', 'in:xmas,lamp,celestial'],
            'assistantName' => ['required', 'string', 'max:40'],
            'assistantAvatar' => ['nullable', 'image', 'max:30720'],
            'freePreviewsPerBuild' => ['nullable', 'integer', 'min:0', 'max:20'],
            'dayPassReminderHours' => ['nullable', 'integer', 'min:0', 'max:48'],
            'weekPassReminderHours' => ['nullable', 'integer', 'min:0', 'max:168'],
            'flexPassMaxHours' => ['nullable', 'integer', 'min:24', 'max:8760', 'multiple_of:24'],
            'aiDailyBuildQuota' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'aiDailyAssistQuota' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'aiProvider' => ['nullable', 'string', 'max:80'],
            'aiModel' => ['nullable', 'string', 'max:120'],
            'aiBaseUrl' => ['nullable', 'url', 'max:255'],
            'aiApiKey' => ['nullable', 'string', 'max:2048'],
            'logoLight' => ['nullable', 'image', 'max:30720'],
            'logoDark' => ['nullable', 'image', 'max:30720'],
            'appIcon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:30720', 'dimensions:min_width=512,min_height=512,ratio=1/1'],
            'socialInstagram' => ['nullable', 'url', 'max:255'],
            'socialLinkedIn' => ['nullable', 'url', 'max:255'],
            'socialX' => ['nullable', 'url', 'max:255'],
            'socialYouTube' => ['nullable', 'url', 'max:255'],
            'socialTikTok' => ['nullable', 'url', 'max:255'],
            'socialLinks' => ['array'],
            'socialLinks.*.label' => ['nullable', 'string', 'max:40'],
            'socialLinks.*.url' => ['nullable', 'url', 'max:255'],
            'authArtLight' => ['nullable', 'image', 'max:30720'],
            'authArtDark' => ['nullable', 'image', 'max:30720'],
        ]);

        $values = [
            SettingKey::PlatformName->value => $this->platformName,
            SettingKey::PlatformTagline->value => $this->platformTagline,
            SettingKey::ContactEmail->value => $this->contactEmail !== '' ? $this->contactEmail : null,
            SettingKey::GoogleLoginEnabled->value => $this->googleLoginEnabled,
            SettingKey::PublicThemeToggle->value => $this->publicThemeToggle,
            SettingKey::AssistantName->value => $this->assistantName,
            SettingKey::FreePreviewsPerBuild->value => $this->intOrNull($this->freePreviewsPerBuild),
            SettingKey::DayPassReminderHours->value => $this->intOrNull($this->dayPassReminderHours),
            SettingKey::WeekPassReminderHours->value => $this->intOrNull($this->weekPassReminderHours),
            SettingKey::FlexPassMaxHours->value => $this->intOrNull($this->flexPassMaxHours),
            SettingKey::AiDailyBuildQuota->value => $this->intOrNull($this->aiDailyBuildQuota),
            SettingKey::AiDailyAssistQuota->value => $this->intOrNull($this->aiDailyAssistQuota),
            SettingKey::AiProvider->value => $this->aiProvider !== '' ? $this->aiProvider : null,
            SettingKey::AiModel->value => $this->aiModel !== '' ? $this->aiModel : null,
            SettingKey::AiBaseUrl->value => $this->aiBaseUrl !== '' ? $this->aiBaseUrl : null,
            SettingKey::SocialInstagram->value => $this->urlOrNull($this->socialInstagram),
            SettingKey::SocialLinkedIn->value => $this->urlOrNull($this->socialLinkedIn),
            SettingKey::SocialX->value => $this->urlOrNull($this->socialX),
            SettingKey::SocialYouTube->value => $this->urlOrNull($this->socialYouTube),
            SettingKey::SocialTikTok->value => $this->urlOrNull($this->socialTikTok),
        ];

        $customLinks = [];

        foreach ($this->socialLinks as $link) {
            $label = trim((string) ($link['label'] ?? ''));
            $url = trim((string) ($link['url'] ?? ''));

            if ($label === '' && $url === '') {
                continue;
            }

            if ($label === '' || $url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                $this->addError('socialLinks', 'Each custom social link needs a name and a valid URL.');

                return;
            }

            $customLinks[] = ['label' => $label, 'url' => $url];
        }

        $values[SettingKey::SocialLinks->value] = $customLinks;

        if ($this->aiApiKey !== '') {
            $values[SettingKey::AiApiKey->value] = Crypt::encryptString($this->aiApiKey);
        }

        if ($this->logoLight) {
            try {
                $newPath = $this->logoLight->store('branding', 'r2');
            } catch (\Throwable) {
                $newPath = false;
            }

            if (! $newPath) {
                $this->addError('logoLight', 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Light logo upload failed.');

                return;
            }

            $oldPath = app(PlatformSettings::class)->logoPath();
            $values[SettingKey::PlatformLogoPath->value] = $newPath;

            if ($oldPath) {
                try {
                    Storage::disk('r2')->delete($oldPath);
                } catch (\Throwable) {
                    // The new logo is already saved; a leftover old file is harmless.
                }
            }
        }

        if ($this->logoDark) {
            try {
                $darkPath = $this->logoDark->store('branding', 'r2');
            } catch (\Throwable) {
                $darkPath = false;
            }

            if (! $darkPath) {
                $this->addError('logoDark', 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Dark logo upload failed.');

                return;
            }

            $oldDark = Setting::get(SettingKey::PlatformLogoDarkPath);
            $values[SettingKey::PlatformLogoDarkPath->value] = $darkPath;

            if (is_string($oldDark) && $oldDark !== '') {
                try {
                    Storage::disk('r2')->delete($oldDark);
                } catch (\Throwable) {
                    // A leftover old dark logo is harmless.
                }
            }
        }

        if ($this->appIcon) {
            $processor = app(AppIconProcessor::class);

            try {
                $iconPaths = $processor->store($this->appIcon);
            } catch (\Throwable $exception) {
                report($exception);
                $this->addError('appIcon', 'The app icon could not be generated. Upload a square PNG, JPG or WebP at least 512×512.');
                $this->dispatch('toast', type: 'error', message: 'App icon upload failed.');

                return;
            }

            $iconSettings = [
                'pwa_icon_512' => SettingKey::PwaIcon512Path,
                'pwa_icon_192' => SettingKey::PwaIcon192Path,
                'favicon_32' => SettingKey::Favicon32Path,
                'apple_touch_icon' => SettingKey::AppleTouchIconPath,
                'maskable_icon' => SettingKey::MaskableIconPath,
            ];

            foreach ($iconSettings as $key => $settingKey) {
                $oldPath = Setting::get($settingKey);

                if (is_string($oldPath) && $oldPath !== '') {
                    $processor->delete($oldPath);
                }

                $values[$settingKey->value] = $iconPaths[$key];
            }
        }

        if ($this->assistantAvatar) {
            try {
                $avatarPath = $this->assistantAvatar->store('assistant', 'r2');
            } catch (\Throwable) {
                $avatarPath = false;
            }

            if (! $avatarPath) {
                $this->addError('assistantAvatar', 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Assistant avatar upload failed.');

                return;
            }

            $oldAvatar = app(PlatformSettings::class)->assistantAvatarPath();
            $values[SettingKey::AssistantAvatarPath->value] = $avatarPath;

            if ($oldAvatar) {
                try {
                    Storage::disk('r2')->delete($oldAvatar);
                } catch (\Throwable) {
                    // A leftover old avatar is harmless.
                }
            }
        }

        foreach ([
            'authArtLight' => SettingKey::AuthArtLightPath,
            'authArtDark' => SettingKey::AuthArtDarkPath,
        ] as $property => $settingKey) {
            if (! $this->{$property}) {
                continue;
            }

            try {
                $path = $this->{$property}->store('auth', 'r2');
            } catch (\Throwable) {
                $path = false;
            }

            if (! $path) {
                $this->addError($property, 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Auth artwork upload failed.');

                return;
            }

            $oldPath = Setting::get($settingKey);
            $values[$settingKey->value] = $path;

            if (is_string($oldPath) && $oldPath !== '') {
                try {
                    Storage::disk('r2')->delete($oldPath);
                } catch (\Throwable) {
                    // A leftover old image is harmless.
                }
            }
        }

        app(UpdateSettings::class)->handle(auth()->user(), $values);

        $this->logoLight = null;
        $this->logoDark = null;
        $this->appIcon = null;
        $this->assistantAvatar = null;
        $this->authArtLight = null;
        $this->authArtDark = null;
        $this->aiApiKey = '';
        $this->dispatch('toast', type: 'success', message: 'Settings saved.');
        $this->loadSettings();
    }

    public function clearAiApiKey(): void
    {
        $this->authorize('update', Setting::class);

        app(UpdateSettings::class)->handle(auth()->user(), [
            SettingKey::AiApiKey->value => null,
        ]);

        $this->aiApiKey = '';
        $this->dispatch('toast', type: 'success', message: 'AI API key reset. The .env key will be used.');
        $this->loadSettings();
    }

    public function addSocialLink(): void
    {
        $this->socialLinks[] = ['label' => '', 'url' => ''];
    }

    public function removeSocialLink(int $index): void
    {
        unset($this->socialLinks[$index]);
        $this->socialLinks = array_values($this->socialLinks);
    }

    public function removeAuthArtLight(): void
    {
        $this->removeAuthArt(SettingKey::AuthArtLightPath, 'authArtLight', 'Light auth artwork reset to the built-in illustration.');
    }

    public function removeAuthArtDark(): void
    {
        $this->removeAuthArt(SettingKey::AuthArtDarkPath, 'authArtDark', 'Dark auth artwork reset to the built-in illustration.');
    }

    public function removeAssistantAvatar(): void
    {
        $this->authorize('update', Setting::class);

        $oldPath = app(PlatformSettings::class)->assistantAvatarPath();

        if ($oldPath) {
            try {
                Storage::disk('r2')->delete($oldPath);
            } catch (\Throwable) {
                $this->addError('assistantAvatar', 'Could not delete the old avatar. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Could not remove the assistant avatar.');

                return;
            }
        }

        app(UpdateSettings::class)->handle(auth()->user(), [
            SettingKey::AssistantAvatarPath->value => null,
        ]);

        $this->assistantAvatar = null;
        $this->dispatch('toast', type: 'success', message: 'Assistant avatar reset to the default.');
        $this->loadSettings();
    }

    public function removeLogo(): void
    {
        $this->authorize('update', Setting::class);

        $oldPath = app(PlatformSettings::class)->logoPath();

        if ($oldPath) {
            try {
                Storage::disk('r2')->delete($oldPath);
            } catch (\Throwable) {
                $this->addError('logoLight', 'Could not delete the old logo. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Could not remove the light logo.');

                return;
            }
        }

        app(UpdateSettings::class)->handle(auth()->user(), [
            SettingKey::PlatformLogoPath->value => null,
        ]);

        $this->logoLight = null;
        $this->dispatch('toast', type: 'success', message: 'Light logo reset to the default.');
        $this->loadSettings();
    }

    public function removeLogoDark(): void
    {
        $this->authorize('update', Setting::class);

        $oldPath = Setting::get(SettingKey::PlatformLogoDarkPath);

        if (is_string($oldPath) && $oldPath !== '') {
            try {
                Storage::disk('r2')->delete($oldPath);
            } catch (\Throwable) {
                $this->addError('logoDark', 'Could not delete the old dark logo. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Could not remove the dark logo.');

                return;
            }
        }

        app(UpdateSettings::class)->handle(auth()->user(), [
            SettingKey::PlatformLogoDarkPath->value => null,
        ]);

        $this->logoDark = null;
        $this->dispatch('toast', type: 'success', message: 'Dark logo reset to the default.');
        $this->loadSettings();
    }

    public function removeAppIcon(): void
    {
        $this->authorize('update', Setting::class);

        $processor = app(AppIconProcessor::class);

        $keys = [
            SettingKey::PwaIcon512Path,
            SettingKey::PwaIcon192Path,
            SettingKey::Favicon32Path,
            SettingKey::AppleTouchIconPath,
            SettingKey::MaskableIconPath,
        ];

        $values = [];

        foreach ($keys as $key) {
            $path = Setting::get($key);

            if (is_string($path) && $path !== '') {
                $processor->delete($path);
            }

            $values[$key->value] = null;
        }

        app(UpdateSettings::class)->handle(auth()->user(), $values);

        $this->appIcon = null;
        $this->dispatch('toast', type: 'success', message: 'App icon reset to the default.');
        $this->loadSettings();
    }

    private function removeAuthArt(SettingKey $key, string $property, string $message): void
    {
        $this->authorize('update', Setting::class);

        $oldPath = Setting::get($key);

        if (is_string($oldPath) && $oldPath !== '') {
            try {
                Storage::disk('r2')->delete($oldPath);
            } catch (\Throwable) {
                $this->addError($property, 'Could not delete the old auth artwork. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Could not remove the auth artwork.');

                return;
            }
        }

        app(UpdateSettings::class)->handle(auth()->user(), [$key->value => null]);

        $this->{$property} = null;
        $this->dispatch('toast', type: 'success', message: $message);
        $this->loadSettings();
    }

    private function urlOrNull(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function loadSettings(): void
    {
        $this->platformName = (string) Setting::get(SettingKey::PlatformName);
        $this->platformTagline = (string) Setting::get(SettingKey::PlatformTagline);
        $this->contactEmail = (string) (Setting::get(SettingKey::ContactEmail) ?? '');
        $this->googleLoginEnabled = app(PlatformSettings::class)->googleLoginEnabled();
        $this->publicThemeToggle = app(PlatformSettings::class)->publicThemeToggle();
        $this->assistantName = app(PlatformSettings::class)->assistantName();
        $this->socialInstagram = (string) (Setting::get(SettingKey::SocialInstagram) ?? '');
        $this->socialLinkedIn = (string) (Setting::get(SettingKey::SocialLinkedIn) ?? '');
        $this->socialX = (string) (Setting::get(SettingKey::SocialX) ?? '');
        $this->socialYouTube = (string) (Setting::get(SettingKey::SocialYouTube) ?? '');
        $this->socialTikTok = (string) (Setting::get(SettingKey::SocialTikTok) ?? '');

        $customLinks = Setting::get(SettingKey::SocialLinks);
        $this->socialLinks = is_array($customLinks)
            ? array_values(array_map(fn (mixed $link): array => [
                'label' => is_array($link) ? (string) ($link['label'] ?? '') : '',
                'url' => is_array($link) ? (string) ($link['url'] ?? '') : '',
            ], $customLinks))
            : [];
        $this->freePreviewsPerBuild = $this->stringValue(Setting::get(SettingKey::FreePreviewsPerBuild) ?? SettingKey::FreePreviewsPerBuild->default());
        $this->dayPassReminderHours = $this->stringValue(Setting::get(SettingKey::DayPassReminderHours) ?? SettingKey::DayPassReminderHours->default());
        $this->weekPassReminderHours = $this->stringValue(Setting::get(SettingKey::WeekPassReminderHours) ?? SettingKey::WeekPassReminderHours->default());
        $this->flexPassMaxHours = $this->stringValue(Setting::get(SettingKey::FlexPassMaxHours) ?? SettingKey::FlexPassMaxHours->default());
        $this->aiDailyBuildQuota = $this->stringValue(Setting::get(SettingKey::AiDailyBuildQuota) ?? SettingKey::AiDailyBuildQuota->default());
        $this->aiDailyAssistQuota = $this->stringValue(Setting::get(SettingKey::AiDailyAssistQuota) ?? SettingKey::AiDailyAssistQuota->default());
        $this->aiProvider = (string) (Setting::get(SettingKey::AiProvider) ?? config('ai.default'));
        $this->aiModel = (string) (Setting::get(SettingKey::AiModel) ?? config('ai.model'));
        $this->aiBaseUrl = (string) (Setting::get(SettingKey::AiBaseUrl) ?? config('ai.providers.openai-compatible.url'));
        $this->hasAiApiKey = filled(Setting::get(SettingKey::AiApiKey));
    }

    private function stringValue(mixed $value): string
    {
        return $value === null ? '' : (string) $value;
    }

    private function intOrNull(string $value): ?int
    {
        return $value === '' ? null : (int) $value;
    }
};
?>

<div class="mx-auto max-w-[920px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Admin</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Platform settings</h1>
        <p class="text-muted">These values drive the whole product. Nothing here is hardcoded in the UI.</p>
    </div>

    @if (empty(config('filesystems.disks.r2.bucket')))
        <x-ui.alert tone="warning" class="mt-6">
            Cloudflare R2 is not configured yet. Set the R2_* variables in .env before uploading a logo or avatar.
        </x-ui.alert>
    @endif

    <form wire:submit="save" class="mt-8 space-y-6">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Brand</h2>
            <p class="mt-1 text-sm text-muted">The name and logos appear in the header, page titles and emails. The app icon drives the favicon and installed PWA.</p>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-fg">Light logo</p>
                    @if ($logoLight)
                        <img src="{{ $logoLight->temporaryUrl() }}" alt="New light logo preview" class="h-12 w-auto rounded-control object-contain">
                    @else
                        <img src="{{ app(PlatformSettings::class)->logoLightUrl() }}" alt="{{ $platformName }}" class="h-12 w-auto rounded-control object-contain">
                    @endif
                    <label for="logo-light" class="block text-sm font-medium text-fg">Upload light logo</label>
                    <input
                        id="logo-light"
                        type="file"
                        wire:model="logoLight"
                        accept="image/jpeg,image/png,image/webp,image/svg+xml"
                        class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                    >
                    <p class="text-xs text-muted">PNG, JPG, WebP or SVG, up to 30 MB. Shown in light mode.</p>
                    @error('logoLight')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if (app(PlatformSettings::class)->logoPath())
                        <button type="button" wire:click="removeLogo" class="text-sm font-medium text-danger-ink hover:underline">
                            Reset to default
                        </button>
                    @endif
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-fg">Dark logo</p>
                    @if ($logoDark)
                        <img src="{{ $logoDark->temporaryUrl() }}" alt="New dark logo preview" class="h-12 w-auto rounded-control object-contain">
                    @else
                        <img src="{{ app(PlatformSettings::class)->logoDarkUrl() }}" alt="{{ $platformName }}" class="h-12 w-auto rounded-control object-contain">
                    @endif
                    <label for="logo-dark" class="block text-sm font-medium text-fg">Upload dark logo</label>
                    <input
                        id="logo-dark"
                        type="file"
                        wire:model="logoDark"
                        accept="image/jpeg,image/png,image/webp,image/svg+xml"
                        class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                    >
                    <p class="text-xs text-muted">PNG, JPG, WebP or SVG, up to 30 MB. Shown in dark mode.</p>
                    @error('logoDark')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if (is_string(Setting::get(SettingKey::PlatformLogoDarkPath)) && Setting::get(SettingKey::PlatformLogoDarkPath) !== '')
                        <button type="button" wire:click="removeLogoDark" class="text-sm font-medium text-danger-ink hover:underline">
                            Reset to default
                        </button>
                    @endif
                </div>

                <div class="space-y-2 sm:col-span-2">
                    <p class="text-sm font-medium text-fg">App icon</p>
                    <div class="flex items-center gap-4">
                        @if ($appIcon)
                            <img src="{{ $appIcon->temporaryUrl() }}" alt="New app icon preview" class="size-16 rounded-control object-cover">
                        @else
                            <img src="{{ app(PlatformSettings::class)->appIconUrl(192) }}" alt="{{ $platformName }} app icon" class="size-16 rounded-control object-cover">
                        @endif
                        <div class="min-w-0 flex-1 space-y-2">
                            <label for="app-icon" class="block text-sm font-medium text-fg">Upload app icon</label>
                            <input
                                id="app-icon"
                                type="file"
                                wire:model="appIcon"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                            >
                        </div>
                    </div>
                    <p class="text-xs text-muted">
                        Square PNG, JPG or WebP, at least 512×512. The favicon, Apple touch icon, 192/512 PWA icons and maskable icon are generated automatically.
                    </p>
                    @error('appIcon')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if (app(PlatformSettings::class)->appIconPath())
                        <button type="button" wire:click="removeAppIcon" class="text-sm font-medium text-danger-ink hover:underline">
                            Reset to default
                        </button>
                    @endif
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <x-ui.field name="platformName" label="Platform name" wire:model="platformName" required />
                <x-ui.field name="platformTagline" label="Tagline" wire:model="platformTagline" required />
                <x-ui.field
                    name="contactEmail"
                    label="Contact email"
                    type="email"
                    wire:model="contactEmail"
                    help="Where the Contact form sends messages."
                />
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Sign-in</h2>
            <p class="mt-1 text-sm text-muted">Control whether learners can use Google sign-in.</p>

            <label class="mt-5 flex items-start gap-3 text-sm">
                <input type="checkbox" wire:model="googleLoginEnabled" class="mt-0.5 size-4 rounded border-edge text-brand-fg focus:ring-brand-600">
                <span>
                    <span class="block font-semibold text-fg">Allow Google sign-in</span>
                    <span class="mt-0.5 block text-muted">
                        Requires GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET. When off, the Google button stays visible and shows a friendly message to use email registration or login.
                    </span>
                </span>
            </label>

            @error('googleLoginEnabled')
                <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Public theme toggle</h2>
            <p class="mt-1 text-sm text-muted">
                Choose the icon shown in the public navbar. Both switch light and dark mode; the Xmas tree sparkles when tapped.
            </p>

            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                <label @class([
                    'flex cursor-pointer items-start gap-3 rounded-control border p-4',
                    'border-brand-fg bg-brand-50' => $publicThemeToggle === 'xmas',
                    'border-edge bg-canvas' => $publicThemeToggle !== 'xmas',
                ])>
                    <input type="radio" wire:model="publicThemeToggle" value="xmas" class="sr-only">
                    <svg class="mt-0.5 size-8 shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                        <path d="M16 3 10 13h3l-5 8h4l-4 6h16l-4-6h4l-5-8h3z" class="fill-success" />
                        <rect x="14" y="27" width="4" height="3" rx="1" class="fill-amber-ink" />
                        <circle cx="16" cy="4" r="1.6" class="fill-amber" />
                        <circle cx="10" cy="16" r="1.4" class="fill-amber" />
                        <circle cx="22" cy="16" r="1.4" class="fill-brand-fg" />
                        <circle cx="8" cy="22" r="1.4" class="fill-brand-fg" />
                        <circle cx="24" cy="22" r="1.4" class="fill-amber" />
                    </svg>
                    <span>
                        <span class="block font-semibold text-fg">Xmas tree</span>
                        <span class="mt-0.5 block text-xs text-muted">Shining lights around the tree. Default for Christmas.</span>
                    </span>
                </label>

                <label @class([
                    'flex cursor-pointer items-start gap-3 rounded-control border p-4',
                    'border-brand-fg bg-brand-50' => $publicThemeToggle === 'lamp',
                    'border-edge bg-canvas' => $publicThemeToggle !== 'lamp',
                ])>
                    <input type="radio" wire:model="publicThemeToggle" value="lamp" class="sr-only">
                    <svg class="mt-0.5 size-8 shrink-0 text-fg" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                        <path d="M16 2v4" class="stroke-edge" />
                        <path d="M8 12h16l-3-6H11z" class="fill-fg stroke-fg" />
                        <circle cx="16" cy="15" r="4" class="fill-amber opacity-50" stroke="none" />
                        <path d="M11 12v12M21 12v12" class="stroke-edge" stroke-linecap="round" />
                        <circle cx="11" cy="25" r="1.5" class="fill-amber" stroke="none" />
                        <circle cx="21" cy="25" r="1.5" class="fill-brand-fg" stroke="none" />
                    </svg>
                    <span>
                        <span class="block font-semibold text-fg">Electric lamp</span>
                        <span class="mt-0.5 block text-xs text-muted">Pull the light cord for light, or the dark cord for dark.</span>
                    </span>
                </label>

                <label @class([
                    'flex cursor-pointer items-start gap-3 rounded-control border p-4',
                    'border-brand-fg bg-brand-50' => $publicThemeToggle === 'celestial',
                    'border-edge bg-canvas' => $publicThemeToggle !== 'celestial',
                ])>
                    <input type="radio" wire:model="publicThemeToggle" value="celestial" class="sr-only">
                    <svg class="mt-0.5 size-8 shrink-0" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                        <circle cx="13" cy="17" r="5" class="fill-amber stroke-amber" />
                        <path d="M13 7v2M13 25v2M3 17h2M21 17h2M6 10l1.5 1.5M18.5 21.5 20 23M6 24l1.5-1.5M18.5 12.5 20 11" class="stroke-amber" stroke-linecap="round" />
                        <path d="M24 9a6 6 0 1 0 0 12 7 7 0 0 1 0-12Z" class="fill-fg stroke-fg" />
                    </svg>
                    <span>
                        <span class="block font-semibold text-fg">Sun &amp; moon</span>
                        <span class="mt-0.5 block text-xs text-muted">A smooth orbit from sunlight to moonlight.</span>
                    </span>
                </label>
            </div>

            @error('publicThemeToggle')
                <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Learning companion</h2>
            <p class="mt-1 text-sm text-muted">
                The floating learning companion appears on every learning page. Rename her and change her picture here.
            </p>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($assistantAvatar)
                    <img src="{{ $assistantAvatar->temporaryUrl() }}" alt="New {{ $assistantName }} avatar preview" class="size-16 rounded-control object-cover">
                @else
                    <img src="{{ app(PlatformSettings::class)->assistantAvatarUrl() }}" alt="{{ $assistantName }}" class="size-16 rounded-control object-cover">
                @endif

                <div class="min-w-0 flex-1 space-y-3">
                    <x-ui.field
                        name="assistantName"
                        label="Companion name"
                        wire:model="assistantName"
                        required
                        help="Default: Beth. Used in the learning page and the public Ask section."
                    />

                    <div class="space-y-2">
                        <label for="assistantAvatar" class="block text-sm font-medium text-fg">Avatar</label>
                        <input
                            id="assistantAvatar"
                            type="file"
                            wire:model="assistantAvatar"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                            class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                        >
                        <p class="text-xs text-muted">PNG, JPG, WebP or GIF, up to 30 MB. Stored on Cloudflare R2.</p>
                        @error('assistantAvatar')
                            <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                        @if (app(PlatformSettings::class)->assistantAvatarPath())
                            <button type="button" wire:click="removeAssistantAvatar" class="text-sm font-medium text-danger-ink hover:underline">
                                Reset to default avatar
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Social links</h2>
            <p class="mt-1 text-sm text-muted">
                These appear in the public footer, the About page and email footers. Leave a field blank to hide it.
            </p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-ui.field name="socialInstagram" label="Instagram" type="url" wire:model="socialInstagram" placeholder="https://instagram.com/…" />
                <x-ui.field name="socialLinkedIn" label="LinkedIn" type="url" wire:model="socialLinkedIn" placeholder="https://linkedin.com/…" />
                <x-ui.field name="socialX" label="X" type="url" wire:model="socialX" placeholder="https://x.com/…" />
                <x-ui.field name="socialYouTube" label="YouTube" type="url" wire:model="socialYouTube" placeholder="https://youtube.com/…" />
                <x-ui.field name="socialTikTok" label="TikTok" type="url" wire:model="socialTikTok" placeholder="https://tiktok.com/…" />
            </div>

            <div class="mt-5 space-y-3 border-t border-line pt-5">
                <p class="text-sm font-medium text-fg">More links</p>

                @foreach ($socialLinks as $index => $link)
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start" wire:key="social-link-{{ $index }}">
                        <x-ui.field
                            :name="'socialLinks.'.$index.'.label'"
                            label="Name"
                            wire:model="socialLinks.{{ $index }}.label"
                            placeholder="Substack"
                            class="flex-1"
                        />
                        <x-ui.field
                            :name="'socialLinks.'.$index.'.url'"
                            label="URL"
                            type="url"
                            wire:model="socialLinks.{{ $index }}.url"
                            placeholder="https://…"
                            class="flex-[1.4]"
                        />
                        <button
                            type="button"
                            wire:click="removeSocialLink({{ $index }})"
                            class="self-end pb-3 text-sm font-medium text-danger-ink hover:underline"
                        >
                            Remove
                        </button>
                    </div>
                @endforeach

                @error('socialLinks')
                    <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror

                <x-ui.button type="button" wire:click="addSocialLink" variant="secondary" class="w-auto">
                    Add another link
                </x-ui.button>
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Auth page artwork</h2>
            <p class="mt-1 text-sm text-muted">
                Shown on the left of login, register, password reset and verification pages. Leave blank to use the
                built-in illustration.
            </p>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-fg">Light artwork</p>
                    @if ($authArtLight)
                        <img src="{{ $authArtLight->temporaryUrl() }}" alt="New light auth artwork preview" class="aspect-[4/3] w-full rounded-control object-cover">
                    @elseif (app(PlatformSettings::class)->authArtLightUrl())
                        <img src="{{ app(PlatformSettings::class)->authArtLightUrl() }}" alt="" class="aspect-[4/3] w-full rounded-control object-cover">
                    @else
                        <div class="grid aspect-[4/3] place-items-center rounded-control bg-chip text-sm text-muted">
                            Built-in illustration
                        </div>
                    @endif

                    <label for="authArtLight" class="block text-sm font-medium text-fg">Upload light artwork</label>
                    <input
                        id="authArtLight"
                        type="file"
                        wire:model="authArtLight"
                        accept="image/jpeg,image/png,image/webp,image/svg+xml"
                        class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                    >
                    <p class="text-xs text-muted">PNG, JPG, WebP or SVG, up to 30 MB.</p>
                    @error('authArtLight')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if (app(PlatformSettings::class)->authArtLightUrl())
                        <button type="button" wire:click="removeAuthArtLight" class="text-sm font-medium text-danger-ink hover:underline">
                            Reset to built-in
                        </button>
                    @endif
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-fg">Dark artwork</p>
                    @if ($authArtDark)
                        <img src="{{ $authArtDark->temporaryUrl() }}" alt="New dark auth artwork preview" class="aspect-[4/3] w-full rounded-control object-cover">
                    @elseif (app(PlatformSettings::class)->authArtDarkUrl())
                        <img src="{{ app(PlatformSettings::class)->authArtDarkUrl() }}" alt="" class="aspect-[4/3] w-full rounded-control object-cover">
                    @else
                        <div class="grid aspect-[4/3] place-items-center rounded-control bg-chip text-sm text-muted">
                            Built-in illustration
                        </div>
                    @endif

                    <label for="authArtDark" class="block text-sm font-medium text-fg">Upload dark artwork</label>
                    <input
                        id="authArtDark"
                        type="file"
                        wire:model="authArtDark"
                        accept="image/jpeg,image/png,image/webp,image/svg+xml"
                        class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                    >
                    <p class="text-xs text-muted">PNG, JPG, WebP or SVG, up to 30 MB.</p>
                    @error('authArtDark')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if (app(PlatformSettings::class)->authArtDarkUrl())
                        <button type="button" wire:click="removeAuthArtDark" class="text-sm font-medium text-danger-ink hover:underline">
                            Reset to built-in
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Passes and free previews</h2>
            <p class="mt-1 text-sm text-muted">
                Cap how many Steps a mentor can mark as free previews, and when pass reminders are sent.
            </p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-ui.field
                    name="freePreviewsPerBuild"
                    label="Free-preview Steps per Build"
                    type="number"
                    wire:model="freePreviewsPerBuild"
                    help="Default 2. The first flagged Steps up to this cap stay open."
                />
                <div></div>
                <x-ui.field
                    name="dayPassReminderHours"
                    label="Day Pass reminder (hours before end)"
                    type="number"
                    wire:model="dayPassReminderHours"
                    help="Default 2."
                />
                <x-ui.field
                    name="weekPassReminderHours"
                    label="Week Pass reminder (hours before end)"
                    type="number"
                    wire:model="weekPassReminderHours"
                    help="Default 24."
                />
                <x-ui.field
                    name="flexPassMaxHours"
                    label="Flex Pass maximum hours"
                    type="number"
                    step="24"
                    wire:model="flexPassMaxHours"
                    help="Default 192. Must be a multiple of 24. The Flex Pass price follows the Day Pass rate."
                />
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">AI provider</h2>
            <p class="mt-1 text-sm text-muted">
                These values override the AI settings in <code class="text-fg">.env</code>. Leave a field blank to fall
                back to <code class="text-fg">AI_PROVIDER</code>, <code class="text-fg">AI_MODEL</code> and
                <code class="text-fg">OPENAI_COMPATIBLE_*</code>. The key and URL apply to the
                <code class="text-fg">openai-compatible</code> provider.
            </p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium text-fg">Provider</span>
                    <select wire:model="aiProvider" class="field mt-1.5">
                        <option value="">Use .env default ({{ config('ai.default') }})</option>

                        @if ($aiProvider !== '' && ! array_key_exists($aiProvider, config('ai.providers', [])))
                            <option value="{{ $aiProvider }}">{{ $aiProvider }}</option>
                        @endif

                        @foreach (array_keys(config('ai.providers', [])) as $provider)
                            <option value="{{ $provider }}">{{ $provider }}</option>
                        @endforeach
                    </select>
                    @error('aiProvider')
                        <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                </label>

                <x-ui.field
                    name="aiModel"
                    label="Model"
                    wire:model="aiModel"
                    placeholder="{{ config('ai.model') ?: 'e.g. gpt-5' }}"
                    help="The model name sent to the provider. Leave blank for AI_MODEL."
                />

                <x-ui.field
                    name="aiBaseUrl"
                    label="OpenAI-compatible URL"
                    type="url"
                    wire:model="aiBaseUrl"
                    placeholder="{{ config('ai.providers.openai-compatible.url') ?: 'https://…/v1' }}"
                    help="Used by the openai-compatible provider. Leave blank for OPENAI_COMPATIBLE_URL."
                />

                <div class="space-y-2">
                    <x-ui.field
                        name="aiApiKey"
                        label="API key"
                        type="password"
                        wire:model="aiApiKey"
                        autocomplete="new-password"
                        :placeholder="$hasAiApiKey ? 'Stored key — leave blank to keep' : 'Using .env key — enter to override'"
                        :help="$hasAiApiKey ? 'A key is stored in the database. Leave blank to keep it.' : 'Using OPENAI_COMPATIBLE_API_KEY from .env.'"
                    />

                    @if ($hasAiApiKey)
                        <button type="button" wire:click="clearAiApiKey" class="text-sm font-medium text-danger-ink hover:underline">
                            Remove stored key
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">AI quotas</h2>
            <p class="mt-1 text-sm text-muted">Daily limits per user. Leave blank while the value is open.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-ui.field
                    name="aiDailyBuildQuota"
                    label="Learner Build generations per day"
                    type="number"
                    wire:model="aiDailyBuildQuota"
                    help="Default 3. Failed generations do not count."
                />
                <x-ui.field
                    name="aiDailyAssistQuota"
                    label="Publisher AI assists per day"
                    type="number"
                    wire:model="aiDailyAssistQuota"
                    help="Default 10. Covers drafts, Step blocks and rewrites."
                />
            </div>
        </section>

        <div class="flex items-center gap-4">
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save,logoLight,logoDark,appIcon,authArtLight,authArtDark">
                <span wire:loading.remove wire:target="save,logoLight,logoDark,appIcon,authArtLight,authArtDark">Save settings</span>
                <span wire:loading wire:target="save,logoLight,logoDark,appIcon,authArtLight,authArtDark">Saving…</span>
            </x-ui.button>
            <p class="text-xs text-muted">Changes are logged in the audit log.</p>
        </div>
    </form>
</div>
