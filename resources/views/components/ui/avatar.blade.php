@props(['user', 'size' => 'size-9'])

@php
    $profile = $user->profile;
    $avatarUrl = $profile?->avatarUrl();
    $country = $user->country;
    $countryName = $country ? (config('countries')[$country] ?? null) : null;
@endphp

<span class="relative inline-flex shrink-0 {{ $size }}">
    @if ($avatarUrl)
        <img
            src="{{ $avatarUrl }}"
            alt="{{ $user->displayName() }}"
            class="h-full w-full rounded-full object-cover"
            loading="lazy"
            decoding="async"
        >
    @else
        <span
            class="grid h-full w-full place-items-center rounded-full ph-{{ $user->id % 5 }} text-xs font-bold text-white"
            aria-hidden="true"
        >
            {{ $user->initials() }}
        </span>
    @endif

    @if ($country && $countryName)
        <img
            src="/flags/4x3/{{ strtolower($country) }}.svg"
            alt="{{ $countryName }} flag"
            class="absolute -bottom-1 -right-1 h-3.5 w-5 rounded-[3px] object-cover ring-2 ring-canvas"
            loading="lazy"
            decoding="async"
        >
    @endif
</span>
