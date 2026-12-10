<?php

use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\EntitlementSource;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Support\Content\ContentLink;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function subscription()
    {
        return auth()->user()->activeSubscription();
    }

    #[Computed]
    public function generated()
    {
        return AiGeneration::query()
            ->where('user_id', auth()->id())
            ->whereIn('kind', [AiGenerationKind::LearnerBuild, AiGenerationKind::JobPlan])
            ->where('status', AiGenerationStatus::Succeeded)
            ->whereNotNull('subject_type')
            ->with('subject')
            ->latest()
            ->take(8)
            ->get()
            ->filter(fn (AiGeneration $generation): bool => $generation->subject !== null)
            ->values();
    }

    #[Computed]
    public function enrollments()
    {
        return auth()->user()
            ->enrollments()
            ->with('enrollable')
            ->latest('updated_at')
            ->take(3)
            ->get()
            ->filter(fn ($enrollment): bool => $enrollment->enrollable instanceof Build)
            ->values();
    }

    #[Computed]
    public function purchases()
    {
        return auth()->user()
            ->entitlements()
            ->active()
            ->where('source', EntitlementSource::Purchase->value)
            ->with('sellable.topic')
            ->latest('granted_at')
            ->take(6)
            ->get()
            ->filter(fn ($entitlement): bool => $entitlement->sellable !== null)
            ->values();
    }

    #[Computed]
    public function showcases()
    {
        return auth()->user()
            ->showcases()
            ->with('build.topic')
            ->latest('updated_at')
            ->take(6)
            ->get();
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">{{ auth()->user()->role->label() }}</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">
                Hi, {{ auth()->user()->name }}.
            </h1>
            <p class="max-w-2xl text-muted">
                This is your learning home. Your Builds, progress and Showcases will appear here as you start them.
            </p>
        </div>

        <x-ui.avatar :user="auth()->user()" size="size-14" />
    </div>

    <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <p class="font-bold">{{ $this->subscription ? 'Subscription active' : 'No active subscription' }}</p>
            <p class="mt-1 text-sm text-muted">
                @if ($this->subscription)
                    {{ $this->subscription->plan_name }} · ends {{ $this->subscription->ends_at->format('j M Y, H:i') }}
                @else
                    Subscribe to unlock every published Build, Course, Playlist and Path.
                @endif
            </p>
        </div>
        <x-ui.button href="{{ route('pricing') }}" wire:navigate variant="{{ $this->subscription ? 'secondary' : 'primary' }}" class="w-auto">
            {{ $this->subscription ? 'Extend access' : 'See plans' }}
        </x-ui.button>
    </div>

    <x-ui.generated-content :items="$this->generated" />

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        <section class="card p-5 md:col-span-2 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Continue learning</h2>
                    <p class="text-sm text-muted">Pick up where you left off.</p>
                </div>
                @if ($this->enrollments->isNotEmpty())
                    <span class="chip">{{ $this->enrollments->count() }} recent</span>
                @endif
            </div>

            @if ($this->enrollments->isEmpty())
                <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Nothing in progress yet. Start with a Build when content is published.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('settings') }}" variant="secondary" class="sm:w-auto">
                        Complete your profile
                    </x-ui.button>
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($this->enrollments as $enrollment)
                        @php($build = $enrollment->enrollable)
                        @php($nextStep = $build->nextIncompleteStepFor(auth()->user()))
                        @php($completed = count($build->completedStepIdsFor(auth()->user())))
                        <article class="flex flex-col gap-4 rounded-control border border-line bg-canvas p-4 sm:flex-row sm:items-center" wire:key="enrollment-{{ $enrollment->id }}">
                            <div class="w-24 shrink-0">
                                <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate font-semibold">{{ $build->title }}</h3>
                                    @if ($enrollment->isCompleted())
                                        <x-ui.badge tone="free">Completed</x-ui.badge>
                                    @elseif ($nextStep)
                                        <x-ui.badge tone="locked">In progress</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="locked">In progress</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-muted">
                                    @if ($nextStep)
                                        Next: {{ $nextStep->title }}
                                    @else
                                        All Steps done.
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-muted tabular-nums">
                                    {{ $completed }} of {{ $build->steps->count() }} Steps done
                                </p>
                            </div>

                            <div class="shrink-0">
                                @if ($nextStep)
                                    <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $nextStep->position]) }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                                        Continue
                                    </x-ui.button>
                                @else
                                    <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                                        Review Build
                                    </x-ui.button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($this->purchases->isNotEmpty())
            <section class="card p-5 md:col-span-2 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold">Purchased</h2>
                        <p class="text-sm text-muted">Paid content you own. It stays available even if it is unpublished later.</p>
                    </div>
                    <span class="chip">{{ $this->purchases->count() }}</span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->purchases as $entitlement)
                        @php($content = $entitlement->sellable)
                        @php($url = ContentLink::url($content))
                        @if ($url)
                            <a href="{{ $url }}" wire:navigate wire:key="purchase-{{ $entitlement->id }}" class="flex items-center gap-3 rounded-control border border-line bg-canvas p-4 transition hover:shadow-lift">
                                <div class="w-16 shrink-0">
                                    <x-ui.cover :path="$content->cover_path" :topic="$content->topic" :alt="$content->title" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-muted">{{ ContentLink::typeLabel($content) }}</p>
                                    <p class="truncate font-semibold">{{ $content->title }}</p>
                                    <p class="text-xs text-muted">{{ $content->topic?->name }}</p>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <section class="card p-5 md:col-span-2 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Showcases</h2>
                    <p class="text-sm text-muted">Your proof of work, published from completed Builds.</p>
                </div>
                <x-ui.button href="{{ route('portfolio.show', auth()->user()->username) }}" wire:navigate variant="secondary" class="w-auto">
                    View Portfolio
                </x-ui.button>
            </div>

            @if ($this->showcases->isEmpty())
                <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Finish a Build to publish your first Showcase. The editor opens automatically when you complete every Step.
                </p>
            @else
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->showcases as $showcase)
                        @php($build = $showcase->build)
                        @php($url = $showcase->isPublished() && $build
                            ? route('portfolio.showcase', ['user' => auth()->user()->username, 'showcase' => $showcase])
                            : ($build ? route('showcases.edit', $build) : null))
                        @if ($url)
                            <a href="{{ $url }}" wire:navigate wire:key="showcase-{{ $showcase->id }}" class="flex items-center gap-3 rounded-control border border-line bg-canvas p-4 transition hover:shadow-lift">
                                <div class="w-16 shrink-0">
                                    <x-ui.cover :path="$build?->cover_path" :topic="$build?->topic" :alt="$showcase->title" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <x-ui.badge :tone="$showcase->isPublished() ? 'free' : 'locked'">{{ $showcase->status->label() }}</x-ui.badge>
                                        @if ($showcase->visibility)
                                            <x-ui.badge :tone="$showcase->visibility->value === 'public' ? 'free' : 'locked'">{{ $showcase->visibility->label() }}</x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 truncate font-semibold">{{ $showcase->title }}</p>
                                    <p class="truncate text-xs text-muted">{{ $build?->title }}</p>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Your account</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Username</dt>
                    <dd class="font-medium">&#64;{{ auth()->user()->username }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Email</dt>
                    <dd class="truncate font-medium">{{ auth()->user()->email }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Country</dt>
                    <dd class="flex items-center gap-2 font-medium">
                        @if (auth()->user()->country && isset(config('countries')[auth()->user()->country]))
                            <img src="/flags/4x3/{{ strtolower(auth()->user()->country) }}.svg" alt="" class="h-4 w-6 rounded-sm object-cover">
                            {{ config('countries')[auth()->user()->country] }}
                        @else
                            Not set
                        @endif
                    </dd>
                </div>
            </dl>
            <div class="mt-4">
                <x-ui.button href="{{ route('settings') }}" variant="secondary" class="sm:w-auto">
                    Edit settings
                </x-ui.button>
            </div>
        </section>

        @if (auth()->user()->role === \App\Enums\Role::Learner)
            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Want to publish?</h2>
                <p class="mt-2 text-sm text-muted">
                    Approved Mentors publish Builds, Courses, Playlists and Paths. Apply when you are ready.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('mentor.apply') }}" variant="secondary" class="sm:w-auto">
                        Apply to be a Mentor
                    </x-ui.button>
                </div>
            </section>
        @endif

        @can('access-admin')
            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Admin</h2>
                <p class="mt-2 text-sm text-muted">
                    Review Mentor applications, edit platform settings and inspect the audit log.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('admin.dashboard') }}" variant="secondary" class="sm:w-auto">
                        Open admin
                    </x-ui.button>
                </div>
            </section>
        @endcan
    </div>
</div>
