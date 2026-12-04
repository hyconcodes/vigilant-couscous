@props(['user', 'size' => 'size-9'])

@php
    $profile = $user->profile;
    $avatarUrl = $profile?->avatarUrl();
@endphp

@if ($avatarUrl)
    <img
        src="{{ $avatarUrl }}"
        alt="{{ $user->name }}"
        class="{{ $size }} shrink-0 rounded-full object-cover"
        loading="lazy"
        decoding="async"
    >
@else
    <span
        class="{{ $size }} grid shrink-0 place-items-center rounded-full ph-{{ $user->id % 5 }} text-xs font-bold text-white"
        aria-hidden="true"
    >
        {{ $user->initials() }}
    </span>
@endif
