<x-layouts.public :schemas="$schemas">
    <section class="wash">
        <div class="mx-auto max-w-[1120px] px-4 pb-14 pt-12 md:px-8 md:pb-20 md:pt-20">
            <div class="max-w-3xl">
                <span class="chip">Mentors</span>
                <h1 class="mt-5 text-[clamp(40px,8vw,84px)] font-extrabold leading-[0.95] tracking-[-0.03em]">
                    Teach complete beginners
                </h1>
                <p class="mt-5 max-w-2xl text-[18px] leading-relaxed text-muted md:text-[22px]">
                    Share what you know in small, clear steps.
                </p>
            </div>
        </div>
    </section>

    <x-public.section>
        <x-public.section-header title="Why teach here" />

        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <x-public.feature-card eyebrow="Reach" title="Meet learners at the start">
                <p class="text-sm leading-relaxed">Reach people who are starting from zero and need the next clear action.</p>
            </x-public.feature-card>

            <x-public.feature-card eyebrow="Studio" title="Build lessons as small Steps" :inverted="true">
                <p class="text-sm leading-relaxed">Use a simple Studio to shape lessons into Steps with checkpoints instead of long videos.</p>
            </x-public.feature-card>

            <x-public.feature-card eyebrow="Help" title="Answer questions on your Steps" :inverted="true">
                <p class="text-sm leading-relaxed">Help learners finish by answering questions in the Step thread where they got stuck.</p>
            </x-public.feature-card>

            <x-public.feature-card eyebrow="Credit" title="Your name on every Build">
                <p class="text-sm leading-relaxed">Your name stays on every Build you publish, alongside the work you made.</p>
            </x-public.feature-card>
        </div>
    </x-public.section>

    <x-public.section tone="canvas">
        <x-public.section-header
            title="How it works"
            lead="A short application, a human review, then your first Build."
        />

        <div class="mt-10">
            <x-public.steps :columns="3" :steps="[
                ['title' => 'Apply', 'body' => 'Tell us what you teach and show a little of your work.'],
                ['title' => 'We review', 'body' => 'A superadmin reviews the application and every Build before it becomes public.'],
                ['title' => 'Publish your first Build', 'body' => 'Start with one useful Build. Add more after your first review.'],
            ]" />
        </div>
    </x-public.section>

    <x-public.section>
        <div class="grid gap-10 md:grid-cols-2">
            <div>
                <x-public.section-header title="Who we are looking for" />
                <ul class="mt-6 space-y-3 text-sm leading-relaxed text-muted">
                    <li>People who enjoy teaching complete beginners.</li>
                    <li>People who can explain one small thing clearly.</li>
                    <li>People who will answer questions on their own Steps.</li>
                    <li>People who can share real, practical work.</li>
                </ul>
            </div>

            <div>
                <x-public.section-header title="Pay and terms" />
                <div class="mt-6 rounded-card border border-amber-soft bg-amber-soft/60 p-5">
                    <p class="text-sm font-bold text-amber-ink">Mentor pay and terms</p>
                    <p class="mt-2 text-sm leading-relaxed text-amber-ink">
                        [CONFIRM: how mentors are paid]
                    </p>
                </div>
            </div>
        </div>
    </x-public.section>

    <x-public.section tone="canvas">
        <x-public.section-header title="Mentor questions" />
        <div class="mt-8 max-w-3xl">
            <x-public.faq :items="$faqs" />
        </div>
        {{-- Extension point: learner proof (testimonials, counts, ratings) renders only from real records. --}}
    </x-public.section>

    <x-public.section>
        <div class="rounded-card border border-line bg-canvas p-6 text-center shadow-soft md:p-10">
            <h2 class="text-[clamp(28px,3.5vw,40px)] font-bold leading-[1.1] tracking-[-0.02em]">Ready to teach?</h2>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-muted">
                Apply to publish on {{ $brand }}. Sign-in is required so we can review your application.
            </p>
            <x-ui.button href="{{ $applyUrl }}" class="mt-6 w-auto">
                Apply to teach
            </x-ui.button>
        </div>
    </x-public.section>
</x-layouts.public>
