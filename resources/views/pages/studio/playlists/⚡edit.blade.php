<?php

use App\Actions\Content\DeletePlaylist;
use App\Actions\Content\PublishPlaylist;
use App\Actions\Content\SavePlaylistDraft;
use App\Actions\Content\UnpublishPlaylist;
use App\Actions\Content\UpdatePrices;
use App\Enums\AccessType;
use App\Enums\Currency;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Course;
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

    public Playlist $playlist;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $description = '';

    public int $topicId = 0;

    public string $level = 'beginner';

    public string $access = 'free';

    public string $status = 'draft';

    public bool $slugLocked = false;

    public ?string $coverPath = null;

    public $cover = null;

    /** @var array<int, array{type: string, id: int, title: string, note: string}> */
    public array $selectedItems = [];

    /** @var array<string, string> */
    public array $prices = ['NGN' => '', 'USD' => ''];

    public string $saveState = 'saved';

    public string $priceError = '';

    /** @var array<int, string> */
    public array $checklist = [];

    public int $addBuildId = 0;

    public int $addCourseId = 0;

    public function mount(Playlist $playlist): void
    {
        Gate::authorize('update', $playlist);

        $this->playlist = $playlist->load('items.itemable');
        $this->title = $playlist->title;
        $this->slug = $playlist->slug;
        $this->summary = $playlist->summary;
        $this->description = $playlist->description ?? '';
        $this->topicId = (int) ($playlist->topic_id ?? 0);
        $this->level = $playlist->level?->value ?? Level::Beginner->value;
        $this->access = $playlist->access->value;
        $this->status = $playlist->status->value;
        $this->slugLocked = $playlist->isPublished();
        $this->coverPath = $playlist->cover_path;
        $this->selectedItems = $playlist->items->map(fn ($item): array => [
            'type' => $item->itemable_type === Build::class ? 'build' : 'course',
            'id' => (int) $item->itemable_id,
            'title' => $item->itemable?->title ?? 'Item unavailable',
            'note' => $item->note ?? '',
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

    #[Computed]
    public function availableBuilds()
    {
        $selected = collect($this->selectedItems)->where('type', 'build')->pluck('id')->all();

        return Build::query()->published()->whereNotIn('id', $selected)->orderBy('title')->get();
    }

    #[Computed]
    public function availableCourses()
    {
        $selected = collect($this->selectedItems)->where('type', 'course')->pluck('id')->all();

        return Course::query()->published()->whereNotIn('id', $selected)->orderBy('title')->get();
    }

    public function updated(string $name): void
    {
        $fields = ['title', 'slug', 'summary', 'description', 'topicId', 'level', 'access'];

        if (in_array($name, $fields, true) || str_starts_with($name, 'selectedItems.') || str_starts_with($name, 'prices.')) {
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
            $path = $this->cover->store('covers/playlists/'.$this->playlist->id, 'r2');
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

    public function addBuild(): void
    {
        if (! $this->addBuildId) {
            return;
        }

        $build = Build::query()->published()->findOrFail($this->addBuildId);

        $this->selectedItems[] = [
            'type' => 'build',
            'id' => $build->id,
            'title' => $build->title,
            'note' => '',
        ];

        $this->addBuildId = 0;
        $this->saveDraft();
        unset($this->availableBuilds);
    }

    public function addCourse(): void
    {
        if (! $this->addCourseId) {
            return;
        }

        $course = Course::query()->published()->findOrFail($this->addCourseId);

        $this->selectedItems[] = [
            'type' => 'course',
            'id' => $course->id,
            'title' => $course->title,
            'note' => '',
        ];

        $this->addCourseId = 0;
        $this->saveDraft();
        unset($this->availableCourses);
    }

    public function removeItem(int $index): void
    {
        unset($this->selectedItems[$index]);
        $this->selectedItems = array_values($this->selectedItems);
        $this->saveDraft();
        unset($this->availableBuilds, $this->availableCourses);
    }

    public function moveItem(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (! isset($this->selectedItems[$target])) {
            return;
        }

        [$this->selectedItems[$index], $this->selectedItems[$target]] = [$this->selectedItems[$target], $this->selectedItems[$index]];
        $this->saveDraft();
    }

    public function saveDraft(): void
    {
        $this->saveState = 'saving';

        try {
            $playlist = app(SavePlaylistDraft::class)->handle($this->playlist, $this->data(), $this->selectedItems);

            $this->playlist = $playlist;
            $this->slug = $playlist->slug;
            $this->status = $playlist->status->value;
            $this->persistPrices();
            $this->saveState = 'saved';
        } catch (\Throwable $exception) {
            $this->saveState = 'error';
            report($exception);
        }
    }

    public function publish(): void
    {
        Gate::authorize('publish', $this->playlist);

        $this->saveDraft();
        $this->playlist = $this->playlist->refresh()->load('items');

        try {
            $this->playlist = app(PublishPlaylist::class)->handle($this->playlist);
            $this->status = $this->playlist->status->value;
            $this->slugLocked = true;
            $this->checklist = [];
            $this->dispatch('toast', type: 'success', message: 'Published. The Playlist is now public.');
        } catch (ValidationException $exception) {
            $this->checklist = $exception->errors()['checklist'] ?? ['Fix the checklist before publishing.'];
        }
    }

    public function unpublish(): void
    {
        Gate::authorize('unpublish', $this->playlist);

        $this->playlist = app(UnpublishPlaylist::class)->handle($this->playlist);
        $this->status = $this->playlist->status->value;
        $this->dispatch('toast', type: 'success', message: 'Unpublished.');
    }

    public function deletePlaylist(): void
    {
        Gate::authorize('delete', $this->playlist);

        app(DeletePlaylist::class)->handle($this->playlist);

        session()->flash('status', 'Playlist deleted.');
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
            'description' => $this->description,
            'topic_id' => $this->topicId,
            'level' => $this->level,
            'access' => $this->access,
            'cover_path' => $this->coverPath,
        ];
    }

    private function priceValue(Currency $currency): string
    {
        $price = $this->playlist->priceFor($currency);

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

                app(UpdatePrices::class)->handle($this->playlist, $values);
            } else {
                app(UpdatePrices::class)->handle($this->playlist, []);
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
            <h1 class="mt-1 truncate text-2xl font-bold tracking-[-0.01em]">{{ $title ?: 'Untitled Playlist' }}</h1>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($status === 'published')
                <x-ui.button href="{{ route('playlists.show', $playlist) }}" wire:navigate variant="secondary" class="w-auto">View public page</x-ui.button>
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
                <h2 class="text-lg font-bold">Playlist details</h2>
                <div class="mt-4 space-y-4">
                    <x-ui.field name="title" label="Title" wire:model.live.debounce.800ms="title" required />
                    <x-ui.field name="slug" label="Slug" wire:model.live.debounce.800ms="slug" help="{{ $slugLocked ? 'The slug is locked after publishing.' : 'Used in the public URL.' }}" :disabled="$slugLocked" />
                    <x-ui.textarea name="summary" label="Summary" wire:model.live.debounce.800ms="summary" rows="3" required />
                    <x-ui.textarea name="description" label="Description" wire:model.live.debounce.800ms="description" rows="5" help="Markdown. Raw HTML is stripped." />

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                            <select id="topicId" wire:model.live="topicId" class="field mt-1.5">
                                <option value="0">No primary topic</option>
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

            <section class="card p-5">
                <h2 class="text-lg font-bold">Items</h2>
                <p class="text-sm text-muted">Only published Builds and Courses can be added.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="flex gap-2">
                        <select wire:model="addBuildId" class="field">
                            <option value="0">Add a Build</option>
                            @foreach ($this->availableBuilds as $build) <option value="{{ $build->id }}">{{ $build->title }}</option> @endforeach
                        </select>
                        <x-ui.button type="button" wire:click="addBuild" variant="secondary" class="w-auto">Add</x-ui.button>
                    </div>
                    <div class="flex gap-2">
                        <select wire:model="addCourseId" class="field">
                            <option value="0">Add a Course</option>
                            @foreach ($this->availableCourses as $course) <option value="{{ $course->id }}">{{ $course->title }}</option> @endforeach
                        </select>
                        <x-ui.button type="button" wire:click="addCourse" variant="secondary" class="w-auto">Add</x-ui.button>
                    </div>
                </div>

                @if ($selectedItems === [])
                    <p class="mt-4 rounded-control bg-chip px-4 py-3 text-sm text-muted">No items yet.</p>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($selectedItems as $index => $item)
                            <div class="rounded-control border border-line bg-canvas p-3" wire:key="playlist-item-{{ $item['type'] }}-{{ $item['id'] }}">
                                <div class="flex items-center gap-2">
                                    <span class="chip">{{ ucfirst($item['type']) }}</span>
                                    <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $item['title'] }}</span>
                                    <button type="button" wire:click="moveItem({{ $index }}, -1)" class="icon-btn" aria-label="Move up" @disabled($index === 0)>↑</button>
                                    <button type="button" wire:click="moveItem({{ $index }}, 1)" class="icon-btn" aria-label="Move down" @disabled($index === count($selectedItems) - 1)>↓</button>
                                    <button type="button" wire:click="removeItem({{ $index }})" class="icon-btn" aria-label="Remove item">×</button>
                                </div>
                                <input type="text" wire:model.live.debounce.800ms="selectedItems.{{ $index }}.note" class="field mt-2" placeholder="Optional note">
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Cover</h2>
                <div class="mt-3">
                    @if ($cover)
                        <img src="{{ $cover->temporaryUrl() }}" alt="New cover preview" class="aspect-video w-full rounded-card object-cover">
                    @elseif ($playlist->coverUrl())
                        <img src="{{ $playlist->coverUrl() }}" alt="{{ $title }}" class="aspect-video w-full rounded-card object-cover">
                    @else
                        <x-ui.cover :topic="$playlist->topic" :alt="$title" />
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
                    <li>Title and summary</li>
                    <li>At least one published Build or Course</li>
                    <li>Paid Playlists have a price</li>
                </ul>
            </section>

            <section class="card border border-danger-soft p-5">
                <h2 class="text-lg font-bold">Danger zone</h2>
                <button type="button" wire:click="deletePlaylist" wire:confirm="Delete this Playlist?" class="mt-3 text-sm font-medium text-danger-ink hover:underline">Delete Playlist</button>
            </section>
        </aside>
    </div>
</div>
