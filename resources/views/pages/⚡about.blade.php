<?php

use App\Support\PlatformSettings;
use App\Support\Seo\PageMeta;
use Livewire\Component;

new class extends Component
{
    public string $platformName = '';

    public string $tagline = '';

    public function mount(): void
    {
        $platform = app(PlatformSettings::class);
        $this->platformName = $platform->name();
        $this->tagline = $platform->tagline();

        PageMeta::share(
            'About: Praxcamp',
            'Praxcamp helps beginners start from zero and learn by building small, real projects with a Portfolio they can share.',
        );
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="max-w-3xl space-y-4">
        <span class="chip">About</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">
            {{ $platformName }} is a place to learn by making.
        </h1>
        <p class="text-base leading-relaxed text-muted md:text-lg">
            {{ rtrim($tagline, '.') }}. We take big topics and break them into small, practical Steps, so you always know
            what to do next.
        </p>
    </div>

    <div class="mt-10 grid gap-4 md:grid-cols-2">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Baby steps, not binges</h2>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                A Build is a hands-on project made of Steps. A Step takes about 5–10 minutes and ends with
                something you did or wrote. You can stop and continue without losing your place.
            </p>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Honest proof of work</h2>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Showcases are learner-documented. You record what you did, add evidence if you want, and choose
                whether it is public, unlisted or private. AI can help you draft, but you edit and publish.
            </p>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Built for real devices</h2>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                {{ $platformName }} is mobile-first and low bandwidth. Pages are light, images lazy-load, and
                there is no video hosting. It should work on a mid-range phone and a slow connection.
            </p>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">One pass, everything included</h2>
            <p class="mt-2 text-sm leading-relaxed text-muted">
                Every published Build, Course, Playlist and Path is included while a Day, Week or Flex Pass is active.
                Access is decided on the server and ends when the pass ends.
            </p>
        </section>
    </div>

    <section class="mt-10 max-w-3xl space-y-4">
        <h2 class="text-2xl font-bold tracking-[-0.01em]">How the pieces fit</h2>
        <dl class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-control border border-line bg-canvas p-4">
                <dt class="font-semibold">Build</dt>
                <dd class="mt-1 text-sm text-muted">A hands-on project made of ordered Steps.</dd>
            </div>
            <div class="rounded-control border border-line bg-canvas p-4">
                <dt class="font-semibold">Step</dt>
                <dd class="mt-1 text-sm text-muted">One small task, built from Blocks.</dd>
            </div>
            <div class="rounded-control border border-line bg-canvas p-4">
                <dt class="font-semibold">Checkpoint</dt>
                <dd class="mt-1 text-sm text-muted">Where you record what you did before moving on.</dd>
            </div>
            <div class="rounded-control border border-line bg-canvas p-4">
                <dt class="font-semibold">Showcase</dt>
                <dd class="mt-1 text-sm text-muted">Your documented, finished Build page.</dd>
            </div>
            <div class="rounded-control border border-line bg-canvas p-4">
                <dt class="font-semibold">Portfolio</dt>
                <dd class="mt-1 text-sm text-muted">All of your Showcases in one shareable place.</dd>
            </div>
            <div class="rounded-control border border-line bg-canvas p-4">
                <dt class="font-semibold">Mentor</dt>
                <dd class="mt-1 text-sm text-muted">An approved publisher of learning content.</dd>
            </div>
        </dl>
    </section>

    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
        @auth
            <x-ui.button href="{{ route('me') }}" class="sm:w-auto">Go to my learning</x-ui.button>
        @else
            <x-ui.button href="{{ route('register') }}" class="sm:w-auto">Start learning</x-ui.button>
        @endauth
        <x-ui.button href="{{ route('contact') }}" variant="secondary" class="sm:w-auto">Talk to us</x-ui.button>
    </div>
</div>
