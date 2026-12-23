<x-layouts.public :schemas="$schemas">
    <section class="wash relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 hidden md:block" aria-hidden="true">
            <div class="absolute right-[6%] top-20 size-56 rounded-full border-[18px] border-brand-500/15"></div>
            <div class="absolute bottom-16 right-[22%] size-24 bg-success/15" style="clip-path: polygon(50% 0, 100% 100%, 0 100%)"></div>
            <div class="absolute left-[4%] top-16 size-16 rounded-[20px] bg-chip"></div>
            <div class="absolute right-[32%] top-10 size-12 rounded-full bg-amber/20"></div>
        </div>

        <div class="relative mx-auto max-w-[1120px] px-4 pb-16 pt-14 md:px-8 md:pb-24 md:pt-24">
            <div class="max-w-3xl">
                <h1 class="text-[clamp(40px,8vw,84px)] font-extrabold leading-[0.95] tracking-[-0.03em]">
                    Start from zero. Learn by building
                </h1>
                <p class="mt-5 max-w-2xl text-[18px] leading-relaxed text-muted md:text-[22px]">
                    Small steps, real projects, and a portfolio you can share. Start free with the Zero Path.
                </p>

                <div class="mt-7 max-w-xl">
                    <x-public.goal-box id="hero-goal" />
                </div>
            </div>
        </div>
    </section>

    @if ($showPasswordBanner)
        <section class="mx-auto max-w-[1120px] px-4 pt-6 md:px-8">
            <div class="card flex flex-wrap items-center justify-between gap-3 border border-brand-100 p-4">
                <p class="text-sm text-muted">
                    You can add a password with a 6-digit code. It's optional.
                </p>
                <a href="{{ route('account.create-password') }}" class="text-sm font-medium text-brand-fg hover:underline">
                    Set a password
                </a>
            </div>
        </section>
    @endif

    <x-public.section>
        <x-public.section-header
            title="From your first goal to your first Showcase"
            lead="You set the pace. Every step takes about ten minutes and ends with something you did yourself."
        />

        <div class="mt-10">
            <x-public.steps :steps="$steps" />
        </div>
    </x-public.section>

    <x-public.section tone="canvas">
        <x-public.section-header
            title="A Path, Beth, and proof of your work"
            lead="Everything you need to keep moving, without a giant lesson in the way."
        />

        <div class="mt-10 grid gap-4 md:grid-cols-2">
            <x-public.feature-card eyebrow="Start here" title="A Path built for beginners">
                <p class="mb-4 text-sm leading-relaxed">
                    Follow a clear order of Builds, from the first page to a finished project.
                </p>
                <x-public.mockups.path-rail />
            </x-public.feature-card>

            <x-public.feature-card eyebrow="Help" title="Beth, when you are stuck" :inverted="true">
                <p class="mb-4 text-sm leading-relaxed">
                    Highlight anything in the Step and ask Beth. She explains it in the context of what you are building.
                </p>
                <x-public.mockups.beth-chat />
            </x-public.feature-card>

            <x-public.feature-card eyebrow="Small steps" title="Real projects, small steps" :inverted="true">
                <p class="mb-4 text-sm leading-relaxed">
                    Each Step ends with a checkpoint, so you can see what you actually did.
                </p>
                <x-public.mockups.step-card />
            </x-public.feature-card>

            <x-public.feature-card eyebrow="Proof" title="A portfolio that shows your work">
                <p class="mb-4 text-sm leading-relaxed">
                    Turn finished Builds into Showcases. You choose who can see each one.
                </p>
                <x-public.mockups.showcase-card />
            </x-public.feature-card>
        </div>
    </x-public.section>

    @if ($freeBuilds->isNotEmpty())
        <x-public.section>
            <x-public.section-header
                title="Start with a free Build"
                lead="Try a real Build before you decide on a pass."
            />

            <div class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ($freeBuilds as $build)
                    <article class="card flex flex-col p-5">
                        <div class="flex items-center justify-between gap-3">
                            <x-ui.badge tone="free">Free</x-ui.badge>
                            <span class="text-xs text-muted tabular-nums">
                                {{ (int) ($build->steps_sum_est_minutes ?? 0) }} min
                            </span>
                        </div>

                        <h3 class="mt-3 text-lg font-bold">
                            <a href="{{ route('builds.show', $build) }}" class="hover:text-brand-fg">
                                {{ $build->title }}
                            </a>
                        </h3>

                        <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">
                            {{ \Illuminate\Support\Str::limit((string) $build->summary, 120) }}
                        </p>

                        <x-ui.button href="{{ route('builds.show', $build) }}" variant="secondary" class="mt-4 w-auto">
                            Open Build
                        </x-ui.button>
                    </article>
                @endforeach
            </div>

            <x-ui.button href="{{ auth()->check() ? route('explore') : route('register') }}" class="mt-6 w-auto">
                {{ auth()->check() ? 'Explore free Builds' : 'Create a free account' }}
            </x-ui.button>
        </x-public.section>
    @endif

    <x-public.section tone="canvas">
        <div class="grid gap-10 md:grid-cols-[1fr_0.9fr] md:items-center">
            <div>
                <x-public.section-header
                    title="Show what you have built"
                    lead="Your Portfolio is the point. It grows one finished Build at a time."
                />

                <ul class="mt-6 space-y-2 text-sm leading-relaxed text-muted">
                    <li>Choose who sees each Showcase.</li>
                    <li>Share it as a link.</li>
                    <li>Follow other learners.</li>
                </ul>

                @if ($exampleShowcase)
                    <x-ui.button href="{{ route('portfolio.showcase', ['user' => $exampleShowcase->user, 'showcase' => $exampleShowcase]) }}" variant="secondary" class="mt-6 w-auto">
                        See an example Showcase
                    </x-ui.button>
                @endif
            </div>

            <div>
                {{-- Extension point: learner proof (testimonials, counts, ratings) renders only from real records. --}}
                <x-public.mockups.showcase-card />
                <p class="mt-3 text-center text-xs font-medium text-muted">Learner-documented. Your own account of your work.</p>
            </div>
        </div>
    </x-public.section>

    @if ($plans->isNotEmpty())
        <x-public.section>
            <x-public.section-header
                title="A pass is a finish line, not a subscription."
                lead="Choose the hours you can protect. Build a small rhythm. Give the project a deadline that helps you finish."
            />

            <div class="mt-8 grid gap-3 md:grid-cols-3">
                <div class="card p-4">
                    <h3 class="text-sm font-bold">Your hours</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">
                        6am, a lunch break, or 11pm. A Day Pass or Flex Pass lets you set the window.
                    </p>
                </div>
                <div class="card p-4">
                    <h3 class="text-sm font-bold">Your rhythm</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">
                        A Week Pass gives you seven days to build momentum, one small Step at a time.
                    </p>
                </div>
                <div class="card p-4">
                    <h3 class="text-sm font-bold">Your finish line</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">
                        The pass ends, so the project stops being “later”. Finish the Build, publish the Showcase, keep the Portfolio.
                    </p>
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <x-public.plan-card :plan="$plan" :highlighted="$plan->is_highlighted" :available="$available" />
                @endforeach
            </div>

            <p class="mt-4 text-sm text-muted">
                Passes do not renew automatically. Your Showcases and Portfolio stay yours, always.
            </p>
        </x-public.section>
    @endif

    <x-public.section tone="canvas">
        <div class="rounded-card bg-fg p-6 text-canvas md:flex md:items-center md:justify-between md:gap-10 md:p-10">
            <div class="max-w-2xl">
                <h2 class="text-[clamp(28px,3.5vw,40px)] font-bold leading-[1.1] tracking-[-0.02em]">
                    Stuck mid-Step? Ask Beth.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-canvas/75 md:text-base">
                    Beth is the learning companion inside every Step. Highlight a sentence, a command or a code snippet and ask her to explain it, break it down or walk you through it.
                </p>
            </div>
            <x-ui.button href="{{ auth()->check() ? route('me') : route('register') }}" class="mt-6 w-auto shrink-0 md:mt-0">
                {{ auth()->check() ? 'Continue learning' : 'Start learning with Beth' }}
            </x-ui.button>
        </div>
    </x-public.section>

    <x-public.section>
        <x-public.section-header title="Common questions" />

        <div class="mt-8 max-w-3xl">
            <x-public.faq :items="$faqs" />
            @php($contactEmail = config('legal.contact_email') ?: app(\App\Support\PlatformSettings::class)->contactEmail())
            @if ($contactEmail)
                <p class="mt-5 text-sm text-muted">
                    Still unsure? <a href="mailto:{{ $contactEmail }}" class="font-medium text-brand-fg underline underline-offset-2">{{ $contactEmail }}</a>
                </p>
            @endif
        </div>
    </x-public.section>

    <x-public.cta-band
        title="Tell us what you want to learn"
        lead="We will point you to the right first step."
    />
</x-layouts.public>
