<?php

use App\Actions\Settings\UpdateSettings;
use App\Enums\Currency;
use App\Enums\SettingKey;
use App\Models\Setting;
use App\Support\MoneyFormatter;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $platformName = '';

    public string $platformTagline = '';

    public string $contactEmail = '';

    public string $assistantName = 'Beth';

    public $assistantAvatar = null;

    public string $commissionBps = '';

    public string $holdDays = '';

    public string $minWithdrawalNgn = '';

    public string $minWithdrawalUsd = '';

    public string $aiDailyBuildQuota = '';

    public string $aiDailyAssistQuota = '';

    public $logo = null;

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
            'assistantName' => ['required', 'string', 'max:40'],
            'assistantAvatar' => ['nullable', 'image', 'max:4096'],
            'commissionBps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'holdDays' => ['nullable', 'integer', 'min:0', 'max:90'],
            'minWithdrawalNgn' => ['nullable', 'string', 'max:20'],
            'minWithdrawalUsd' => ['nullable', 'string', 'max:20'],
            'aiDailyBuildQuota' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'aiDailyAssistQuota' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $failed = false;
        $ngn = $this->parseMoney('minWithdrawalNgn', Currency::Ngn, $failed);
        $usd = $this->parseMoney('minWithdrawalUsd', Currency::Usd, $failed);

        if ($failed) {
            return;
        }

        $values = [
            SettingKey::PlatformName->value => $this->platformName,
            SettingKey::PlatformTagline->value => $this->platformTagline,
            SettingKey::ContactEmail->value => $this->contactEmail !== '' ? $this->contactEmail : null,
            SettingKey::AssistantName->value => $this->assistantName,
            SettingKey::CommissionBps->value => $this->intOrNull($this->commissionBps),
            SettingKey::HoldDays->value => $this->intOrNull($this->holdDays),
            SettingKey::MinWithdrawalNgn->value => $ngn,
            SettingKey::MinWithdrawalUsd->value => $usd,
            SettingKey::AiDailyBuildQuota->value => $this->intOrNull($this->aiDailyBuildQuota),
            SettingKey::AiDailyAssistQuota->value => $this->intOrNull($this->aiDailyAssistQuota),
        ];

        if ($this->logo) {
            try {
                $newPath = $this->logo->store('branding', 'r2');
            } catch (\Throwable) {
                $newPath = false;
            }

            if (! $newPath) {
                $this->addError('logo', 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Logo upload failed.');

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

        app(UpdateSettings::class)->handle(auth()->user(), $values);

        $this->logo = null;
        $this->assistantAvatar = null;
        $this->dispatch('toast', type: 'success', message: 'Settings saved.');
        $this->loadSettings();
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
                $this->addError('logo', 'Could not delete the old logo. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Could not remove the logo.');

                return;
            }
        }

        app(UpdateSettings::class)->handle(auth()->user(), [
            SettingKey::PlatformLogoPath->value => null,
        ]);

        $this->logo = null;
        $this->dispatch('toast', type: 'success', message: 'Logo removed.');
        $this->loadSettings();
    }

    private function loadSettings(): void
    {
        $this->platformName = (string) Setting::get(SettingKey::PlatformName);
        $this->platformTagline = (string) Setting::get(SettingKey::PlatformTagline);
        $this->contactEmail = (string) (Setting::get(SettingKey::ContactEmail) ?? '');
        $this->assistantName = app(PlatformSettings::class)->assistantName();
        $this->commissionBps = $this->stringValue(Setting::get(SettingKey::CommissionBps) ?? SettingKey::CommissionBps->default());
        $this->holdDays = $this->stringValue(Setting::get(SettingKey::HoldDays) ?? SettingKey::HoldDays->default());
        $this->minWithdrawalNgn = $this->formatMinor(Setting::get(SettingKey::MinWithdrawalNgn));
        $this->minWithdrawalUsd = $this->formatMinor(Setting::get(SettingKey::MinWithdrawalUsd));
        $this->aiDailyBuildQuota = $this->stringValue(Setting::get(SettingKey::AiDailyBuildQuota) ?? SettingKey::AiDailyBuildQuota->default());
        $this->aiDailyAssistQuota = $this->stringValue(Setting::get(SettingKey::AiDailyAssistQuota) ?? SettingKey::AiDailyAssistQuota->default());
    }

    private function stringValue(mixed $value): string
    {
        return $value === null ? '' : (string) $value;
    }

    private function intOrNull(string $value): ?int
    {
        return $value === '' ? null : (int) $value;
    }

    private function formatMinor(mixed $value): string
    {
        if (! is_int($value)) {
            return '';
        }

        $major = intdiv($value, 100);
        $minor = $value % 100;

        return $minor === 0
            ? (string) $major
            : $major.'.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
    }

    private function parseMoney(string $field, Currency $currency, bool &$failed): ?int
    {
        $value = trim((string) $this->{$field});

        if ($value === '') {
            return null;
        }

        try {
            return MoneyFormatter::toMinor($value, $currency);
        } catch (\InvalidArgumentException $exception) {
            $this->addError($field, $exception->getMessage());
            $failed = true;

            return null;
        }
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
            <p class="mt-1 text-sm text-muted">The name and logo appear in the header, footer, page titles and emails.</p>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($logo)
                    <img src="{{ $logo->temporaryUrl() }}" alt="New logo preview" class="h-12 w-auto rounded-control object-contain">
                @elseif (app(PlatformSettings::class)->logoUrl())
                    <img src="{{ app(PlatformSettings::class)->logoUrl() }}" alt="{{ $platformName }}" class="h-12 w-auto rounded-control object-contain">
                @else
                    <span class="grid size-12 place-items-center rounded-control bg-brand-600 text-lg font-bold text-white" aria-hidden="true">
                        {{ mb_substr($platformName, 0, 1) }}
                    </span>
                @endif

                <div class="space-y-2">
                    <label for="logo" class="block text-sm font-medium text-fg">Logo</label>
                    <input
                        id="logo"
                        type="file"
                        wire:model="logo"
                        accept="image/jpeg,image/png,image/webp,image/svg+xml"
                        class="block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                    >
                    <p class="text-xs text-muted">PNG, JPG, WebP or SVG, up to 2 MB. Stored on Cloudflare R2.</p>
                    @error('logo')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                    @if (app(PlatformSettings::class)->logoPath())
                        <button type="button" wire:click="removeLogo" class="text-sm font-medium text-danger-ink hover:underline">
                            Remove logo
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
                        <p class="text-xs text-muted">PNG, JPG, WebP or GIF, up to 4 MB. Stored on Cloudflare R2.</p>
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
            <h2 class="text-lg font-bold">Legacy money settings</h2>
            <p class="mt-1 text-sm text-muted">
                These values only affect historic per-item orders, wallets and withdrawals. New revenue comes from
                subscription plans.
            </p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-ui.field
                    name="commissionBps"
                    label="Commission (basis points)"
                    type="number"
                    wire:model="commissionBps"
                    help="100 bps = 1%. 1500 bps = 15%."
                />
                <x-ui.field
                    name="holdDays"
                    label="Hold period (days)"
                    type="number"
                    wire:model="holdDays"
                    help="Days before sale earnings become withdrawable."
                />

                <div>
                    <label for="minWithdrawalNgn" class="block text-sm font-medium text-fg">Minimum withdrawal (₦)</label>
                    <input
                        id="minWithdrawalNgn"
                        type="text"
                        inputmode="decimal"
                        wire:model="minWithdrawalNgn"
                        class="field mt-1.5 @error('minWithdrawalNgn') field-error @enderror"
                        placeholder="e.g. 5000"
                    >
                    <p class="mt-1.5 text-xs text-muted">Major units, e.g. 5000 = ₦5,000.</p>
                    @error('minWithdrawalNgn')
                        <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="minWithdrawalUsd" class="block text-sm font-medium text-fg">Minimum withdrawal ($)</label>
                    <input
                        id="minWithdrawalUsd"
                        type="text"
                        inputmode="decimal"
                        wire:model="minWithdrawalUsd"
                        class="field mt-1.5 @error('minWithdrawalUsd') field-error @enderror"
                        placeholder="e.g. 10.00"
                    >
                    <p class="mt-1.5 text-xs text-muted">Major units, e.g. 10.00 = $10.00.</p>
                    @error('minWithdrawalUsd')
                        <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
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
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save,logo">
                <span wire:loading.remove wire:target="save,logo">Save settings</span>
                <span wire:loading wire:target="save,logo">Saving…</span>
            </x-ui.button>
            <p class="text-xs text-muted">Changes are logged in the audit log.</p>
        </div>
    </form>
</div>
