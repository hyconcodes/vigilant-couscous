<?php

use App\Models\Showcase;
use App\Models\User;
use App\Support\Assets\AssetUrl;
use App\Support\Content\MarkdownRenderer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public Showcase $showcase;

    public function mount(User $user, Showcase $showcase): void
    {
        abort_unless($showcase->user_id === $user->id, 404);
        abort_unless($showcase->isVisibleTo(auth()->user()), 404);

        $this->user = $user->load('profile');
        $this->showcase = $showcase->load('build.topic');

        $description = Str::limit(strip_tags((string) $showcase->summary_final), 160);

        View::share([
            'pageTitle' => $showcase->title.' — '.$user->name,
            'pageDescription' => $description !== '' ? $description : 'A learner-documented Showcase by '.$user->name.'.',
            'ogTitle' => $showcase->title,
            'ogDescription' => $description,
            'ogType' => 'article',
            'ogImage' => $this->coverImageUrl(),
            'ogUrl' => route('portfolio.showcase', ['user' => $user->username, 'showcase' => $showcase]),
        ]);
    }

    public function isOwner(): bool
    {
        return auth()->check() && (auth()->id() === $this->user->id || auth()->user()->isSuperadmin());
    }

    public function coverImageUrl(): ?string
    {
        $firstScreenshot = $this->showcase->screenshots[0] ?? null;

        return AssetUrl::url($firstScreenshot) ?? AssetUrl::url($this->showcase->build?->cover_path);
    }
};
?>

<div class="mx-auto max-w-[1000px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('portfolio.show', $user->username) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
            &#64;{{ $user->username }}
        </a>
        <span class="text-subtle">/</span>
        <span class="chip">Showcase</span>
        <x-ui.badge tone="doc">Learner-documented</x-ui.badge>
        @if ($showcase->summary_ai)
            <x-ui.badge tone="ai">AI-assisted write-up</x-ui.badge>
        @endif
        @if ($this->isOwner() && $showcase->visibility)
            <x-ui.badge :tone="$showcase->visibility->value === 'public' ? 'free' : 'locked'">{{ $showcase->visibility->label() }}</x-ui.badge>
        @endif
    </div>

    <h1 class="mt-3 text-[32px] font-bold leading-[1.12] tracking-tight md:text-[44px]">{{ $showcase->title }}</h1>

    <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-muted">
        <span class="flex items-center gap-2">
            <x-ui.avatar :user="$user" size="size-7" />
            {{ $user->name }}
        </span>
        @if ($showcase->build)
            <span aria-hidden="true">·</span>
            <a href="{{ route('builds.show', $showcase->build) }}" wire:navigate class="font-medium text-brand-fg hover:underline">
                Built from {{ $showcase->build->title }}
            </a>
        @endif
        @if ($showcase->published_at)
            <span aria-hidden="true">·</span>
            <span>{{ $showcase->published_at->format('j M Y') }}</span>
        @endif
    </div>

    @if (! empty($showcase->skills))
        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ($showcase->skills as $skill)
                <span class="chip">{{ $skill }}</span>
            @endforeach
        </div>
    @endif

    @if ($showcase->summary_final)
        <section class="lesson mt-8">
            {!! MarkdownRenderer::toHtml($showcase->summary_final) !!}
        </section>
    @endif

    @if ($showcase->challenges)
        <section class="mt-8">
            <h2 class="text-xl font-bold">Challenges and how I solved them</h2>
            <div class="lesson mt-3">
                {!! MarkdownRenderer::toHtml($showcase->challenges) !!}
            </div>
        </section>
    @endif

    @if (! empty($showcase->evidence_links))
        <section class="mt-8">
            <h2 class="text-xl font-bold">Evidence</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($showcase->evidence_links as $link)
                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="chip hover:text-fg">
                        {{ $link['label'] ?? $link['url'] }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if (! empty($showcase->screenshots))
        <section class="mt-8">
            <h2 class="text-xl font-bold">Screenshots</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach ($showcase->screenshots as $index => $path)
                    @php($url = AssetUrl::url($path))
                    @if ($url)
                        <img
                            src="{{ $url }}"
                            alt="Screenshot {{ $index + 1 }} from {{ $showcase->title }}"
                            class="w-full rounded-card border border-line object-cover"
                            loading="lazy"
                        >
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-10">
        <livewire:showcase-comments :showcase="$showcase" :key="'showcase-comments-'.$showcase->id" />
    </section>

    @if ($this->isOwner())
        <div class="mt-10 flex flex-wrap gap-2 border-t border-line pt-6">
            <x-ui.button href="{{ route('showcases.edit', $showcase->build) }}" wire:navigate variant="secondary" class="w-auto">
                Edit Showcase
            </x-ui.button>
            <x-ui.button href="{{ route('portfolio.show', $user->username) }}" wire:navigate variant="secondary" class="w-auto">
                View Portfolio
            </x-ui.button>
        </div>
    @endif
</div>
