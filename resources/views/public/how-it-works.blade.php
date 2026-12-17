<x-layouts.public :schemas="$schemas">
    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-14 pt-12 md:px-8 md:pb-20 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">How it works</span>
                <h1 class="mt-5 text-[clamp(40px,8vw,84px)] font-extrabold leading-[0.95] tracking-[-0.03em]">
                    How it works
                </h1>
                <p class="mt-5 max-w-2xl text-[18px] leading-relaxed text-muted md:text-[22px]">
                    From your first goal to your first Showcase, one small step at a time.
                </p>
            </div>
        </div>
    </section>

    <x-public.section>
        <x-public.section-header
            title="Four small moves"
            lead="You do not need a big block of free time. You need the next clear action."
        />

        <div class="mt-10 grid gap-8 md:grid-cols-[1.1fr_0.9fr] md:items-start">
            <x-public.steps :steps="[
                ['title' => 'Tell us your goal', 'body' => 'A short quiz on what you want and where you are today. It points you at a starting Path instead of a giant list of everything.'],
                ['title' => 'Follow your Path', 'body' => 'Beginners start on the Zero Path, one small step at a time. Each Step gives you the next action, not a wall of theory.'],
                ['title' => 'Build and get help', 'body' => 'Do real checkpoints and save your answers as you go. Ask Beth to explain the part you are stuck on.'],
                ['title' => 'Share your Showcase', 'body' => 'Turn what you built into a page you can show anyone. You choose whether it is public, unlisted or private.'],
            ]" />

            <x-public.mockups.step-card />
        </div>
    </x-public.section>

    <x-public.section tone="canvas">
        <div class="grid gap-10 md:grid-cols-2 md:items-center">
            <div>
                <x-public.section-header
                    title="What a Step looks like"
                    lead="Small enough to finish. Real enough to keep."
                />
                <ul class="mt-6 space-y-3 text-sm leading-relaxed text-muted">
                    <li><strong class="text-fg">Small:</strong> most Steps take about ten minutes.</li>
                    <li><strong class="text-fg">Ends with a checkpoint:</strong> you record what you did, not what you watched.</li>
                    <li><strong class="text-fg">Saved as you go:</strong> your answers stay with your account.</li>
                </ul>
            </div>

            <x-public.mockups.step-card />
        </div>
    </x-public.section>

    <x-public.section>
        <div class="grid gap-10 md:grid-cols-[0.9fr_1.1fr] md:items-center">
            <x-public.mockups.beth-chat />

            <div>
                <x-public.section-header
                    title="Beth, when you are stuck"
                    lead="Beth is the learning companion inside every Step."
                />
                <p class="mt-4 text-sm leading-relaxed text-muted">
                    Highlight a sentence, a command or a code snippet. Ask her to explain it, break it down or walk you through it step by step. She knows the Step you are on, your progress and your Portfolio.
                </p>
            </div>
        </div>
    </x-public.section>

    <x-public.section tone="canvas">
        <div class="grid gap-10 md:grid-cols-2 md:items-center">
            <div>
                <x-public.section-header
                    title="Proof you can show"
                    lead="Your Portfolio is built from work you finished, not from watching videos."
                />
                <p class="mt-4 text-sm leading-relaxed text-muted">
                    Every Showcase is learner-documented. AI can help you draft, but you edit and publish it. You choose the visibility for each Showcase.
                </p>
            </div>

            <div>
                {{-- Extension point: learner proof (testimonials, counts, ratings) renders only from real records. --}}
                <x-public.mockups.showcase-card />
            </div>
        </div>
    </x-public.section>

    <x-public.section>
        <x-public.section-header
            title="Passes in 30 seconds"
            lead="A pass is a short window of full access. It does not renew."
        />

        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            <div class="card p-5">
                <h3 class="text-lg font-bold">Day Pass</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">24 hours of full access. Learn anything, at any hour that suits you.</p>
            </div>
            <div class="card p-5">
                <h3 class="text-lg font-bold">Week Pass</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">7 days of full access. Build the habit and finish a Build.</p>
            </div>
        </div>

        <x-ui.button href="{{ route('pricing') }}" variant="secondary" class="mt-6 w-auto">
            See pass details
        </x-ui.button>
    </x-public.section>

    <x-public.section tone="canvas">
        <x-public.section-header title="A few common questions" />
        <div class="mt-8 max-w-3xl">
            <x-public.faq :items="$faqs" />
        </div>
    </x-public.section>

    <x-public.cta-band />
</x-layouts.public>
