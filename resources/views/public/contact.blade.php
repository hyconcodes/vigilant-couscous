<x-layouts.public>
    @push('head')
        @livewireStyles
    @endpush

    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-12 pt-12 md:px-8 md:pb-16 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">Contact</span>
                <h1 class="mt-5 text-[clamp(40px,8vw,72px)] font-extrabold leading-[0.98] tracking-[-0.03em]">
                    Tell us what you are trying to learn.
                </h1>
                <p class="mt-5 max-w-2xl text-[18px] leading-relaxed text-muted">
                    Questions about a Build, a pass or becoming a Mentor? Send a message and we will get back to you.
                </p>
            </div>
        </div>
    </section>

    <x-public.section>
        <div class="grid gap-10 lg:grid-cols-[1fr_1.1fr] lg:gap-12">
            <div class="max-w-xl">
                <article class="lesson text-muted">
                    {!! $bodyHtml !!}
                </article>

                @if ($contactEmail)
                    <p class="mt-5 text-sm text-muted">
                        Prefer email? Write to
                        <a href="mailto:{{ $contactEmail }}" class="font-medium text-brand-fg underline underline-offset-2">
                            {{ $contactEmail }}
                        </a>.
                    </p>
                @else
                    <x-ui.alert tone="warning" class="mt-5">
                        Contact email is not configured yet. Set CONTACT_EMAIL or the contact email in Admin → Settings.
                    </x-ui.alert>
                @endif
            </div>

            <livewire:contact-form />
        </div>
    </x-public.section>

    @push('scripts')
        @livewireScripts
    @endpush
</x-layouts.public>
