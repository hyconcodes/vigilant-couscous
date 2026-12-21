@props(['brand'])

@php($themeToggle = app(\App\Support\PlatformSettings::class)->publicThemeToggle())

<header class="sticky top-0 z-40 border-b border-line bg-canvas/95 pt-safe backdrop-blur">
    <div class="mx-auto flex h-16 max-w-[1120px] items-center justify-between gap-4 px-4 md:h-20 md:px-8">
        <x-brand.logo class="min-w-0" />

        <div class="flex items-center gap-2">
            <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
                <a href="{{ route('explore') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                    Explore
                </a>
                <a href="{{ route('community.index') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                    Community
                </a>
                <a href="{{ route('how-it-works') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                    How it works
                </a>
                <a href="{{ route('pricing') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                    Pricing
                </a>
                <a href="{{ route('about') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                    About
                </a>
                <a href="{{ route('contact') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                    Contact
                </a>

                @auth
                    <x-ui.button href="{{ route('me') }}" class="ml-2 w-auto px-4">
                        Open the app
                    </x-ui.button>
                @else
                    <a href="{{ route('login') }}" class="rounded-control px-3 py-2 text-sm font-medium text-muted transition hover:bg-chip hover:text-fg">
                        Log in
                    </a>
                    <x-ui.button href="{{ route('register') }}" class="ml-1 w-auto px-4">
                        Sign up
                    </x-ui.button>
                @endauth
            </nav>

            <x-public.theme-toggle :variant="$themeToggle" />

            <div class="flex items-center gap-2 lg:hidden">
                @auth
                    <x-ui.button href="{{ route('me') }}" class="h-10 w-auto px-3 text-sm">
                        Open the app
                    </x-ui.button>
                @else
                    <x-ui.button href="{{ route('register') }}" class="h-10 w-auto px-3 text-sm">
                        Sign up
                    </x-ui.button>
                @endauth

                <details class="relative" data-public-menu>
                    <summary class="icon-btn list-none" aria-label="Open menu">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                        </svg>
                    </summary>
                    <div class="absolute right-0 z-50 mt-2 w-64 rounded-card border border-line bg-raised p-2 shadow-lift">
                        <a href="{{ route('explore') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                            Explore
                        </a>
                        <a href="{{ route('community.index') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                            Community
                        </a>
                        <a href="{{ route('how-it-works') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                            How it works
                        </a>
                        <a href="{{ route('pricing') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                            Pricing
                        </a>
                        <a href="{{ route('about') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                            About
                        </a>
                        <a href="{{ route('contact') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                            Contact
                        </a>
                        <div class="my-2 border-t border-line"></div>
                        @auth
                            <a href="{{ route('me') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                                Open the app
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted hover:bg-chip hover:text-fg">
                                Log in
                            </a>
                        @endauth
                    </div>
                </details>
            </div>
        </div>
    </div>
</header>
