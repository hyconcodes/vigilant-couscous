@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'schemas' => [],
])

@php
    $platform = app(\App\Support\PlatformSettings::class);
    $brand = $platform->name();
    $pageTitle = $title ?? ($pageTitle ?? $brand);
    $pageDescription = $description ?? ($pageDescription ?? $platform->tagline());
    $canonicalUrl = $canonical ?? ($canonicalUrl ?? \App\Support\Seo\PageMeta::canonical());
    $ogImage = $image ?? ($ogImage ?? $platform->ogImageUrl());
    $robots = $robots ?? 'index, follow';
    $schemaStack = is_array($schemas) ? $schemas : [];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.theme-head')

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" href="{{ $platform->appIconUrl(32) }}" type="image/png" sizes="32x32">
        <link rel="apple-touch-icon" href="{{ $platform->appIconUrl(180) }}">
        <link rel="preload" as="font" type="font/woff2" crossorigin
            href="{{ Vite::asset('resources/fonts/bricolage-grotesque/bricolage-grotesque-latin-opsz-normal.woff2') }}">

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}">
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta name="robots" content="{{ $robots }}">

        <meta property="og:site_name" content="{{ $brand }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        <meta name="twitter:description" content="{{ $pageDescription }}">
        <meta name="twitter:image" content="{{ $ogImage }}">

        @foreach ($schemaStack as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endforeach

        @if (empty($schemaStack) && ($schemaJson ?? null))
            <script type="application/ld+json">{!! $schemaJson !!}</script>
        @endif

        @vite(['resources/css/app.css', 'resources/js/public.js'])
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @stack('head')
    </head>
    <body class="min-h-dvh bg-surface font-sans text-fg antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
            Skip to content
        </a>

        <x-public.header :brand="$brand" />

        <main id="main">
            {{ $slot }}
        </main>

        <x-public.footer :brand="$brand" />

        @auth
            @if (auth()->user()->hasVerifiedEmail())
                <x-beth-companion />
            @endif
        @endauth

        @stack('scripts')
    </body>
</html>
