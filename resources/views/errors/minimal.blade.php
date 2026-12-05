<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.theme-head')

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title')</title>

        @vite(['resources/css/app.css'])
    </head>
    <body class="grid min-h-dvh place-items-center bg-surface p-6 text-fg antialiased">
        <main class="w-full max-w-xl rounded-card bg-canvas p-6 shadow-soft" role="main">
            <div class="flex items-center gap-4">
                <h1 class="border-r border-line pr-4 text-lg font-semibold">@yield('code')</h1>
                <p class="text-lg text-muted">@yield('message')</p>
            </div>

            <a href="{{ route('home') }}" class="mt-6 inline-flex min-h-11 items-center rounded-control bg-brand-600 px-4 text-sm font-semibold text-white">
                Go to Praxmind
            </a>
        </main>
    </body>
</html>
