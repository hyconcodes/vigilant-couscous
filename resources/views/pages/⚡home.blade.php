<?php

use App\Support\PlatformSettings;
use Livewire\Component;

new class extends Component
{
    public string $platformName = '';

    public string $tagline = '';

    public ?string $logoUrl = null;

    public function mount(): void
    {
        $platform = app(PlatformSettings::class);
        $this->platformName = $platform->name();
        $this->tagline = $platform->tagline();
        $this->logoUrl = $platform->logoUrl();
    }
};
?>

<div>
    <section class="wash">
        <div class="mx-auto grid max-w-[1200px] gap-10 px-4 pb-16 pt-12 md:grid-cols-2 md:items-center md:px-6 md:pb-24 md:pt-20">
            <div class="space-y-6">
                <span class="chip">Project-based learning</span>

                <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight md:text-[40px]">
                    Learn tech by building real things.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-muted md:text-lg">
                    {{ $platformName }} breaks every topic into small, doable Steps. You build something real,
                    record what you did, and publish it to a Portfolio you can share.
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
                    Free and paid Builds from approved Mentors. Every Showcase is learner-documented.
                </p>
            </div>

            <div class="card p-5 md:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-subtle">A Build, step by step</p>
                        <h2 class="mt-1 text-lg font-bold">Your first website</h2>
                    </div>
                    <x-ui.badge tone="free">Free</x-ui.badge>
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

                <div class="mt-5 rounded-control bg-mint-soft px-3 py-2 text-sm font-medium text-mint-ink">
                    Checkpoint: paste the link to your page
                </div>
            </div>
        </div>
    </section>

    <section id="how" class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
        <div class="max-w-2xl space-y-3">
            <h2 class="text-2xl font-bold tracking-tight md:text-3xl">One small step at a time</h2>
            <p class="text-muted">
                A Step takes about 5–10 minutes and ends with something you did or wrote. No giant lessons,
                no passive video marathons.
            </p>
        </div>

        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-600">1. Pick a direction</p>
                <h3 class="mt-1 text-lg font-semibold">Choose a Path or a Build</h3>
                <p class="mt-2 text-sm text-muted">Start from zero in web, app, data, cybersecurity, AI and more.</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-600">2. Build in baby steps</p>
                <h3 class="mt-1 text-lg font-semibold">Finish one Step at a time</h3>
                <p class="mt-2 text-sm text-muted">Read, try, and record a Checkpoint before moving on.</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-600">3. Document your work</p>
                <h3 class="mt-1 text-lg font-semibold">Turn the Build into a Showcase</h3>
                <p class="mt-2 text-sm text-muted">Your summary, skills and evidence come from what you actually did.</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-semibold text-brand-600">4. Share your Portfolio</p>
                <h3 class="mt-1 text-lg font-semibold">Show what you can do</h3>
                <p class="mt-2 text-sm text-muted">Publish publicly, share an unlisted link, or keep it private.</p>
            </div>
        </div>
    </section>

    <section class="border-y border-line bg-canvas">
        <div class="mx-auto max-w-[1200px] px-4 py-14 md:px-6 md:py-20">
            <h2 class="text-2xl font-bold tracking-tight md:text-3xl">Topics you can start from zero</h2>
            <ul class="mt-6 flex flex-wrap gap-2">
                @foreach (['Web development', 'App development', 'Data', 'Marketing', 'Cybersecurity', 'Software', 'Hardware', 'AI'] as $topic)
                    <li class="chip">{{ $topic }}</li>
                @endforeach
            </ul>
            <p class="mt-4 max-w-2xl text-sm text-muted">
                Paths, Courses, Builds and Playlists are published by approved Mentors and the platform team.
                Free items are marked Free; paid items always show their price before you open them.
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
                <h3 class="text-lg font-semibold">Clear pricing</h3>
                <p class="mt-2 text-sm text-muted">One-time purchases in NGN or USD. No subscriptions and no surprise charges.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-[1200px] px-4 pb-16 md:px-6 md:pb-24">
        <div class="wash flex flex-col gap-4 rounded-card border border-line p-6 md:flex-row md:items-center md:justify-between md:p-10">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">Start with one Build.</h2>
                <p class="mt-1 text-muted">Choose a topic, finish the first Step, and see how far you get.</p>
            </div>
            <x-ui.button href="{{ auth()->check() ? route('me') : route('register') }}" class="md:w-auto">
                Start learning
            </x-ui.button>
        </div>
    </section>
</div>
