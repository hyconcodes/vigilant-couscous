<?php

use App\Actions\Content\DeletePath;
use App\Actions\Content\PublishPath;
use App\Actions\Content\SavePathDraft;
use App\Actions\Content\UnpublishPath;
use App\Actions\Content\UpdatePrices;
use App\Enums\AccessType;
use App\Enums\Currency;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Topic;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Path $path;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $goal = '';

    public int $topicId = 0;

    public string $level = 'beginner';

    public string $access = 'free';

    public string $status = 'draft';

    public bool $slugLocked = false;

    public ?string $coverPath = null;

    public $cover = null;

    /**
     * @var array<int, array{id: int|null, title: string, description: string, addBuildId: int, addCourseId: int, addPlaylistId: int, items: array<int, array{type: string, id: int, title: string, why: string}>}>
     */
    public array $phases = [];

    /** @var array<string, string> */
    public array $prices = ['NGN' => '', 'USD' => ''];

    public string $saveState = 'saved';

    public string $priceError = '';

    /** @var array<int, string> */
    public array $checklist = [];

    public function mount(Path $path): void
    {
        Gate::authorize('update', $path);

        $this->path = $path->load('phases.items.itemable');
        $this->title = $path->title;
        $this->slug = $path->slug;
        $this->summary = $path->summary;
        $this->goal = $path->goal;
        $this->topicId = (int) $path->topic_id;
        $this->level = $path->level?->value ?? Level::Beginner->value;
        $this->access = $path->access->value;
        $this->status = $path->status->value;
        $this->slugLocked = $path->isPublished();
        $this->coverPath = $path->cover_path;
        $this->phases = $path->phases->map(fn ($phase): array => [
            'id' => $phase->id,
            'title' => $phase->title,
            'description' => $phase->description ?? '',
            'addBuildId' => 0,
            'addCourseId' => 0,
            'addPlaylistId' => 0,
            'items' => $phase->items->map(fn ($item): array => [
                'type' => match ($item->itemable_type) {
                    Build::class => 'build',
                    Course::class => 'course',
                    Playlist::class => 'playlist',
                    default => 'build',
                },
                'id' => (int) $item->itemable_id,
                'title' => $item->itemable?->title ?? 'Item unavailable',
                'why' => $item->why ?? '',
            ])->all(),
        ])->all();

        $this->prices = [
            Currency::Ngn->value => $this->priceValue(Currency::Ngn),
            Currency::Usd->value => $this->priceValue(Currency::Usd),
        ];
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    /**
     * @return array<int, array<string, string>>
     */
    #[Computed]
    public function availableBuilds()
    {
        $selected = $this->selectedIds('build');

        return Build::query()->published()->with('topic')->whereNotIn('id', $selected)->orderBy('title')->get();
    }

    /**
     * @return array<int, array<string, string>>
     */
    #[Computed]
    public function availableCourses()
    {
        $selected = $this->selectedIds('course');

        return Course::query()->published()->whereNotIn('id', $selected)->orderBy('title')->get();
    }

    /**
     * @return array<int, array<string, string>>
     */
    #[Computed]
    public function availablePlaylists()
    {
        $selected = $this->selectedIds('playlist');

        return Playlist::query()->published()->whereNotIn('id', $selected)->orderBy('title')->get();
    }

    public function updated(string $name): void
    {
        $basic = ['title', 'slug', 'summary', 'goal', 'topicId', 'level', 'access'];

        $nested = preg_match('/^phases\.\d+\.(title|description)$/', $name) === 1
            || preg_match('/^phases\.\d+\.items\.\d+\.why$/', $name) === 1;

        if (in_array($name, $basic, true) || $nested || str_starts_with($name, 'prices.')) {
            $this->saveDraft();
        }
    }

    public function updatedCover(): void
    {
        $this->validate(['cover' => ['nullable', 'image', 'max:2048']]);

        if (! $this->cover) {
            return;
        }

        try {
            $path = $this->cover->store('covers/paths/'.$this->path->id, 'r2');
        } catch (\Throwable) {
            $path = false;
        }

        if (! $path) {
            $this->addError('cover', 'Upload failed. Check the Cloudflare R2 configuration.');
            $this->dispatch('toast', type: 'error', message: 'Cover upload failed.');

            return;
        }

        if ($this->coverPath) {
            try {
                Storage::disk('r2')->delete($this->coverPath);
            } catch (\Throwable) {
                // A leftover old cover is harmless.
            }
        }

        $this->coverPath = $path;
        $this->cover = null;
        $this->saveDraft();
    }

    public function addPhase(): void
    {
        $this->phases[] = [
            'id' => null,
            'title' => 'New phase',
            'description' => '',
            'addBuildId' => 0,
            'addCourseId' => 0,
            'addPlaylistId' => 0,
            'items' => [],
        ];

        $this->saveDraft();
    }

    public function removePhase(int $index): void
    {
        if (! isset($this->phases[$index])) {
            return;
        }

        unset($this->phases[$index]);
        $this->phases = array_values($this->phases);

        $this->saveDraft();
        unset($this->availableBuilds, $this->availableCourses, $this->availablePlaylists);
    }

    public function movePhase(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (! isset($this->phases[$target])) {
            return;
        }

        [$this->phases[$index], $this->phases[$target]] = [$this->phases[$target], $this->phases[$index]];

        $this->saveDraft();
    }

    public function addBuild(int $phaseIndex): void
    {
        $id = (int) ($this->phases[$phaseIndex]['addBuildId'] ?? 0);
        $build = $id > 0 ? Build::query()->published()->find($id) : null;

        if ($build) {
            $this->appendItem($phaseIndex, 'build', $build->id, $build->title);
        }
    }

    public function addCourse(int $phaseIndex): void
    {
        $id = (int) ($this->phases[$phaseIndex]['addCourseId'] ?? 0);
        $course = $id > 0 ? Course::query()->published()->find($id) : null;

        if ($course) {
            $this->appendItem($phaseIndex, 'course', $course->id, $course->title);
        }
    }

    public function addPlaylist(int $phaseIndex): void
    {
        $id = (int) ($this->phases[$phaseIndex]['addPlaylistId'] ?? 0);
        $playlist = $id > 0 ? Playlist::query()->published()->find($id) : null;

        if ($playlist) {
            $this->appendItem($phaseIndex, 'playlist', $playlist->id, $playlist->title);
        }
    }

    public function removeItem(int $phaseIndex, int $itemIndex): void
    {
        if (! isset($this->phases[$phaseIndex]['items'][$itemIndex])) {
            return;
        }

        unset($this->phases[$phaseIndex]['items'][$itemIndex]);
        $this->phases[$phaseIndex]['items'] = array_values($this->phases[$phaseIndex]['items']);

        $this->saveDraft();
        unset($this->availableBuilds, $this->availableCourses, $this->availablePlaylists);
    }

    public function moveItem(int $phaseIndex, int $itemIndex, int $direction): void
    {
        $items = $this->phases[$phaseIndex]['items'] ?? [];
        $target = $itemIndex + $direction;

        if (! isset($items[$target])) {
            return;
        }

        [$items[$itemIndex], $items[$target]] = [$items[$target], $items[$itemIndex]];

        $this->phases[$phaseIndex]['items'] = array_values($items);

        $this->saveDraft();
    }

    public function saveDraft(): void
    {
        $this->saveState = 'saving';

        try {
            $saved = app(SavePathDraft::class)->handle($this->path, $this->data(), $this->phaseData());

            $this->path = $saved;
            $this->slug = $saved->slug;
            $this->status = $saved->status->value;

            $savedPhases = $saved->phases->values();

            foreach ($this->phases as $index => &$phase) {
                $phase['id'] = $savedPhases[$index]->id ?? null;

                foreach ($phase['items'] as $itemIndex => &$item) {
                    $item['id'] = (int) $item['id'];
                }
            }

            unset($phase, $item);

            $this->persistPrices();
            $this->saveState = 'saved';
        } catch (\Throwable $exception) {
            $this->saveState = 'error';
            report($exception);
        }
    }

    public function publish(): void
    {
        Gate::authorize('publish', $this->path);

        $this->saveDraft();
        $this->path = $this->path->refresh()->load('phases.items');

        try {
            $this->path = app(PublishPath::class)->handle($this->path);
            $this->status = $this->path->status->value;
            $this->slugLocked = true;
            $this->checklist = [];
            $this->dispatch('toast', type: 'success', message: 'Published. The Path is now public.');
        } catch (ValidationException $exception) {
            $this->checklist = $exception->errors()['checklist'] ?? ['Fix the checklist before publishing.'];
        }
    }

    public function unpublish(): void
    {
        Gate::authorize('unpublish', $this->path);

        $this->path = app(UnpublishPath::class)->handle($this->path);
        $this->status = $this->path->status->value;
        $this->dispatch('toast', type: 'success', message: 'Unpublished.');
    }

    public function deletePath(): void
    {
        Gate::authorize('delete', $this->path);

        app(DeletePath::class)->handle($this->path);

        session()->flash('status', 'Path deleted.');
        $this->redirect(route('studio.dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'goal' => $this->goal,
            'topic_id' => $this->topicId,
            'level' => $this->level,
            'access' => $this->access,
            'cover_path' => $this->coverPath,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function phaseData(): array
    {
        return array_map(fn (array $phase): array => [
            'id' => $phase['id'] ?? null,
            'title' => $phase['title'] ?? '',
            'description' => $phase['description'] ?? null,
            'items' => array_map(fn (array $item): array => [
                'type' => $item['type'],
                'id' => (int) $item['id'],
                'why' => $item['why'] ?? null,
            ], $phase['items'] ?? []),
        ], $this->phases);
    }

    /**
     * @return array<int, int>
     */
    private function selectedIds(string $type): array
    {
        return collect($this->phases)
            ->flatMap(fn (array $phase): array => $phase['items'] ?? [])
            ->where('type', $type)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function appendItem(int $phaseIndex, string $type, int $id, string $title): void
    {
        if (! isset($this->phases[$phaseIndex])) {
            return;
        }

        foreach ($this->phases[$phaseIndex]['items'] as $item) {
            if ($item['type'] === $type && (int) $item['id'] === $id) {
                return;
            }
        }

        $this->phases[$phaseIndex]['items'][] = [
            'type' => $type,
            'id' => $id,
            'title' => $title,
            'why' => '',
        ];

        $this->phases[$phaseIndex]['addBuildId'] = 0;
        $this->phases[$phaseIndex]['addCourseId'] = 0;
        $this->phases[$phaseIndex]['addPlaylistId'] = 0;

        $this->saveDraft();
        unset($this->availableBuilds, $this->availableCourses, $this->availablePlaylists);
    }

    private function priceValue(Currency $currency): string
    {
        $price = $this->path->priceFor($currency);

        return $price ? MoneyFormatter::toMajor($price->amount_minor, $currency) : '';
    }

    private function persistPrices(): void
    {
        $this->priceError = '';

        try {
            if ($this->access === AccessType::Paid->value) {
                $values = [];

                foreach (Currency::cases() as $currency) {
                    $input = trim((string) ($this->prices[$currency->value] ?? ''));
                    $values[$currency->value] = $input === ''
                        ? null
                        : MoneyFormatter::toMinor($input, $currency);
                }

                app(UpdatePrices::class)->handle($this->path, $values);
            } else {
                app(UpdatePrices::class)->handle($this->path, []);
            }
        } catch (\InvalidArgumentException $exception) {
            $this->priceError = $exception->getMessage();
        }
    }
};
?>

<div class="mx-auto max-w-[1280px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('studio.dashboard') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Studio</a>
                <span class="text-subtle">/</span>
                <x-ui.status-badge :status="$status" />
                <span class="text-xs text-muted">{{ $saveState === 'saving' ? 'Saving…' : ($saveState === 'saved' ? 'Saved' : 'Save failed') }}</span>
            </div>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-[-0.01em]">{{ $title ?: 'Untitled Path' }}</h1>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($status === 'published')
                <x-ui.button href="{{ route('paths.show', $path) }}" wire:navigate variant="secondary" class="w-auto">View public page</x-ui.button>
                <x-ui.button type="button" wire:click="unpublish" variant="secondary" class="w-auto">Unpublish</x-ui.button>
            @else
                <x-ui.button type="button" wire:click="publish" class="w-auto">Publish</x-ui.button>
            @endif
        </div>
    </div>

    @if ($checklist !== [])
        <x-ui.alert tone="danger" class="mt-4">
            <p class="font-semibold">Fix these before publishing:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($checklist as $item) <li>{{ $item }}</li> @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($saveState === 'error')
        <x-ui.alert tone="danger" class="mt-4">The last autosave failed. Check the logs, then edit a field to retry.</x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.55fr_1fr]">
        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Path details</h2>
                <div class="mt-4 space-y-4">
                    <x-ui.field name="title" label="Title" wire:model.live.debounce.800ms="title" required />
                    <x-ui.field name="slug" label="Slug" wire:model.live.debounce.800ms="slug" help="{{ $slugLocked ? 'The slug is locked after publishing.' : 'Used in the public URL.' }}" :disabled="$slugLocked" />
                    <x-ui.textarea name="summary" label="Summary" wire:model.live.debounce.800ms="summary" rows="3" required />
                    <x-ui.textarea name="goal" label="Goal" wire:model.live.debounce.800ms="goal" rows="3" required help="What will the learner be able to do at the end?" />

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                            <select id="topicId" wire:model.live="topicId" class="field mt-1.5">
                                <option value="0">Choose a topic</option>
                                @foreach ($this->topics as $topic) <option value="{{ $topic->id }}">{{ $topic->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="level" class="block text-sm font-medium text-fg">Level</label>
                            <select id="level" wire:model.live="level" class="field mt-1.5">
                                @foreach (Level::cases() as $option) <option value="{{ $option->value }}">{{ $option->label() }}</option> @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <span class="block text-sm font-medium text-fg">Access</span>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach (AccessType::cases() as $option)
                                <label @class(['flex cursor-pointer items-center gap-2 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $access === $option->value, 'border-edge bg-canvas' => $access !== $option->value])>
                                    <input type="radio" wire:model.live="access" value="{{ $option->value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                                    <span class="text-sm font-semibold">{{ $option->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Phases</h2>
                        <p class="text-sm text-muted">Order published Builds, Courses and Playlists into phases.</p>
                    </div>
                    <x-ui.button type="button" wire:click="addPhase" variant="secondary" class="w-auto">Add phase</x-ui.button>
                </div>

                @if ($phases === [])
                    <div class="card p-8 text-center">
                        <h3 class="text-lg font-bold">No phases yet</h3>
                        <p class="mt-1 text-sm text-muted">Add a phase, then fill it with content.</p>
                    </div>
                @endif

                @foreach ($phases as $phaseIndex => $phase)
                    <article class="card p-5" wire:key="phase-{{ $phase['id'] ?? 'new-'.$phaseIndex }}">
                        <div class="flex items-center gap-2">
                            <span class="chip">Phase {{ $phaseIndex + 1 }}</span>
                            <div class="ml-auto flex items-center gap-1">
                                <button type="button" wire:click="movePhase({{ $phaseIndex }}, -1)" class="icon-btn" aria-label="Move phase up" @disabled($phaseIndex === 0)>↑</button>
                                <button type="button" wire:click="movePhase({{ $phaseIndex }}, 1)" class="icon-btn" aria-label="Move phase down" @disabled($phaseIndex === count($phases) - 1)>↓</button>
                                <button type="button" wire:click="removePhase({{ $phaseIndex }})" wire:confirm="Remove this phase and its items?" class="icon-btn" aria-label="Remove phase">×</button>
                            </div>
                        </div>

                        <div class="mt-3 space-y-3">
                            <x-ui.field name="phases.{{ $phaseIndex }}.title" label="Phase title" wire:model.live.debounce.800ms="phases.{{ $phaseIndex }}.title" required />
                            <x-ui.textarea name="phases.{{ $phaseIndex }}.description" label="Description" wire:model.live.debounce.800ms="phases.{{ $phaseIndex }}.description" rows="2" />
                        </div>

                        <div class="mt-4 space-y-2">
                            @if ($phase['items'] === [])
                                <p class="rounded-control bg-chip px-4 py-3 text-sm text-muted">No items in this phase yet.</p>
                            @endif

                            @foreach ($phase['items'] as $itemIndex => $item)
                                <div class="rounded-control border border-line bg-canvas p-3" wire:key="item-{{ $phaseIndex }}-{{ $item['type'] }}-{{ $item['id'] }}">
                                    <div class="flex items-center gap-2">
                                        <span class="chip">{{ ucfirst($item['type']) }}</span>
                                        <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $item['title'] }}</span>
                                        <button type="button" wire:click="moveItem({{ $phaseIndex }}, {{ $itemIndex }}, -1)" class="icon-btn" aria-label="Move item up" @disabled($itemIndex === 0)>↑</button>
                                        <button type="button" wire:click="moveItem({{ $phaseIndex }}, {{ $itemIndex }}, 1)" class="icon-btn" aria-label="Move item down" @disabled($itemIndex === count($phase['items']) - 1)>↓</button>
                                        <button type="button" wire:click="removeItem({{ $phaseIndex }}, {{ $itemIndex }})" class="icon-btn" aria-label="Remove item">×</button>
                                    </div>
                                    <input type="text" wire:model.live.debounce.800ms="phases.{{ $phaseIndex }}.items.{{ $itemIndex }}.why" class="field mt-2" placeholder="Why this item is here">
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 grid gap-2 sm:grid-cols-3">
                            <div class="flex gap-2">
                                <select wire:model="phases.{{ $phaseIndex }}.addBuildId" class="field">
                                    <option value="0">Add a Build</option>
                                    @foreach ($this->availableBuilds as $build) <option value="{{ $build->id }}">{{ $build->title }}</option> @endforeach
                                </select>
                                <x-ui.button type="button" wire:click="addBuild({{ $phaseIndex }})" variant="secondary" class="w-auto">Add</x-ui.button>
                            </div>
                            <div class="flex gap-2">
                                <select wire:model="phases.{{ $phaseIndex }}.addCourseId" class="field">
                                    <option value="0">Add a Course</option>
                                    @foreach ($this->availableCourses as $course) <option value="{{ $course->id }}">{{ $course->title }}</option> @endforeach
                                </select>
                                <x-ui.button type="button" wire:click="addCourse({{ $phaseIndex }})" variant="secondary" class="w-auto">Add</x-ui.button>
                            </div>
                            <div class="flex gap-2">
                                <select wire:model="phases.{{ $phaseIndex }}.addPlaylistId" class="field">
                                    <option value="0">Add a Playlist</option>
                                    @foreach ($this->availablePlaylists as $playlist) <option value="{{ $playlist->id }}">{{ $playlist->title }}</option> @endforeach
                                </select>
                                <x-ui.button type="button" wire:click="addPlaylist({{ $phaseIndex }})" variant="secondary" class="w-auto">Add</x-ui.button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Cover</h2>
                <div class="mt-3">
                    @if ($cover)
                        <img src="{{ $cover->temporaryUrl() }}" alt="New cover preview" class="aspect-video w-full rounded-card object-cover">
                    @elseif ($path->coverUrl())
                        <img src="{{ $path->coverUrl() }}" alt="{{ $title }}" class="aspect-video w-full rounded-card object-cover">
                    @else
                        <x-ui.cover :topic="$path->topic" :alt="$title" />
                    @endif
                </div>
                <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg">
                @error('cover') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            </section>

            @if ($access === 'paid')
                <section class="card p-5">
                    <h2 class="text-lg font-bold">Prices</h2>
                    <p class="mt-1 text-sm text-muted">Major units. Stored as integer minor units.</p>
                    <div class="mt-3 grid gap-3">
                        @foreach (Currency::cases() as $currency)
                            <div>
                                <label for="price_{{ $currency->value }}" class="block text-sm font-medium text-fg">{{ $currency->value }} ({{ $currency->symbol() }})</label>
                                <input id="price_{{ $currency->value }}" type="text" inputmode="decimal" wire:model.live.debounce.800ms="prices.{{ $currency->value }}" class="field mt-1.5" placeholder="{{ $currency === Currency::Ngn ? '12500' : '15.00' }}">
                            </div>
                        @endforeach
                    </div>
                    @if ($priceError !== '') <p class="mt-2 text-xs font-medium text-danger-ink">{{ $priceError }}</p> @endif
                </section>
            @endif

            <section class="card p-5">
                <h2 class="text-lg font-bold">Publish checklist</h2>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li>Title, summary and goal</li>
                    <li>At least one phase with a published item</li>
                    <li>Paid Paths have a price</li>
                </ul>
            </section>

            <section class="card border border-danger-soft p-5">
                <h2 class="text-lg font-bold">Danger zone</h2>
                <button type="button" wire:click="deletePath" wire:confirm="Delete this Path?" class="mt-3 text-sm font-medium text-danger-ink hover:underline">Delete Path</button>
            </section>
        </aside>
    </div>
</div>
