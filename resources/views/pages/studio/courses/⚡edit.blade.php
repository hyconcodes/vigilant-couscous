<?php

use App\Actions\Content\DeleteCourse;
use App\Actions\Content\PublishCourse;
use App\Actions\Content\SaveCourseDraft;
use App\Actions\Content\UnpublishCourse;
use App\Actions\Content\UpdatePrices;
use App\Enums\AccessType;
use App\Enums\Currency;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Course;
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

    public Course $course;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $intro = '';

    public string $level = 'beginner';

    public int $topicId = 0;

    public string $access = 'free';

    public string $status = 'draft';

    public bool $slugLocked = false;

    public ?string $coverPath = null;

    public $cover = null;

    /** @var array<int, int> */
    public array $buildIds = [];

    /** @var array<string, string> */
    public array $prices = ['NGN' => '', 'USD' => ''];

    public string $saveState = 'saved';

    public string $priceError = '';

    /** @var array<int, string> */
    public array $checklist = [];

    public string $statusMessage = '';

    public function mount(Course $course): void
    {
        Gate::authorize('update', $course);

        $this->course = $course->load('items');
        $this->title = $course->title;
        $this->slug = $course->slug;
        $this->summary = $course->summary;
        $this->intro = $course->intro ?? '';
        $this->level = $course->level->value;
        $this->topicId = $course->topic_id;
        $this->access = $course->access->value;
        $this->status = $course->status->value;
        $this->slugLocked = $course->isPublished();
        $this->coverPath = $course->cover_path;
        $this->buildIds = $course->items->sortBy('position')->pluck('build_id')->map(fn ($id) => (int) $id)->values()->all();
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

    #[Computed]
    public function selectedBuilds()
    {
        $builds = Build::query()->with('owner', 'topic')->whereIn('id', $this->buildIds)->get()->keyBy('id');

        return collect($this->buildIds)
            ->map(fn (int $id) => $builds->get($id))
            ->filter()
            ->values();
    }

    #[Computed]
    public function availableBuilds()
    {
        return Build::query()
            ->published()
            ->with('owner', 'topic')
            ->when($this->buildIds !== [], fn ($query) => $query->whereNotIn('id', $this->buildIds))
            ->orderBy('title')
            ->limit(25)
            ->get();
    }

    public function updated(string $name): void
    {
        $fields = ['title', 'slug', 'summary', 'intro', 'level', 'topicId', 'access'];

        if (in_array($name, $fields, true) || str_starts_with($name, 'prices.')) {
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
            $path = $this->cover->store('covers/courses/'.$this->course->id, 'r2');
        } catch (\Throwable) {
            $path = false;
        }

        if (! $path) {
            $this->addError('cover', 'Upload failed. Check the Cloudflare R2 configuration.');

            return;
        }

        if ($this->coverPath) {
            try {
                Storage::disk('r2')->delete($this->coverPath);
            } catch (\Throwable) {
                // The new cover is saved; a leftover file is harmless.
            }
        }

        $this->coverPath = $path;
        $this->cover = null;
        $this->saveDraft();
    }

    public function addBuild(int $buildId): void
    {
        if (! Build::query()->published()->whereKey($buildId)->exists()) {
            return;
        }

        if (! in_array($buildId, $this->buildIds, true)) {
            $this->buildIds[] = $buildId;
            $this->saveDraft();
            unset($this->availableBuilds, $this->selectedBuilds);
        }
    }

    public function removeBuild(int $buildId): void
    {
        $this->buildIds = array_values(array_filter($this->buildIds, fn (int $id) => $id !== $buildId));
        $this->saveDraft();
        unset($this->availableBuilds, $this->selectedBuilds);
    }

    public function reorderBuilds(string $id, int $position): void
    {
        $buildId = (int) $id;
        $index = array_search($buildId, $this->buildIds, true);

        if ($index === false) {
            return;
        }

        $moved = $this->buildIds[$index];
        array_splice($this->buildIds, $index, 1);
        array_splice($this->buildIds, $position, 0, [$moved]);

        $this->saveDraft();
        unset($this->selectedBuilds);
    }

    public function saveDraft(): void
    {
        $this->saveState = 'saving';

        try {
            $course = app(SaveCourseDraft::class)->handle($this->course, $this->courseData(), $this->buildIds);

            $this->course = $course;
            $this->slug = $course->slug;
            $this->status = $course->status->value;
            $this->persistPrices();
            $this->saveState = 'saved';
        } catch (\Throwable $exception) {
            $this->saveState = 'error';
            report($exception);
        }
    }

    public function publish(): void
    {
        Gate::authorize('publish', $this->course);

        $this->saveDraft();
        $this->course = $this->course->refresh()->load('items');

        try {
            $this->course = app(PublishCourse::class)->handle($this->course);
            $this->status = $this->course->status->value;
            $this->slugLocked = true;
            $this->checklist = [];
            $this->statusMessage = 'Published. The Course is now visible on its public page.';
        } catch (ValidationException $exception) {
            $this->checklist = $exception->errors()['checklist'] ?? ['Fix the checklist before publishing.'];
            $this->statusMessage = '';
        }
    }

    public function unpublish(): void
    {
        Gate::authorize('unpublish', $this->course);

        $this->course = app(UnpublishCourse::class)->handle($this->course);
        $this->status = $this->course->status->value;
        $this->statusMessage = 'Unpublished.';
    }

    public function deleteCourse(): void
    {
        Gate::authorize('delete', $this->course);

        app(DeleteCourse::class)->handle($this->course);

        $this->redirect(route('studio.dashboard'), navigate: true);
    }

    /**
     * @return array<string, mixed>
     */
    private function courseData(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'intro' => $this->intro,
            'level' => $this->level,
            'topic_id' => $this->topicId,
            'access' => $this->access,
            'cover_path' => $this->coverPath,
        ];
    }

    private function priceValue(Currency $currency): string
    {
        $price = $this->course->priceFor($currency);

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

                app(UpdatePrices::class)->handle($this->course, $values);
            } else {
                app(UpdatePrices::class)->handle($this->course, []);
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
                <span class="text-xs text-muted">
                    {{ $saveState === 'saving' ? 'Saving…' : ($saveState === 'saved' ? 'Saved' : 'Save failed') }}
                </span>
            </div>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-tight">{{ $title ?: 'Untitled Course' }}</h1>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($status === 'published')
                <x-ui.button href="{{ route('courses.show', $course) }}" wire:navigate variant="secondary" class="w-auto">
                    View public page
                </x-ui.button>
                <x-ui.button type="button" wire:click="unpublish" variant="secondary" class="w-auto">Unpublish</x-ui.button>
            @else
                <x-ui.button type="button" wire:click="publish" class="w-auto">Publish</x-ui.button>
            @endif
        </div>
    </div>

    @if ($statusMessage !== '')
        <x-ui.alert tone="success" class="mt-4">{{ $statusMessage }}</x-ui.alert>
    @endif

    @if ($checklist !== [])
        <x-ui.alert tone="danger" class="mt-4">
            <p class="font-semibold">Fix these before publishing:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($checklist as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($saveState === 'error')
        <x-ui.alert tone="danger" class="mt-4">The last autosave failed. Check the logs, then edit a field to retry.</x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.55fr_1fr]">
        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Course details</h2>

                <div class="mt-4 space-y-4">
                    <x-ui.field name="title" label="Title" wire:model.live.debounce.800ms="title" required />
                    <x-ui.field
                        name="slug"
                        label="Slug"
                        wire:model.live.debounce.800ms="slug"
                        help="{{ $slugLocked ? 'The slug is locked after publishing.' : 'Used in the public URL.' }}"
                        :disabled="$slugLocked"
                    />
                    <x-ui.textarea name="summary" label="Summary" wire:model.live.debounce.800ms="summary" rows="3" required />
                    <x-ui.textarea name="intro" label="Intro" wire:model.live.debounce.800ms="intro" rows="5" help="Markdown. Raw HTML is stripped." />

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="level" class="block text-sm font-medium text-fg">Level</label>
                            <select id="level" wire:model.live="level" class="field mt-1.5">
                                @foreach (Level::cases() as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                            <select id="topicId" wire:model.live="topicId" class="field mt-1.5">
                                @foreach ($this->topics as $topic)
                                    <option value="{{ $topic->id }}">{{ $topic->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <span class="block text-sm font-medium text-fg">Access</span>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach (AccessType::cases() as $option)
                                <label @class(['flex cursor-pointer items-center gap-2 rounded-control border p-3', 'border-brand-600 bg-brand-50' => $access === $option->value, 'border-edge bg-canvas' => $access !== $option->value])>
                                    <input type="radio" wire:model.live="access" value="{{ $option->value }}" class="size-4 text-brand-fg focus:ring-brand-600">
                                    <span class="text-sm font-semibold">{{ $option->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($access === 'paid')
                        <div class="rounded-control border border-line p-3">
                            <p class="text-sm font-semibold">Prices</p>
                            <p class="mt-1 text-xs text-muted">Major units. Stored as integer minor units.</p>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach (Currency::cases() as $currency)
                                    <div>
                                        <label for="price_{{ $currency->value }}" class="block text-sm font-medium text-fg">
                                            {{ $currency->value }} ({{ $currency->symbol() }})
                                        </label>
                                        <input
                                            id="price_{{ $currency->value }}"
                                            type="text"
                                            inputmode="decimal"
                                            wire:model.live.debounce.800ms="prices.{{ $currency->value }}"
                                            class="field mt-1.5"
                                            placeholder="{{ $currency === Currency::Ngn ? '12500' : '15.00' }}"
                                        >
                                    </div>
                                @endforeach
                            </div>

                            @if ($priceError !== '')
                                <p class="mt-2 text-xs font-medium text-danger-ink">{{ $priceError }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

            <section class="card p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Builds in this Course</h2>
                        <p class="text-sm text-muted">Drag to reorder. Only published Builds can be added.</p>
                    </div>
                </div>

                @if ($this->selectedBuilds->isEmpty())
                    <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">No Builds yet. Add one below.</p>
                @else
                    <ul class="mt-4 space-y-2" wire:sort="reorderBuilds">
                        @foreach ($this->selectedBuilds as $item)
                            <li wire:key="course-build-{{ $item->id }}" wire:sort:item="{{ $item->id }}" class="flex items-center gap-3 rounded-control border border-line bg-canvas p-3">
                                <span wire:sort:handle class="cursor-grab text-subtle" aria-label="Drag to reorder">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">{{ $item->title }}</p>
                                    <p class="text-xs text-muted">{{ $item->owner?->name }} · {{ $item->topic?->name }}</p>
                                </div>

                                <x-ui.access-badge :item="$item" />

                                <button type="button" wire:click="removeBuild({{ $item->id }})" class="icon-btn" aria-label="Remove Build">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke-linecap="round"/></svg>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($this->availableBuilds->isNotEmpty())
                    <div class="mt-4">
                        <p class="text-sm font-semibold">Add a Build</p>
                        <div class="mt-2 space-y-2">
                            @foreach ($this->availableBuilds as $item)
                                <button
                                    type="button"
                                    wire:click="addBuild({{ $item->id }})"
                                    wire:key="add-build-{{ $item->id }}"
                                    class="flex w-full items-center gap-3 rounded-control border border-edge bg-canvas p-3 text-left transition hover:border-brand-fg"
                                >
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold">{{ $item->title }}</span>
                                        <span class="block text-xs text-muted">{{ $item->owner?->name }} · {{ $item->topic?->name }}</span>
                                    </span>
                                    <x-ui.access-badge :item="$item" />
                                    <span class="text-sm font-medium text-brand-fg">Add</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Cover</h2>
                <p class="mt-1 text-sm text-muted">16:9 image on Cloudflare R2.</p>

                <div class="mt-3">
                    @if ($cover)
                        <img src="{{ $cover->temporaryUrl() }}" alt="New cover preview" class="aspect-video w-full rounded-card object-cover">
                    @elseif ($course->coverUrl())
                        <img src="{{ $course->coverUrl() }}" alt="{{ $title }}" class="aspect-video w-full rounded-card object-cover">
                    @else
                        <x-ui.cover :topic="$course->topic" :alt="$title" />
                    @endif
                </div>

                <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg">
                @error('cover')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Publish checklist</h2>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li class="flex items-start gap-2"><span class="mt-1 size-1.5 rounded-full bg-brand-600"></span> Title, summary, level and topic</li>
                    <li class="flex items-start gap-2"><span class="mt-1 size-1.5 rounded-full bg-brand-600"></span> At least one published Build</li>
                    <li class="flex items-start gap-2"><span class="mt-1 size-1.5 rounded-full bg-brand-600"></span> Paid Courses have a price</li>
                </ul>
            </section>

            <section class="card border border-danger-soft p-5">
                <h2 class="text-lg font-bold">Danger zone</h2>
                <p class="mt-1 text-sm text-muted">Deleting a Course soft-deletes it.</p>
                <button type="button" wire:click="deleteCourse" wire:confirm="Delete this Course? This cannot be undone from the UI." class="mt-3 text-sm font-medium text-danger-ink hover:underline">
                    Delete Course
                </button>
            </section>
        </aside>
    </div>
</div>
