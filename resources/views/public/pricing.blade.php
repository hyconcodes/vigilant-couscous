<x-layouts.public :schemas="$schemas">
    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-14 pt-12 md:px-8 md:pb-20 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">Pricing</span>
                <h1 class="mt-5 text-[clamp(40px,8vw,84px)] font-extrabold leading-[0.95] tracking-[-0.03em]">
                    A pass is a finish line, not a subscription.
                </h1>
                <p class="mt-5 max-w-2xl text-[18px] leading-relaxed text-muted md:text-[22px]">
                    Choose a day, a week, or the exact hours you can protect. Learn at the hours you choose, keep a
                    small rhythm, and give the project a deadline that helps you finish. Your first Build is free.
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

        @if ($errors->has('hours'))
            <x-ui.alert tone="danger" class="mb-6">{{ $errors->first('hours') }}</x-ui.alert>
        @endif

        <div class="grid gap-3 md:grid-cols-3">
            <div class="card p-4">
                <h2 class="text-sm font-bold">Your hours</h2>
                <p class="mt-1 text-sm leading-relaxed text-muted">
                    6am, a lunch break, or 11pm. A Day Pass or Flex Pass lets you set the window.
                </p>
            </div>
            <div class="card p-4">
                <h2 class="text-sm font-bold">Your rhythm</h2>
                <p class="mt-1 text-sm leading-relaxed text-muted">
                    A Week Pass gives you seven days to build momentum, one small Step at a time.
                </p>
            </div>
            <div class="card p-4">
                <h2 class="text-sm font-bold">Your finish line</h2>
                <p class="mt-1 text-sm leading-relaxed text-muted">
                    The pass ends, so the project stops being “later”. Finish the Build, publish the Showcase, keep the Portfolio.
                </p>
            </div>
        </div>

        @if ($plans->isEmpty())
            <div class="card mt-10 p-8 text-center">
                <h2 class="text-lg font-bold">No passes are available yet</h2>
                <p class="mt-1 text-sm text-muted">Check back soon.</p>
            </div>
        @else
            <div class="mt-10">
                <x-public.section-header title="Choose your pass" />
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <x-public.plan-card :plan="$plan" :highlighted="$plan->is_highlighted" :available="$available" />
                @endforeach
            </div>

            <p class="mt-4 text-sm text-muted">
                Passes do not renew automatically. Your Showcases and Portfolio stay yours, always.
            </p>

            <div class="mt-6 grid gap-3 md:grid-cols-3">
                <div class="card p-4">
                    <p class="text-sm font-semibold text-fg">I have one free day</p>
                    <p class="mt-1 text-sm leading-relaxed text-muted">
                        Take the Day Pass and finish one focused Build.
                    </p>
                </div>
                <div class="card p-4">
                    <p class="text-sm font-semibold text-fg">I need a few days, not a full week</p>
                    <p class="mt-1 text-sm leading-relaxed text-muted">
                        Use the Flex Pass: add 24-hour blocks until the window fits your plan.
                    </p>
                </div>
                <div class="card p-4">
                    <p class="text-sm font-semibold text-fg">I can protect 20 minutes a day this week</p>
                    <p class="mt-1 text-sm leading-relaxed text-muted">
                        Take the Week Pass. A week is enough for a Build, not a 40-hour video.
                    </p>
                </div>
            </div>
        @endif
    </x-public.section>

    <x-public.section tone="canvas">
        <div class="grid gap-10 md:grid-cols-2">
            <div>
                <x-public.section-header title="Included in every pass" />
                <ul class="mt-6 space-y-3 text-sm leading-relaxed text-muted">
                    <li class="flex gap-3"><span class="text-success-ink" aria-hidden="true">✓</span> Every published Path, Course and Build.</li>
                    <li class="flex gap-3"><span class="text-success-ink" aria-hidden="true">✓</span> Beth help on every Step.</li>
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
        <x-public.section-header
            title="When the pass ends"
            lead="No auto-renewal, no disappearing work."
        />

        <div class="mt-6 grid gap-3 md:grid-cols-3">
            <div class="card p-5">
                <h3 class="text-sm font-bold">Access stops</h3>
                <p class="mt-1 text-sm leading-relaxed text-muted">
                    The window closes. Nothing renews and nothing is charged again.
                </p>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-bold">Your work stays</h3>
                <p class="mt-1 text-sm leading-relaxed text-muted">
                    Showcases, Portfolio and saved answers stay yours, even without a pass.
                </p>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-bold">Pick another window</h3>
                <p class="mt-1 text-sm leading-relaxed text-muted">
                    When you are ready to protect the time again, choose a Day, Week or Flex Pass.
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
