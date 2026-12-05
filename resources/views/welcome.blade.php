<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.theme-head')

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>

        @vite(['resources/css/app.css'])
    </head>
    <body class="grid min-h-dvh place-items-center bg-surface p-6 text-fg">
        <main class="w-full max-w-xl rounded-card bg-canvas p-6 shadow-soft">
            <h1 class="text-2xl font-bold">Praxmind</h1>
            <p class="mt-2 text-muted">This default page is not part of the app.</p>
            <a href="{{ route('home') }}" class="mt-4 inline-flex min-h-11 items-center rounded-control bg-brand-600 px-4 text-sm font-semibold text-white">
                Go to the landing page
            </a>
        </main>
    </body>
</html>
