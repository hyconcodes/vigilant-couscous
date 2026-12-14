<?php

use App\Models\Plan;
use App\Support\PlatformSettings;
use App\Support\Seo\PageMeta;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $platformName = '';

    public string $tagline = '';

    public string $assistantName = 'Beth';

    public string $assistantAvatar = '';

    public function mount(): void
    {
        $platform = app(PlatformSettings::class);
        $this->platformName = $platform->name();
        $this->tagline = $platform->tagline();
        $this->assistantName = $platform->assistantName();
        $this->assistantAvatar = $platform->assistantAvatarUrl();

        PageMeta::share(
            'Praxcamp: Learn Tech from Zero',
            'Praxcamp is where beginners learn tech from zero: web, apps, data, marketing, cybersecurity and AI. Build real projects, follow mentors, share your portfolio.',
        );
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->active()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function passwordSetupBanner(): ?string
    {
        $user = auth()->user();

        if (! $user || $user->hasPassword() || ! $user->password_setup_sent_at) {
            return null;
        }

        if ($user->password_setup_sent_at->lt(now()->subDays(7))) {
            return null;
        }

        return 'password-setup-banner-'.$user->id.'-'.$user->password_setup_sent_at->timestamp;
    }
};
?>

<div>
    <section class="wash">
        <div class="mx-auto grid max-w-[1200px] gap-10 px-4 pb-16 pt-12 md:grid-cols-2 md:items-center md:px-6 md:pb-24 md:pt-20">
            <div class="space-y-6">
                <span class="chip">Project-based learning</span>

                <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">
                    Learn tech from zero.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-muted md:text-lg">
                    Small steps, real projects, a portfolio you can share. {{ $platformName }} breaks every topic
                    into small, doable Steps. You build something real, record what you did, and publish it as a
                    Showcase.
                </p>

                <div class="flex flex-col gap-3 sm:flex-row">
                    @auth
                        <x-ui.button href="{{ route('me') }}" class="sm:w-auto">Go to my learning</x-ui.button>
                    @else
                        <x-ui.button href="{{ route('register') }}" class="sm:w-auto">Start learning</x-ui.button>
                    @endauth
                    <x-ui.button href="{{ route('about') }}" variant="secondary" class="sm:w-auto">How it works</x-ui.button>
                </div>

                <p class="text-sm text-muted">
                    Your first Build is free. When you're ready to give it your time, pick a pass and learn anything, at any hour you choose.
                </p>
            </div>

            <div class="card p-5 md:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-subtle">A Build, step by step</p>
                        <h2 class="mt-1 text-lg font-bold">Your first website</h2>
                    </div>
                    <x-ui.badge tone="free">Free preview</x-ui.badge>
                </div>

                <ol class="rail mt-6">
                    <li class="rail-item" data-state="done">
                        <p class="font-semibold">Set up your editor</p>
                        <p class="mt-0.5 text-sm text-muted">8 min · Done</p>
                    </li>
                    <li class="rail-item" data-state="done">
                        <p class="font-semibold">Write your first HTML page</p>
                        <p class="mt-0.5 text-sm text-muted">10 min · Done</p>
                    </li>
                    <li class="rail-item" data-state="current">
                        <p class="font-semibold">Style it with CSS</p>
                        <p class="mt-0.5 text-sm text-muted">10 min · Current step</p>
                    </li>
                    <li class="rail-item" data-state="todo">
                        <p class="font-semibold">Publish your Showcase</p>
                        <p class="mt-0.5 text-sm text-muted">5 min · Up next</p>
                    </li>
                </ol>

                <div class="mt-5 rounded-control bg-success-soft px-3 py-2 text-sm font-medium text-success-ink">
                    Checkpoint: paste the link to your page
                </div>
            </div>
        </div>
    </section>

    @if ($this->passwordSetupBanner)
        <section class="mx-auto max-w-[1200px] px-4 pt-6 md:px-6">
            <div
                class="card flex flex-wrap items-center justify-between gap-3 border border-brand-100 p-4"
                x-data="{ dismissed: localStorage.getItem(@js($this->passwordSetupBanner)) === '1' }"
                x-show="! dismissed"
            >
                <p class="text-sm text-muted">
                    We emailed you a link to create a password. It's optional.
                </p>
                <div class="flex items-center gap-3">
                    <a href="{{ route('settings') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Open Settings</a>
                    <button
                        type="button"
                        class="text-sm font-medium text-muted hover:text-fg"
                        @click="dismissed = true; localStorage.setItem(@js($this->passwordSetupBanner), '1')"
                    >
                        Dismiss
                    </button>
                </div>
            </div>
        </section>
    @endif

    <section id="how" class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
        <div class="max-w-2xl space-y-3">
            <h2 class="text-2xl font-bold tracking-[-0.01em] md:text-3xl">One small step at a time</h2>
            <p class="text-muted">
                A Step takes about 5–10 minutes and ends with something you did or wrote. No giant lessons,
                no passive video marathons.
            </p>
        </div>

        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-fg">1. Pick a direction</p>
                <h3 class="mt-1 text-lg font-semibold">Choose a Path or a Build</h3>
                <p class="mt-2 text-sm text-muted">Start from zero in web, app, data, cybersecurity, AI and more.</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-fg">2. Build in baby steps</p>
                <h3 class="mt-1 text-lg font-semibold">Finish one Step at a time</h3>
                <p class="mt-2 text-sm text-muted">Read, try, and record a Checkpoint before moving on.</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-fg">3. Document your work</p>
                <h3 class="mt-1 text-lg font-semibold">Turn the Build into a Showcase</h3>
                <p class="mt-2 text-sm text-muted">Your summary, skills and evidence come from what you actually did.</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-fg">4. Share your Portfolio</p>
                <h3 class="mt-1 text-lg font-semibold">Show what you can do</h3>
                <p class="mt-2 text-sm text-muted">Publish publicly, share an unlisted link, or keep it private.</p>
            </div>
        </div>
    </section>

    <section id="ask-beth" class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
        <div class="wash overflow-hidden rounded-card border border-line">
            <div class="grid gap-8 p-6 md:grid-cols-[1.1fr_1fr] md:items-center md:p-10">
                <div class="space-y-4">
                    <span class="chip">Ask {{ $assistantName }}</span>
                    <h2 class="text-2xl font-bold tracking-[-0.01em] md:text-3xl">
                        Stuck mid-Step? Highlight it. Ask {{ $assistantName }}.
                    </h2>
                    <p class="max-w-xl text-muted">
                        {{ $assistantName }} is your learning companion inside every Step. Highlight a sentence,
                        a command or a code snippet and ask her to explain it, break it down, or walk you through it.
                    </p>

                    <div class="flex flex-wrap gap-2">
                        <span class="chip">Explain this</span>
                        <span class="chip">Break this down</span>
                        <span class="chip">Give me step by step</span>
                    </div>

                    <p class="text-sm text-muted">
                        She knows your current Build, progress, Paths and Portfolio, so the answer fits what you are learning.
                    </p>

                    <div class="pt-2">
                        <x-ui.button href="{{ auth()->check() ? route('explore') : route('register') }}" class="sm:w-auto">
                            {{ auth()->check() ? 'Find a Build to ask '.$assistantName : 'Start learning with '.$assistantName }}
                        </x-ui.button>
                    </div>
                </div>

                <div class="relative">
                    <div class="card relative z-10 ml-auto max-w-[380px] p-4">
                        <div class="flex items-center gap-3 border-b border-line pb-3">
                            <img src="{{ $assistantAvatar }}" alt="{{ $assistantName }}" class="size-11 rounded-full object-cover">
                            <div>
                                <p class="font-bold">{{ $assistantName }}</p>
                                <p class="text-xs text-muted">Learning companion</p>
                            </div>
                            <span class="ml-auto inline-flex items-center gap-1 text-xs font-medium text-success-ink">
                                <span class="size-1.5 rounded-full bg-success"></span>
                                Online
                            </span>
                        </div>

                        <div class="mt-3 rounded-control border border-line bg-chip px-3 py-2 text-xs text-muted">
                            “The event listener is not firing when I click the button.”
                        </div>

                        <div class="mt-3 space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Quick actions</p>
                            <div class="flex flex-wrap gap-1.5">
                                <span class="chip">Explain this</span>
                                <span class="chip">Break this down</span>
                                <span class="chip">Step by step</span>
                            </div>
                        </div>

                        <div class="mt-3 rounded-control bg-brand-50 px-3 py-2 text-sm text-brand-fg">
                            “Your listener is attached before the button exists. Move the script below the button, or use event delegation.”
                        </div>
                    </div>

                    <div class="pointer-events-none absolute -right-8 -top-8 size-48 rounded-full bg-brand-100/60 blur-2xl" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-10 -left-6 size-40 rounded-full bg-success-soft/80 blur-2xl" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-line bg-canvas">
        <div class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
            <h2 class="text-2xl font-bold tracking-[-0.01em] md:text-3xl">Topics you can start from zero</h2>
            <ul class="mt-6 flex flex-wrap gap-2">
                @foreach (['Web development', 'App development', 'Data', 'Marketing', 'Cybersecurity', 'Software', 'Hardware', 'AI'] as $topic)
                    <li class="chip">{{ $topic }}</li>
                @endforeach
            </ul>
            <p class="mt-4 max-w-2xl text-sm text-muted">
                Paths, Courses, Builds and Playlists are published by approved Mentors and the platform team.
                A pass unlocks everything we publish while it lasts.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="card p-5">
                <h3 class="text-lg font-semibold">Honest proof</h3>
                <p class="mt-2 text-sm text-muted">Showcases are learner-documented. You decide what gets published.</p>
            </div>
            <div class="card p-5">
                <h3 class="text-lg font-semibold">Built for your phone</h3>
                <p class="mt-2 text-sm text-muted">Mobile-first, low bandwidth, small payloads and no video hosting.</p>
            </div>
            <div class="card p-5">
                <h3 class="text-lg font-semibold">Short passes, real focus</h3>
                <p class="mt-2 text-sm text-muted">Day Pass or Week Pass. Learn anything, at any hour that suits you. No renewals.</p>
            </div>
        </div>
    </section>

    <section id="pricing" class="border-y border-line bg-canvas">
        <div class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
            <div class="max-w-2xl space-y-3">
                <h2 class="text-2xl font-bold tracking-[-0.01em] md:text-3xl">Pick the time you can give it</h2>
                <p class="text-muted">Paying for a short window makes people dedicate time to learn.</p>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-2">
                @foreach ($this->plans as $plan)
                    <x-ui.plan-card :plan="$plan" :href="route('pricing')" />
                @endforeach
            </div>

            <p class="mt-4 text-sm text-muted">
                Passes don't renew automatically. Your Showcases and Portfolio stay yours, always.
            </p>

            <div class="mt-8 grid gap-4 md:grid-cols-2">
                <div class="card p-5">
                    <h3 class="font-bold">Do passes renew?</h3>
                    <p class="mt-1 text-sm text-muted">No. A pass ends on its own. A new pass queues after an active one.</p>
                </div>
                <div class="card p-5">
                    <h3 class="font-bold">What stays free?</h3>
                    <p class="mt-1 text-sm text-muted">Your first Build, free-preview Steps, public Path overviews and Showcases, and your own Portfolio.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-[1200px] px-4 pb-16 md:px-6 md:pb-24">
        <div class="wash flex flex-col gap-4 rounded-card border border-line p-6 md:flex-row md:items-center md:justify-between md:p-10">
            <div>
                <h2 class="text-2xl font-bold tracking-[-0.01em]">Start with one Build.</h2>
                <p class="mt-1 text-muted">Your first Build is free. Finish the first Step, and see how far you get.</p>
            </div>
            <x-ui.button href="{{ auth()->check() ? route('me') : route('register') }}" class="md:w-auto">
                Start learning
            </x-ui.button>
        </div>
    </section>
</div>
