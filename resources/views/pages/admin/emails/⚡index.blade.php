<?php

use App\Enums\AdminEmailStatus;
use App\Enums\Role;
use App\Jobs\SendAdminEmail as SendAdminEmailJob;
use App\Models\AdminEmail;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $subject = '';

    public string $body = '';

    public string $search = '';

    /** @var list<int> */
    public array $selectedUserIds = [];

    /** @var list<int> */
    public array $selectedSubscriberIds = [];

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $attachments = [];

    public bool $showPreview = false;

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function users()
    {
        $term = '%'.trim($this->search).'%';

        return User::query()
            ->whereIn('role', [Role::Learner, Role::Mentor])
            ->when(trim($this->search) !== '', function ($query) use ($term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->limit(100)
            ->get();
    }

    #[Computed]
    public function subscribers()
    {
        $term = '%'.trim($this->search).'%';

        return NewsletterSubscriber::query()
            ->active()
            ->when(trim($this->search) !== '', function ($query) use ($term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('email', 'like', $term)->orWhere('name', 'like', $term);
                });
            })
            ->orderBy('email')
            ->limit(100)
            ->get();
    }

    #[Computed]
    public function selectedUsers()
    {
        return User::query()->whereIn('id', $this->selectedUserIds)->orderBy('name')->get();
    }

    #[Computed]
    public function selectedSubscribers()
    {
        return NewsletterSubscriber::query()->whereIn('id', $this->selectedSubscriberIds)->orderBy('email')->get();
    }

    #[Computed]
    public function recipientCount(): int
    {
        return $this->selectedUsers
            ->pluck('email')
            ->merge($this->selectedSubscribers->pluck('email'))
            ->map(fn (string $email): string => Str::lower($email))
            ->unique()
            ->count();
    }

    #[Computed]
    public function selectedTotal(): int
    {
        return $this->selectedUsers->count() + $this->selectedSubscribers->count();
    }

    #[Computed]
    public function shownTotal(): int
    {
        return min(6, $this->selectedUsers->count()) + min(4, $this->selectedSubscribers->count());
    }

    #[Computed]
    public function sentEmails()
    {
        return AdminEmail::query()->with('user')->latest()->limit(8)->get();
    }

    public function attachmentPreviewUrl(object $attachment): ?string
    {
        try {
            return method_exists($attachment, 'isPreviewable') && $attachment->isPreviewable()
                ? $attachment->temporaryUrl()
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function attachmentIsImage(object $attachment): bool
    {
        return str_starts_with((string) $attachment->getMimeType(), 'image/');
    }

    public function attachmentIsVideo(object $attachment): bool
    {
        return str_starts_with((string) $attachment->getMimeType(), 'video/');
    }

    public function selectAllUsers(): void
    {
        $learnerIds = User::query()
            ->where('role', Role::Learner)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $this->selectedUserIds = array_values(array_unique([...$this->selectedUserIds, ...$learnerIds]));
    }

    public function deselectAllUsers(): void
    {
        $learnerIds = User::query()->where('role', Role::Learner)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->selectedUserIds = array_values(array_diff($this->selectedUserIds, $learnerIds));
    }

    public function selectAllMentors(): void
    {
        $mentorIds = User::query()->where('role', Role::Mentor)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->selectedUserIds = array_values(array_unique([...$this->selectedUserIds, ...$mentorIds]));
    }

    public function deselectAllMentors(): void
    {
        $mentorIds = User::query()->where('role', Role::Mentor)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->selectedUserIds = array_values(array_diff($this->selectedUserIds, $mentorIds));
    }

    public function selectAllSubscribers(): void
    {
        $this->selectedSubscriberIds = NewsletterSubscriber::query()
            ->active()
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function deselectAllSubscribers(): void
    {
        $this->selectedSubscriberIds = [];
    }

    public function clearRecipients(): void
    {
        $this->selectedUserIds = [];
        $this->selectedSubscriberIds = [];
    }

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
    }

    public function send(): void
    {
        Gate::authorize('access-admin');

        $this->validate([
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:20000'],
            'attachments' => ['array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm', 'max:30720'],
        ]);

        if ($this->recipientCount === 0) {
            $this->addError('recipients', 'Choose at least one recipient.');

            return;
        }

        $recipients = $this->selectedUsers
            ->map(fn (User $user): array => ['email' => $user->email, 'name' => $user->name])
            ->merge($this->selectedSubscribers->map(fn (NewsletterSubscriber $subscriber): array => [
                'email' => $subscriber->email,
                'name' => $subscriber->name,
            ]))
            ->unique(fn (array $recipient): string => Str::lower($recipient['email']))
            ->values()
            ->all();

        $storedAttachments = [];

        foreach ($this->attachments as $file) {
            $path = $file->store('email-attachments/'.auth()->id(), 'r2');

            if (! $path) {
                foreach ($storedAttachments as $stored) {
                    Storage::disk('r2')->delete($stored['path']);
                }

                $this->addError('attachments', 'Upload failed. Check the Cloudflare R2 configuration.');

                return;
            }

            $storedAttachments[] = [
                'path' => $path,
                'name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ];
        }

        $campaign = AdminEmail::query()->create([
            'user_id' => auth()->id(),
            'subject' => $this->subject,
            'body_markdown' => $this->body,
            'recipients' => $recipients,
            'recipients_count' => count($recipients),
            'attachments' => $storedAttachments,
            'status' => AdminEmailStatus::Queued,
        ]);

        SendAdminEmailJob::dispatch($campaign->id);

        $count = count($recipients);

        $this->reset('subject', 'body', 'attachments', 'selectedUserIds', 'selectedSubscriberIds', 'showPreview');

        $this->dispatch('toast', type: 'success', message: 'Email queued for '.$count.' '.Str::plural('recipient', $count).'.');
    }
};
?>

@php($platform = app(\App\Support\PlatformSettings::class))

<div class="mx-auto max-w-[1400px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Audience</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Compose email</h1>
            <p class="text-muted">Choose recipients, write once, and send a branded email to learners, mentors or subscribers.</p>
        </div>

        <a href="{{ route('admin.subscribers.index') }}" class="btn btn-secondary w-full md:w-auto">
            View subscribers
        </a>
    </div>

    <div class="mt-8 grid min-w-0 gap-6 lg:grid-cols-[300px_minmax(0,1fr)] xl:grid-cols-[320px_minmax(0,1fr)_360px]">
        <section id="recipient-picker" class="order-1 min-w-0 scroll-mt-24 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-4 lg:max-h-[calc(100dvh-7rem)] lg:overflow-y-auto">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold">Recipients</h2>
                        <p class="mt-1 text-xs text-muted">Learners, mentors or learning-tips subscribers.</p>
                    </div>
                    <span class="chip shrink-0 tabular-nums">{{ $this->recipientCount }}</span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" wire:click="selectAllUsers" class="rounded-control border border-line bg-canvas px-2 py-2 text-xs font-semibold text-fg transition hover:bg-chip focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg">
                        All users
                    </button>
                    <button type="button" wire:click="deselectAllUsers" class="rounded-control border border-line bg-canvas px-2 py-2 text-xs font-semibold text-fg transition hover:bg-chip focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg">
                        Clear users
                    </button>
                    <button type="button" wire:click="selectAllMentors" class="rounded-control border border-line bg-canvas px-2 py-2 text-xs font-semibold text-fg transition hover:bg-chip focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg">
                        All mentors
                    </button>
                    <button type="button" wire:click="deselectAllMentors" class="rounded-control border border-line bg-canvas px-2 py-2 text-xs font-semibold text-fg transition hover:bg-chip focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg">
                        Clear mentors
                    </button>
                    <button type="button" wire:click="selectAllSubscribers" class="rounded-control border border-line bg-canvas px-2 py-2 text-xs font-semibold text-fg transition hover:bg-chip focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg">
                        All subscribers
                    </button>
                    <button type="button" wire:click="deselectAllSubscribers" class="rounded-control border border-line bg-canvas px-2 py-2 text-xs font-semibold text-fg transition hover:bg-chip focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg">
                        Clear subscribers
                    </button>
                </div>

                <button type="button" wire:click="clearRecipients" class="mt-2 text-xs font-medium text-danger-ink hover:underline">
                    Clear all recipients
                </button>

                @if ($this->selectedUsers->isNotEmpty() || $this->selectedSubscribers->isNotEmpty())
                    <div class="mt-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-subtle">Selected</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @foreach ($this->selectedUsers->take(4) as $user)
                                <span class="chip">{{ $user->name }}</span>
                            @endforeach
                            @foreach ($this->selectedSubscribers->take(3) as $subscriber)
                                <span class="chip">{{ $subscriber->email }}</span>
                            @endforeach
                            @if ($this->selectedTotal > $this->shownTotal)
                                <span class="chip">+{{ $this->selectedTotal - $this->shownTotal }} more</span>
                            @endif
                        </div>
                    </div>
                @endif

                @error('recipients')
                    <p class="mt-3 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror

                <div class="mt-4">
                    <x-ui.field
                        name="recipient_search"
                        label="Find people or subscribers"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Name or email"
                    />
                </div>

                <div class="mt-4 grid gap-3 md:grid-cols-2 lg:grid-cols-1">
                    <div class="min-w-0 rounded-control border border-line">
                        <p class="border-b border-line px-3 py-2 text-xs font-bold uppercase tracking-wide text-subtle">People</p>
                        <div class="max-h-48 overflow-y-auto p-1.5">
                            @forelse ($this->users as $user)
                                <label wire:key="compose-user-{{ $user->id }}" class="flex cursor-pointer items-center gap-3 rounded-control px-2 py-2 transition hover:bg-chip">
                                    <input type="checkbox" wire:model.live="selectedUserIds" value="{{ $user->id }}" class="size-4 shrink-0 rounded border-edge text-brand-fg focus:ring-brand-600">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-fg">{{ $user->name }}</span>
                                        <span class="block truncate text-xs text-muted">{{ $user->email }}</span>
                                    </span>
                                    <span class="shrink-0 text-[10px] font-semibold uppercase tracking-wide text-subtle">{{ $user->role->label() }}</span>
                                </label>
                            @empty
                                <p class="px-3 py-4 text-sm text-muted">No people match that search.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="min-w-0 rounded-control border border-line">
                        <p class="border-b border-line px-3 py-2 text-xs font-bold uppercase tracking-wide text-subtle">Subscribers</p>
                        <div class="max-h-48 overflow-y-auto p-1.5">
                            @forelse ($this->subscribers as $subscriber)
                                <label wire:key="compose-subscriber-{{ $subscriber->id }}" class="flex cursor-pointer items-center gap-3 rounded-control px-2 py-2 transition hover:bg-chip">
                                    <input type="checkbox" wire:model.live="selectedSubscriberIds" value="{{ $subscriber->id }}" class="size-4 shrink-0 rounded border-edge text-brand-fg focus:ring-brand-600">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-fg">{{ $subscriber->email }}</span>
                                        <span class="block truncate text-xs text-muted">Learning tips</span>
                                    </span>
                                </label>
                            @empty
                                <p class="px-3 py-4 text-sm text-muted">No subscribers match that search.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="order-2 min-w-0">
            <div class="card p-5 md:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Message</h2>
                        <p class="mt-1 text-sm text-muted">Write it once. The branded layout and logo are added automatically.</p>
                    </div>
                    <span class="chip shrink-0 tabular-nums">
                        {{ $this->recipientCount }} {{ \Illuminate\Support\Str::plural('recipient', $this->recipientCount) }}
                    </span>
                </div>

                <div class="mt-5 rounded-control border border-line bg-canvas p-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-subtle">To</span>

                        @if ($this->selectedTotal === 0)
                            <span class="text-sm text-muted">No recipients selected</span>
                        @else
                            @foreach ($this->selectedUsers->take(3) as $user)
                                <span class="chip">{{ $user->name }}</span>
                            @endforeach
                            @foreach ($this->selectedSubscribers->take(2) as $subscriber)
                                <span class="chip">{{ $subscriber->email }}</span>
                            @endforeach
                            @if ($this->selectedTotal > 5)
                                <span class="chip">+{{ $this->selectedTotal - 5 }} more</span>
                            @endif
                        @endif

                        <a href="#recipient-picker" class="ml-auto text-sm font-medium text-brand-fg hover:underline lg:hidden">Edit recipients</a>
                    </div>
                </div>

                <div class="mt-5 space-y-5">
                    <x-ui.field name="subject" label="Subject" wire:model="subject" maxlength="180" required />

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="email_body" class="block text-sm font-medium text-fg">Body</label>
                            <button type="button" wire:click="$toggle('showPreview')" class="text-sm font-medium text-brand-fg hover:underline">
                                {{ $showPreview ? 'Write' : 'Preview inline' }}
                            </button>
                        </div>

                        @if ($showPreview)
                            <div class="lesson mt-1.5 min-h-48 rounded-control border border-line bg-canvas p-4 text-sm">
                                {!! \App\Support\Content\MarkdownRenderer::toHtml($body) !!}
                            </div>
                        @else
                            <textarea
                                id="email_body"
                                wire:model="body"
                                rows="10"
                                maxlength="20000"
                                class="field field-area mt-1.5 @error('body') field-error @enderror"
                                placeholder="Write your message in Markdown. Use **bold**, lists, links and short paragraphs."
                            ></textarea>
                        @endif

                        <p class="mt-1.5 text-xs text-muted">Markdown is supported. The live preview on the right includes the branded layout and logo.</p>
                        @error('body')
                            <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email_attachments" class="block text-sm font-medium text-fg">Attachments</label>
                        <input
                            id="email_attachments"
                            type="file"
                            wire:model="attachments"
                            multiple
                            accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm"
                            class="mt-1.5 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                        >
                        <p class="mt-1.5 text-xs text-muted">Images or video, up to 5 files and 30 MB each. Images appear in the preview.</p>
                        @error('attachments')
                            <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                        @error('attachments.*')
                            <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror

                        @if ($attachments !== [])
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                @foreach ($attachments as $index => $attachment)
                                    @php($previewUrl = $this->attachmentPreviewUrl($attachment))
                                    <div wire:key="email-attachment-{{ $index }}" class="flex min-w-0 items-center gap-3 rounded-control border border-line bg-canvas p-2">
                                        @if ($this->attachmentIsImage($attachment) && $previewUrl)
                                            <img src="{{ $previewUrl }}" alt="" class="size-12 shrink-0 rounded-control object-cover">
                                        @else
                                            <span class="grid size-12 shrink-0 place-items-center rounded-control bg-chip text-subtle" aria-hidden="true">
                                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                                    <path d="m10 9 5 3-5 3z" fill="currentColor" stroke="none"/>
                                                </svg>
                                            </span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-medium text-fg">{{ $attachment->getClientOriginalName() }}</p>
                                            <p class="text-[11px] text-muted">
                                                {{ $this->attachmentIsImage($attachment) ? 'Image' : 'Video' }}
                                                &middot; {{ number_format($attachment->getSize() / 1024 / 1024, 1) }} MB
                                            </p>
                                        </div>
                                        <button type="button" wire:click="removeAttachment({{ $index }})" class="shrink-0 text-xs font-medium text-danger-ink hover:underline">Remove</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                    <p class="text-sm text-muted">
                        Sends to <span class="font-semibold text-fg">{{ $this->recipientCount }}</span> {{ \Illuminate\Support\Str::plural('recipient', $this->recipientCount) }}.
                    </p>
                    <x-ui.button type="button" wire:click="send" wire:loading.attr="disabled" wire:target="send" class="w-full md:w-auto">
                        <span wire:loading.remove wire:target="send">Send email</span>
                        <span wire:loading wire:target="send">Queuing…</span>
                    </x-ui.button>
                </div>
            </div>
        </section>

        <aside class="order-3 min-w-0 space-y-6 lg:col-start-2 xl:col-start-3 xl:row-start-1">
            <div class="xl:sticky xl:top-24">
                <section class="card overflow-hidden">
                    <div class="border-b border-line bg-canvas p-5">
                        <div class="flex items-center justify-between gap-2">
                            <x-brand.logo />
                            <span class="chip">Preview</span>
                        </div>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-subtle">{{ $platform->name() }}</p>
                        <h2 class="mt-1 text-xl font-bold leading-snug">{{ $subject !== '' ? $subject : 'Your subject line' }}</h2>
                    </div>
                    <div class="lesson min-h-56 p-5 text-sm">
                        @if (trim($body) !== '')
                            {!! \App\Support\Content\MarkdownRenderer::toHtml($body) !!}
                        @else
                            <p class="text-muted">Your message preview appears here.</p>
                        @endif
                    </div>

                    @if ($attachments !== [])
                        <div class="border-t border-line p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">
                                Attachments ({{ count($attachments) }})
                            </p>
                            <div class="mt-2 grid gap-2">
                                @foreach ($attachments as $attachment)
                                    @php($previewUrl = $this->attachmentPreviewUrl($attachment))
                                    @if ($this->attachmentIsImage($attachment) && $previewUrl)
                                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-control border border-line bg-canvas">
                                            <img src="{{ $previewUrl }}" alt="{{ $attachment->getClientOriginalName() }}" class="max-h-52 w-full object-contain">
                                        </a>
                                    @elseif ($this->attachmentIsVideo($attachment) && $previewUrl)
                                        <video controls preload="metadata" class="w-full rounded-control border border-line bg-code">
                                            <source src="{{ $previewUrl }}" type="{{ $attachment->getMimeType() }}">
                                        </video>
                                    @else
                                        <div class="rounded-control border border-line bg-chip px-3 py-2 text-xs text-muted">
                                            {{ $attachment->getClientOriginalName() }}
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="border-t border-line bg-surface p-4 text-xs text-muted">
                        {{ $platform->name() }} &middot; Start from zero. Learn by building
                    </div>
                </section>
            </div>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Recent sends</h2>

                @if ($this->sentEmails->isEmpty())
                    <p class="mt-3 text-sm text-muted">No admin emails sent yet.</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($this->sentEmails as $email)
                            <div wire:key="sent-email-{{ $email->id }}" class="rounded-control border border-line px-3 py-2">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="min-w-0 truncate text-sm font-semibold text-fg">{{ $email->subject }}</p>
                                    <span class="shrink-0 text-[10px] font-semibold uppercase tracking-wide text-subtle">{{ $email->status->label() }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $email->recipients_count }} {{ \Illuminate\Support\Str::plural('recipient', $email->recipients_count) }}
                                    @if ($email->sent_at)
                                        &middot; {{ $email->sent_at->format('M j, g:ia') }}
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </aside>
    </div>
</div>
