<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased">
        <header class="border-b border-gray-200 bg-white">
            <nav class="mx-auto flex max-w-5xl items-center justify-between gap-6 px-6 py-4">
                <a href="{{ route('home') }}" wire:navigate class="text-lg font-semibold tracking-tight">
                    {{ config('app.name') }}
                </a>

                <div class="flex items-center gap-6 text-sm">
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        wire:current="font-semibold text-gray-900"
                        class="text-gray-500 transition hover:text-gray-900"
                    >
                        Home
                    </a>
                    <a
                        href="{{ route('about') }}"
                        wire:navigate
                        wire:current="font-semibold text-gray-900"
                        class="text-gray-500 transition hover:text-gray-900"
                    >
                        About
                    </a>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-6 py-12">
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
