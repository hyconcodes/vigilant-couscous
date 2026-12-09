<?php

use App\Models\User;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public function mount(User $user): void
    {
        $this->user = $user->load('profile');

        $description = $this->user->profile?->headline
            ?: 'Learner-documented Showcases by '.$this->user->name.' on Praxcamp.';

        View::share([
            'pageTitle' => $this->user->name.' (@'.$this->user->username.'): Praxcamp',
            'pageDescription' => Str::limit($description, 160),
            'ogTitle' => $this->user->name.' on Praxcamp',
            'ogDescription' => Str::limit($description, 160),
        ]);
    }

    #[Computed]
    public function profile()
    {
        return $this->user->profile;
    }

    #[Computed]
    public function showcases()
    {
        $isOwner = auth()->check()
            && (auth()->id() === $this->user->id || auth()->user()->isSuperadmin());

        return $this->user->showcases()
            ->with('build.topic')
            ->when(
                $isOwner,
                fn ($query) => $query->published(),
                fn ($query) => $query->publiclyListed(),
            )
            ->latest('published_at')
            ->get();
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <x-ui.avatar :user="$user" size="size-20" />

            <div class="space-y-1">
                <span class="chip">Portfolio</span>
                <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">{{ $user->name }}</h1>
                <p class="text-sm font-medium text-muted">&#64;{{ $user->username }}</p>
                @if ($this->profile?->headline)
                    <p class="max-w-2xl text-base text-fg">{{ $this->profile->headline }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <livewire:follow-button :user="$user" :key="'follow-'.$user->id" />

            @auth
                @if (auth()->id() === $user->id)
                    <x-ui.button href="{{ route('me') }}" wire:navigate variant="secondary" class="w-auto">My learning</x-ui.button>
                @endif
            @endauth
        </div>
    </div>

    @if ($this->profile?->bio)
        <p class="mt-6 max-w-3xl text-muted">{{ $this->profile->bio }}</p>
    @endif

    @if (! empty($this->profile?->links))
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($this->profile->links as $link)
                @if (! empty($link['url']))
                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="chip hover:text-fg">
                        {{ $link['label'] ?? $link['url'] }}
                    </a>
                @endif
            @endforeach
        </div>
    @endif

    <section class="mt-10">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Showcases</h2>
                <p class="text-sm text-muted tabular-nums">
                    {{ $this->showcases->count() }} {{ Str::plural('Showcase', $this->showcases->count()) }}
                </p>
            </div>
        </div>

        @if ($this->showcases->isEmpty())
            <div class="card mt-4 p-8 text-center">
                <h3 class="text-lg font-bold">No Showcases yet</h3>
                <p class="mt-1 text-sm text-muted">
                    @if (auth()->check() && auth()->id() === $user->id)
                        Finish a Build, then publish a Showcase to start your Portfolio.
                    @else
                        {{ $user->name }} has not published a public Showcase yet.
                    @endif
                </p>
                @if (auth()->check() && auth()->id() === $user->id)
                    <div class="mt-4">
                        <x-ui.button href="{{ route('me') }}" wire:navigate class="mx-auto md:w-auto">Go to My learning</x-ui.button>
                    </div>
                @endif
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->showcases as $showcase)
                    <a
                        href="{{ route('portfolio.showcase', ['user' => $user->username, 'showcase' => $showcase]) }}"
                        wire:navigate
                        wire:key="showcase-{{ $showcase->id }}"
                        class="card overflow-hidden transition hover:shadow-lift"
                    >
                        <x-ui.cover :path="$showcase->build?->cover_path" :topic="$showcase->build?->topic" :alt="$showcase->title" class="rounded-none" />

                        <div class="space-y-3 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="chip">{{ $showcase->build?->topic?->name ?? 'Build' }}</span>
                                @if (auth()->check() && auth()->id() === $user->id && $showcase->visibility)
                                    <x-ui.badge :tone="$showcase->visibility->value === 'public' ? 'free' : 'locked'">
                                        {{ $showcase->visibility->label() }}
                                    </x-ui.badge>
                                @endif
                            </div>

                            <div>
                                <h3 class="line-clamp-2 font-bold">{{ $showcase->title }}</h3>
                                <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $showcase->summary_final }}</p>
                            </div>

                            @if (! empty($showcase->skills))
                                <div class="flex flex-wrap gap-1">
                                    @foreach (array_slice($showcase->skills, 0, 4) as $skill)
                                        <span class="chip">{{ $skill }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <p class="text-xs text-muted">
                                {{ $showcase->build?->title }}
                                @if ($showcase->published_at) · {{ $showcase->published_at->format('M Y') }} @endif
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
