@php($platform = app(\App\Support\PlatformSettings::class))

<a
    href="{{ route('home') }}"
    wire:navigate
    {{ $attributes->class('inline-flex min-w-0 items-center gap-2') }}
>
    @if ($platform->logoLightUrl())
        <img
            src="{{ $platform->logoLightUrl() }}"
            alt=""
            width="32"
            height="32"
            class="brand-mark-light h-8 w-auto shrink-0 object-contain"
        >
        <img
            src="{{ $platform->logoDarkUrl() }}"
            alt=""
            width="32"
            height="32"
            class="brand-mark-dark h-8 w-auto shrink-0 object-contain"
        >
    @else
        <span class="grid size-8 shrink-0 place-items-center rounded-control bg-brand-600 text-sm font-bold text-white" aria-hidden="true">
            {{ mb_substr($platform->name(), 0, 1) }}
        </span>
    @endif

    <span class="truncate text-lg font-bold tracking-[-0.01em] text-fg">{{ $platform->name() }}</span>
</a>
