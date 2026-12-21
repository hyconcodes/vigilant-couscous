@php
    $platform = app(\App\Support\PlatformSettings::class);
    $brand = $platform->name();
    $lightArt = $platform->authArtLightUrl();
    $darkArt = $platform->authArtDarkUrl();

    $authTitle = match (true) {
        request()->routeIs('login') => 'Log in',
        request()->routeIs('register') => 'Create your account',
        request()->routeIs('password.request') => 'Reset your password',
        request()->routeIs('password.reset') => 'Choose a new password',
        request()->routeIs('verification.notice') => 'Verify your email',
        request()->routeIs('two-factor.login') => 'Two-factor check',
        default => $brand,
    };

    $switch = match (true) {
        request()->routeIs('register') => ['label' => 'Already have an account?', 'action' => 'Sign in', 'route' => route('login')],
        request()->routeIs('login') => ['label' => 'New here?', 'action' => 'Create an account', 'route' => route('register')],
        default => ['label' => 'Need to sign in?', 'action' => 'Back to log in', 'route' => route('login')],
    };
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

        <title>{{ $authTitle }}: {{ $brand }}</title>
        <meta name="robots" content="noindex, nofollow">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        <meta name="csrf-token" content="{{ csrf_token() }}">
    </head>
    <body class="min-h-dvh bg-surface font-sans text-fg antialiased">
        <div class="flex min-h-dvh">
            <aside class="relative hidden w-1/2 flex-col justify-between overflow-hidden border-r border-line bg-surface p-10 lg:flex xl:p-14">
                <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                    <div class="absolute -right-24 -top-24 size-96 rounded-full bg-brand-50/70 blur-3xl"></div>
                    <div class="absolute -bottom-32 -left-20 size-96 rounded-full bg-amber-soft/60 blur-3xl"></div>
                </div>

                <div class="relative">
                    <x-brand.logo />

                    <div class="mt-14 max-w-md">
                        <span class="chip">Learn by building</span>
                        <p class="mt-4 text-[clamp(38px,4.4vw,58px)] font-extrabold leading-[1.02] tracking-[-0.03em]">
                            Start from zero. Learn by building.
                        </p>
                        <p class="mt-4 text-lg leading-relaxed text-muted">
                            Small steps, real projects, and a portfolio you can share.
                        </p>
                    </div>

                    <div class="mt-10">
                        @if ($lightArt || $darkArt)
                            <img src="{{ $lightArt ?? $darkArt }}" alt="" class="w-full max-w-md rounded-card object-cover dark:hidden">
                            <img src="{{ $darkArt ?? $lightArt }}" alt="" class="hidden w-full max-w-md rounded-card object-cover dark:block">
                        @else
                            <x-auth.art />
                        @endif
                    </div>
                </div>

                <p class="relative text-xs text-subtle">
                    &copy; {{ date('Y') }} {{ $brand }}. Learner-documented proof of work.
                </p>
            </aside>

            <main class="flex min-h-dvh w-full flex-col lg:w-1/2">
                <header class="flex h-16 items-center justify-between gap-4 border-b border-line px-4 md:px-8">
                    <div class="lg:hidden">
                        <x-brand.logo />
                    </div>

                    <div class="hidden lg:block"></div>

                    <div class="flex items-center gap-2">
                        <span class="hidden text-sm text-muted sm:inline">{{ $switch['label'] }}</span>
                        <x-ui.button
                            href="{{ $switch['route'] }}"
                            wire:navigate
                            variant="secondary"
                            class="h-10 w-auto px-3 text-sm"
                        >
                            {{ $switch['action'] }}
                        </x-ui.button>
                        <livewire:theme-switcher variant="toggle" />
                    </div>
                </header>

                <div class="flex flex-1 items-center justify-center px-4 py-8 md:px-8 md:py-12">
                    <div class="w-full max-w-md">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>

        <x-ui.toast-container />

        @livewireScripts
    </body>
</html>
