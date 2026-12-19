<x-layouts.public>
    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-12 pt-12 md:px-8 md:pb-16 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">Legal</span>
                <h1 class="mt-5 text-[clamp(36px,6vw,56px)] font-extrabold leading-[1.02] tracking-[-0.03em]">
                    {{ $title }}
                </h1>
                <p class="mt-4 max-w-2xl text-lg leading-relaxed text-muted">{{ $description }}</p>
                <p class="mt-3 text-sm text-subtle">
                    Last updated {{ $lastUpdated }}
                </p>
            </div>
        </div>
    </section>

    <x-public.section>
        <div class="grid gap-10 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-14">
            <aside class="min-w-0">
                <details class="rounded-card border border-line bg-canvas p-4 lg:hidden">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-fg">
                        On this page
                        <svg class="size-4 text-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </summary>
                    <ol class="mt-3 space-y-1.5">
                        @foreach ($toc as $item)
                            <li>
                                <a href="#{{ $item['id'] }}" class="block text-sm text-muted hover:text-brand-fg">
                                    {{ $item['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </details>

                <nav class="hidden lg:sticky lg:top-24 lg:block" aria-label="On this page">
                    <p class="text-xs font-bold uppercase tracking-wide text-subtle">On this page</p>
                    <ol class="mt-3 space-y-1 border-l border-line">
                        @foreach ($toc as $item)
                            <li>
                                <a href="#{{ $item['id'] }}" class="-ml-px block border-l border-transparent py-1.5 pl-3 text-sm text-muted transition hover:border-brand-fg hover:text-brand-fg">
                                    {{ $item['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </nav>
            </aside>

            <div class="min-w-0 max-w-[760px]">
                <article class="lesson text-muted [&_h2]:scroll-mt-24 [&_h2]:text-fg [&_h3]:text-fg">
                    {!! $bodyHtml !!}
                </article>

                <div class="mt-12 rounded-card border border-line bg-canvas p-5 md:p-6">
                    <h2 class="text-lg font-bold">Questions about this page?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        Email
                        <a href="mailto:{{ $contactEmail ?? 'hello@praxcamp.com' }}" class="font-medium text-brand-fg hover:underline">{{ $contactEmail ?? 'hello@praxcamp.com' }}</a>
                        or use the Contact page. We will explain how the policy applies to your account or request.
                    </p>
                    <x-ui.button href="{{ route('contact') }}" wire:navigate variant="secondary" class="mt-4 w-auto">
                        Contact us
                    </x-ui.button>
                </div>

                <p class="mt-6 text-xs text-subtle">
                    <a href="#" class="hover:text-fg">Back to top</a>
                </p>
            </div>
        </div>
    </x-public.section>
</x-layouts.public>
