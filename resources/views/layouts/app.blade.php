@php
    $platform = app(\App\Support\PlatformSettings::class);
    $canonical = $canonicalUrl ?? \App\Support\Seo\PageMeta::canonical();
    $robots = $robots ?? 'noindex, nofollow';
    $ogImage = $ogImage ?? $platform->ogImageUrl();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.theme-head')

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" href="{{ $platform->appIconUrl(32) }}" type="image/png" sizes="32x32">
        <link rel="apple-touch-icon" href="{{ $platform->appIconUrl(180) }}">
        <link rel="preload" as="font" type="font/woff2" crossorigin
            href="{{ Vite::asset('resources/fonts/bricolage-grotesque/bricolage-grotesque-latin-opsz-normal.woff2') }}">

        <title>{{ $pageTitle ?? $title ?? $platform->name() }}</title>
        <meta name="description" content="{{ $pageDescription ?? $description ?? $platform->tagline() }}">
        <link rel="canonical" href="{{ $canonical }}">
        <meta name="robots" content="{{ $robots }}">

        <meta property="og:site_name" content="{{ $platform->name() }}">
        <meta property="og:type" content="{{ $ogType ?? 'website' }}">
        <meta property="og:title" content="{{ $ogTitle ?? $pageTitle ?? $title ?? $platform->name() }}">
        <meta property="og:description" content="{{ $ogDescription ?? $pageDescription ?? $description ?? $platform->tagline() }}">
        <meta property="og:url" content="{{ $ogUrl ?? $canonical }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $ogTitle ?? $pageTitle ?? $title ?? $platform->name() }}">
        <meta name="twitter:description" content="{{ $ogDescription ?? $pageDescription ?? $description ?? $platform->tagline() }}">
        <meta name="twitter:image" content="{{ $ogImage }}">

        @if ($schemaJson ?? null)
            <script type="application/ld+json">{!! $schemaJson !!}</script>
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
        @stack('head')
    </head>
    <body class="min-h-dvh bg-surface font-sans text-fg antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
            Skip to content
        </a>

        <header class="sticky top-0 z-40 border-b border-line bg-canvas/95 pt-safe backdrop-blur">
            <div class="mx-auto flex h-14 max-w-[1200px] items-center justify-between gap-4 px-4 md:h-16 md:px-6">
                <x-brand.logo />

                <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                    @auth
                        @php($navUser = auth()->user())
                        <a href="{{ route('explore') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Explore
                        </a>
                        <a href="{{ route('community.index') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Community
                        </a>
                        <a href="{{ route('me') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            My learning
                        </a>
                        <a href="{{ route('pricing') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Pricing
                        </a>
                        <x-ui.pass-status :pass="$navUser->activePass()" class="ml-1 whitespace-nowrap" />

                        <details class="relative ml-1">
                            <summary class="inline-flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-control px-2 py-1.5 text-sm font-medium text-fg transition hover:bg-chip" aria-label="Open account menu">
                                <x-ui.avatar :user="$navUser" size="sm" />
                                <span class="hidden max-w-[110px] truncate xl:inline">{{ $navUser->name }}</span>
                                <svg class="size-4 text-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </summary>

                            <div class="absolute right-0 z-50 mt-2 w-64 rounded-card border border-line bg-raised p-2 shadow-lift">
                                <div class="border-b border-line px-3 py-2">
                                    <p class="truncate text-sm font-semibold">{{ $navUser->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ $navUser->email }}</p>
                                </div>

                                @if ($navUser->role === \App\Enums\Role::Learner || $navUser->isSuperadmin())
                                    <a href="{{ route('generate') }}" wire:navigate class="mt-1 block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Generate with AI</a>
                                @endif
                                <a href="{{ route('portfolio.show', $navUser->username) }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Portfolio</a>
                                @if ($navUser->role->canPublish())
                                    <a href="{{ route('studio.dashboard') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Studio</a>
                                @endif
                                @can('access-admin')
                                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Admin</a>
                                @endcan
                                <a href="{{ route('settings') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Settings</a>
                                <a href="{{ route('security.show') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Security</a>
                                <a href="{{ route('bugs.create') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Report a bug</a>

                                <div class="mt-1 border-t border-line px-1 pb-1 pt-2">
                                    <p class="px-2 pb-1 text-xs font-semibold uppercase tracking-wide text-subtle">Appearance</p>
                                    <livewire:theme-switcher variant="menu" />
                                </div>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="mt-1 block w-full rounded-control px-3 py-2 text-left text-sm text-danger-ink hover:bg-danger-soft">Log out</button>
                                </form>
                            </div>
                        </details>
                    @else
                        <a href="{{ route('explore') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Explore
                        </a>
                        <a href="{{ route('community.index') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Community
                        </a>
                        <a href="{{ route('pricing') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Pricing
                        </a>
                        <a href="{{ route('about') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            About
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate wire:current="font-semibold text-brand-fg" class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Contact
                        </a>
                        <a href="{{ route('login') }}" wire:navigate class="whitespace-nowrap rounded-control px-2.5 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                            Log in
                        </a>
                        <x-ui.button href="{{ route('register') }}" wire:navigate class="ml-1 w-auto px-4">
                            Get started
                        </x-ui.button>
                    @endauth
                </nav>

                <div class="flex items-center gap-2 lg:hidden">
                    @auth
                        <details class="relative">
                            <summary class="icon-btn list-none" aria-label="Open account menu">
                                <x-ui.avatar :user="auth()->user()" size="md" />
                            </summary>
                            <div class="absolute right-0 z-50 mt-2 w-64 rounded-card border border-line bg-raised p-2 shadow-lift">
                                <p class="px-3 py-2 text-sm font-semibold">{{ auth()->user()->name }}</p>
                                <a href="{{ route('explore') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Explore</a>
                                <a href="{{ route('generate') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Generate with AI</a>
                                <a href="{{ route('community.index') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Community</a>
                                <a href="{{ route('me') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">My learning</a>
                                <a href="{{ route('account.billing') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Billing</a>
                                <a href="{{ route('portfolio.show', auth()->user()->username) }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Portfolio</a>
                                @if (auth()->user()->role->canPublish())
                                    <a href="{{ route('studio.dashboard') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Studio</a>
                                @endif
                                <a href="{{ route('settings') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Settings</a>
                                <a href="{{ route('security.show') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Security</a>
                                <a href="{{ route('bugs.create') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Report a bug</a>

                                <div class="mt-1 border-t border-line px-1 pb-1 pt-2">
                                    <p class="px-2 pb-1 text-xs font-semibold uppercase tracking-wide text-subtle">Appearance</p>
                                    <livewire:theme-switcher variant="menu" />
                                </div>

                                @can('access-admin')
                                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="block rounded-control px-3 py-2 text-sm text-muted hover:bg-chip hover:text-fg">Admin</a>
                                @endcan
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="mt-1 block w-full rounded-control px-3 py-2 text-left text-sm text-danger-ink hover:bg-danger-soft">Log out</button>
                                </form>
                            </div>
                        </details>
                    @else
                        <a href="{{ route('login') }}" wire:navigate class="rounded-control px-3 py-2 text-sm font-medium text-muted">Log in</a>
                        <a href="{{ route('register') }}" wire:navigate class="btn h-10 w-auto px-4 text-sm">Get started</a>
                    @endauth
                </div>
            </div>
        </header>

        <main id="main" class="@auth pb-24 md:pb-0 @endauth">
            {{ $slot }}
        </main>

        @auth
            @if (auth()->user()->hasVerifiedEmail())
                @unless (request()->routeIs('learn.show'))
                    <x-beth-companion />
                @endunless
            @endif
        @endauth

        <footer class="border-t border-line bg-canvas">
            <div class="mx-auto flex max-w-[1200px] flex-col gap-3 px-4 py-8 text-sm text-muted md:flex-row md:items-center md:justify-between md:px-6">
                <p>&copy; {{ date('Y') }} {{ $platform->name() }}. Learner-documented proof of work.</p>
                <nav class="flex items-center gap-4" aria-label="Footer">
                    <a href="{{ route('explore') }}" wire:navigate class="hover:text-fg">Explore</a>
                    <a href="{{ route('community.index') }}" wire:navigate class="hover:text-fg">Community</a>
                    <a href="{{ route('about') }}" wire:navigate class="hover:text-fg">About</a>
                    <a href="{{ route('contact') }}" wire:navigate class="hover:text-fg">Contact</a>
                    @auth
                        <a href="{{ route('settings') }}" wire:navigate class="hover:text-fg">Settings</a>
                    @endauth
                </nav>
            </div>
        </footer>

        @auth
            <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-canvas/95 pb-safe backdrop-blur md:hidden" aria-label="Main">
                <ul class="mx-auto flex h-16 max-w-xl items-stretch justify-around">
                    <li class="flex-1">
                        <a href="{{ route('me') }}" wire:navigate wire:current="text-brand-fg" class="flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                            <span class="grid h-7 w-12 place-items-center rounded-pill">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            Home
                        </a>
                    </li>

                    <li class="flex-1">
                        <a href="{{ route('explore') }}" wire:navigate wire:current="text-brand-fg" class="flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                            <span class="grid h-7 w-12 place-items-center rounded-pill">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-linecap="round"/><path d="m20 20-3.5-3.5" stroke-linecap="round"/></svg>
                            </span>
                            Explore
                        </a>
                    </li>

                    <li class="flex-1">
                        <a href="{{ route('community.index') }}" wire:navigate wire:current="text-brand-fg" class="flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                            <span class="grid h-7 w-12 place-items-center rounded-pill">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M21 20v-1a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            Community
                        </a>
                    </li>

                    @if (auth()->user()->role->canPublish())
                        <li class="flex-1">
                            <a href="{{ route('studio.dashboard') }}" wire:navigate wire:current="text-brand-fg" class="flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                                <span class="grid h-7 w-12 place-items-center rounded-pill">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 5h16M4 12h10M4 19h7" stroke-linecap="round"/></svg>
                                </span>
                                Studio
                            </a>
                        </li>
                    @endif

                    <li class="flex-1">
                        <a href="{{ route('settings') }}" wire:navigate wire:current="text-brand-fg" class="flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                            <span class="grid h-7 w-12 place-items-center rounded-pill">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            Settings
                        </a>
                    </li>

                    @can('access-admin')
                        <li class="flex-1">
                            <a href="{{ route('admin.dashboard') }}" wire:navigate wire:current="text-brand-fg" class="flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                                <span class="grid h-7 w-12 place-items-center rounded-pill">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 2 3 7v6c0 5 4 8 9 9 5-1 9-4 9-9V7z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                                Admin
                            </a>
                        </li>
                    @endcan
                </ul>
            </nav>
        @endauth

        <x-ui.toast-container />

        @auth
            @if (config('webpush.vapid.public_key'))
                <div
                    data-push-nudge
                    data-public-key="{{ config('webpush.vapid.public_key') }}"
                    data-subscribe-url="{{ route('push.subscribe') }}"
                    data-unsubscribe-url="{{ route('push.unsubscribe') }}"
                    class="fixed bottom-24 right-4 z-40 hidden w-[calc(100%-2rem)] max-w-sm md:bottom-6 md:right-6"
                >
                    <div class="card border border-line p-4 shadow-lift">
                        <p class="font-bold">Turn on notifications?</p>
                        <p class="mt-1 text-sm text-muted">
                            Get a small push when someone replies, answers your question, follows you, or your pass is ending.
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" data-push-nudge-enable class="btn w-auto px-4">Enable</button>
                            <button type="button" data-push-nudge-dismiss class="text-sm font-medium text-muted hover:text-fg">Not now</button>
                        </div>
                    </div>
                </div>
            @endif
        @endauth

        @if (session('status'))
            <script>
                window.addEventListener('load', function () {
                    if (typeof window.toast === 'function') {
                        window.toast(@js(session('status')), { type: 'success' });
                    }
                });
            </script>
        @endif

        @livewireScripts
    </body>
</html>
