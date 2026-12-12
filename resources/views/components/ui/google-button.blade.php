@props(['href' => null, 'label' => 'Continue with Google'])

@php
    $href ??= route('auth.google.redirect');
@endphp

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
