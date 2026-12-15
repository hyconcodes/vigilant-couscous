<x-layouts.public>
    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-12 pt-12 md:px-8 md:pb-16 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">Legal</span>
                <h1 class="mt-5 text-[clamp(40px,8vw,72px)] font-extrabold leading-[0.98] tracking-[-0.03em]">
                    {{ $title }}
                </h1>
                <p class="mt-4 text-sm text-muted">
                    @if ($version)
                        Version {{ $version }}.
                    @endif
                    Last updated: [LAST UPDATED DATE]
                </p>
            </div>
        </div>
    </section>

    <x-public.section>
        <div class="max-w-[760px]">
            <div class="rounded-card border border-amber-soft bg-amber-soft/60 p-4 text-sm font-medium text-amber-ink" role="note">
                [YOUR LEGAL TEXT] Replace this page with reviewed legal copy before launch.
            </div>

            <article class="lesson mt-8 text-muted">
                {!! $bodyHtml !!}
            </article>
        </div>
    </x-public.section>
</x-layouts.public>
