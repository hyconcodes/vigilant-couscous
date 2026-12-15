@props(['href' => null, 'label' => 'Continue with Google', 'public' => false])

@php
    $enabled = app(\App\Support\PlatformSettings::class)->googleLoginEnabled();
    $href ??= route('auth.google.redirect');
@endphp

@if ($enabled)
    <a
        href="{{ $href }}"
        {{ $attributes->class('google-button w-full') }}
        x-data="{ loading: false }"
        x-on:click="loading = true"
        x-bind:aria-busy="loading"
    >
        <img src="/brand/google-g.svg" alt="" width="18" height="18" aria-hidden="true">
        <span x-show="! loading">{{ $label }}</span>
        <span x-show="loading" x-cloak>Connecting…</span>
    </a>
@elseif ($public)
    <button
        type="button"
        {{ $attributes->class('google-button w-full') }}
        data-google-unavailable
    >
        <img src="/brand/google-g.svg" alt="" width="18" height="18" aria-hidden="true">
        <span>{{ $label }}</span>
    </button>
    <p data-google-note hidden class="mt-2 text-center text-xs text-muted" role="status">
        Google sign-in is coming soon. Use the standard sign-up or log in.
    </p>
@else
    <button
        type="button"
        {{ $attributes->class('google-button w-full') }}
        x-on:click="$dispatch('toast', { type: 'info', message: 'Google sign-in is coming soon. Please use the normal registration or login.' })"
    >
        <img src="/brand/google-g.svg" alt="" width="18" height="18" aria-hidden="true">
        <span>{{ $label }}</span>
    </button>
@endif
