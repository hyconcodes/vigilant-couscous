<x-layouts.public :schemas="$schemas">
    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-14 pt-12 md:px-8 md:pb-20 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">Pricing</span>
                <h1 class="mt-5 text-[clamp(40px,8vw,84px)] font-extrabold leading-[0.95] tracking-[-0.03em]">
                    Pick a pass. Learn at your own hours.
                </h1>
                <p class="mt-5 max-w-2xl text-[18px] leading-relaxed text-muted md:text-[22px]">
                    One short window of full access. Your first Build stays free.
                </p>
            </div>
        </div>
    </section>

    <x-public.section>
        @if (session('status'))
            <x-ui.alert tone="info" class="mb-6">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->has('plan'))
            <x-ui.alert tone="danger" class="mb-6">{{ $errors->first('plan') }}</x-ui.alert>
        @endif

        @if ($plans->isEmpty())
            <div class="card p-8 text-center">
                <h2 class="text-lg font-bold">No passes are available yet</h2>
                <p class="mt-1 text-sm text-muted">Check back soon.</p>
            </div>
        @else
            <x-public.section-header title="Choose your pass" />

            <div class="mt-8 grid gap-4 sm:grid-cols-2">
                @foreach ($plans as $plan)
                    <x-public.plan-card :plan="$plan" :highlighted="$plan->is_highlighted" :available="$available" />
                @endforeach
            </div>

            <p class="mt-4 text-sm text-muted">
                Passes do not renew automatically. Your Showcases and Portfolio stay yours, always.
            </p>
        @endif
    </x-public.section>

    <x-public.section tone="canvas">
        <div class="grid gap-10 md:grid-cols-2">
            <div>
                <x-public.section-header title="Included in every pass" />
                <ul class="mt-6 space-y-3 text-sm leading-relaxed text-muted">
                    <li class="flex gap-3"><span class="text-success-ink" aria-hidden="true">✓</span> Every published Path, Course and Build.</li>
                    <li class="flex gap-3"><span class="text-success-ink" aria-hidden="true">✓</span> Mentor answers on every Step.</li>
                    <li class="flex gap-3"><span class="text-success-ink" aria-hidden="true">✓</span> Showcases and a public Portfolio.</li>
                    <li class="flex gap-3"><span class="text-success-ink" aria-hidden="true">✓</span> Community spaces.</li>
                </ul>
            </div>

            <div>
                <x-public.section-header title="What stays free" />
                <p class="mt-6 text-sm leading-relaxed text-muted">
                    Your first Build, selected free-preview Steps, public Path overviews and public Showcases. Your own Showcases, Portfolio and saved answers are never locked, even without a pass.
                </p>
            </div>
        </div>
    </x-public.section>

    <x-public.section>
        <x-public.section-header title="Pass questions" />
        <div class="mt-8 max-w-3xl">
            <x-public.faq :items="$faqs" />
        </div>
        {{-- Extension point: learner proof (testimonials, counts, ratings) renders only from real records. --}}
    </x-public.section>

    <x-public.cta-band />
</x-layouts.public>
