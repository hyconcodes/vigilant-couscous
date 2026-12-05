<?php

use App\Actions\Profile\UpdateThemePreference;
use App\Enums\ThemePreference;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $mode = 'system';

    public bool $persist = false;

    public string $variant = 'settings';

    public function mount(): void
    {
        $this->mode = auth()->user()?->profile?->theme?->value ?? ThemePreference::System->value;
        $this->persist = auth()->check();
    }

    public function save(string $mode): void
    {
        $validated = validator(
            ['mode' => $mode],
            ['mode' => ['required', Rule::in(ThemePreference::values())]],
        )->validate();

        $this->mode = $validated['mode'];

        app(UpdateThemePreference::class)->handle(auth()->user(), $validated['mode']);
    }
};
?>

<div
    x-data="{
        mode: @js($mode),
        persist: @js($persist),
        choose(value) {
            this.mode = value;
            if (window.Alpine && typeof $store.theme !== 'undefined') { $store.theme.set(value); }
            if (this.persist) { $wire.save(value); }
        }
    }"
    x-init="if (window.Alpine && typeof $store.theme !== 'undefined') { mode = $store.theme.mode; }"
    role="radiogroup"
    aria-label="Appearance"
    @class(['flex w-full gap-1 rounded-control bg-chip p-1'])
>
    @foreach (ThemePreference::cases() as $theme)
        <button
            type="button"
            role="radio"
            aria-checked="{{ $mode === $theme->value ? 'true' : 'false' }}"
            x-bind:aria-checked="mode === '{{ $theme->value }}'"
            x-on:click="choose('{{ $theme->value }}')"
            x-bind:class="mode === '{{ $theme->value }}' ? 'bg-raised text-fg shadow-soft' : 'text-muted hover:text-fg'"
            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-control px-2 text-xs font-semibold transition"
        >
            <x-theme-icon :name="$theme === ThemePreference::Light ? 'sun' : ($theme === ThemePreference::Dark ? 'moon' : 'device')" />
            {{ $theme->label() }}
        </button>
    @endforeach
</div>
