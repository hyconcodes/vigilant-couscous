@props(['brand'])

@php
    $whatsapp = config('services.whatsapp.channel_url');
    $whatsapp = is_string($whatsapp) && filter_var($whatsapp, FILTER_VALIDATE_URL) ? $whatsapp : null;
    $zeroPath = \App\Models\Path::query()->published()->where('slug', \App\Models\Path::ZERO_SLUG)->first();
    $initialTheme = auth()->user()?->profile?->theme?->value ?? 'system';
    $socialLinks = app(\App\Support\PlatformSettings::class)->socialLinks();
@endphp

<footer class="border-t border-line bg-canvas">
    <div class="mx-auto max-w-[1120px] px-4 py-12 md:px-8 md:py-16">
        <div class="grid gap-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div class="max-w-sm">
                <x-brand.logo />
                <p class="mt-3 text-sm leading-relaxed text-muted">
                    Start from zero. Learn by building. Small steps, real projects, a portfolio you can share.
                </p>

                <div class="mt-6">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-subtle">Get learning tips and updates</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        Short, useful emails on learning, building and sharing your work. No noise.
                    </p>

                    <form method="POST" action="{{ route('newsletter.subscribe') }}" class="mt-3">
                        @csrf
                        <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                        <label for="newsletter_email" class="sr-only">Email address</label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                id="newsletter_email"
                                name="newsletter_email"
                                type="email"
                                value="{{ old('newsletter_email') }}"
                                placeholder="you@example.com"
                                autocomplete="email"
                                required
                                class="field min-h-11 flex-1 @error('newsletter_email') field-error @enderror"
                            >
                            <button type="submit" class="btn w-full sm:w-auto">
                                Subscribe
                            </button>
                        </div>

                        @error('newsletter_email')
                            <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror

                        @if (session('newsletter_status'))
                            <p class="mt-2 text-xs font-medium text-success-ink">{{ session('newsletter_status') }}</p>
                        @endif
                    </form>
                </div>

                @if ($whatsapp)
                    <a
                        href="{{ $whatsapp }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-control bg-chip px-4 text-sm font-semibold text-fg transition hover:bg-brand-50 hover:text-brand-fg"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8z" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Chat on WhatsApp
                    </a>
                @endif

                @if ($socialLinks !== [])
                    <div class="mt-6">
                        <h2 class="text-xs font-bold uppercase tracking-wide text-subtle">Follow us</h2>
                        <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                            @foreach ($socialLinks as $link)
                                <li>
                                    <a
                                        href="{{ $link['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-sm text-muted transition hover:text-brand-fg"
                                    >
                                        {{ $link['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-subtle">Platform</h2>
                <ul class="mt-3 space-y-1">
                    <li><a href="{{ route('how-it-works') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">How it works</a></li>
                    <li><a href="{{ route('pricing') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Pricing</a></li>
                    <li>
                        <a href="{{ $zeroPath ? route('paths.show', $zeroPath) : route('explore') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">
                            Zero Path
                        </a>
                    </li>
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-subtle">Account</h2>
                <ul class="mt-3 space-y-1">
                    @auth
                        <li><a href="{{ route('me') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Open the app</a></li>
                    @else
                        <li><a href="{{ route('register') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Sign up</a></li>
                        <li><a href="{{ route('login') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Log in</a></li>
                    @endauth
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-subtle">Company</h2>
                <ul class="mt-3 space-y-1">
                    <li><a href="{{ route('terms') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Terms</a></li>
                    <li><a href="{{ route('privacy') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Privacy</a></li>
                    <li><a href="{{ route('contact') }}" class="flex min-h-11 items-center text-sm text-muted transition hover:text-fg">Contact</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-4 border-t border-line pt-6 md:flex-row md:items-center md:justify-between">
            <p class="text-xs text-muted">&copy; {{ date('Y') }} {{ $brand }}</p>
            <x-public.theme-switcher :initial="$initialTheme" />
        </div>
    </div>

    {{-- Giant wordmark: the letterforms are cut out of a 0/1 pattern, so the
         brand reads as solid from a distance and as binary up close. --}}
    <div class="select-none overflow-hidden" aria-hidden="true">
        <svg class="block w-full text-brand-500 opacity-40" viewBox="0 0 1200 230" role="presentation" focusable="false">
            <defs>
                <pattern id="footer-binary" width="10" height="10" patternUnits="userSpaceOnUse">
                    <text x="0" y="8" font-family="ui-monospace, SFMono-Regular, Menlo, Consolas, monospace" font-size="8" font-weight="700" fill="currentColor">01</text>
                </pattern>

                <clipPath id="footer-wordmark">
                    <text
                        x="0"
                        y="220"
                        font-family="'Bricolage Grotesque', sans-serif"
                        font-size="250"
                        font-weight="800"
                    >Praxcamp</text>
                </clipPath>
            </defs>

            <rect width="1200" height="230" fill="url(#footer-binary)" clip-path="url(#footer-wordmark)" />
        </svg>
    </div>
</footer>
