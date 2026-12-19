<?php

use App\Actions\Admin\BanUser;
use App\Actions\Admin\DeleteUserAccount;
use App\Actions\Admin\RestoreUserAccount;
use App\Actions\Admin\UnbanUser;
use App\Actions\Audit\RecordAuditEntry;
use App\Actions\Auth\EmailOtpService;
use App\Enums\OtpPurpose;
use App\Models\AiGeneration;
use App\Models\AuditLog;
use App\Models\BethConversation;
use App\Models\EmailOtp;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public int $userId = 0;

    public string $banReason = '';

    public string $deleteReason = '';

    public function mount(int $userId): void
    {
        Gate::authorize('access-admin');

        $this->userId = $userId;
    }

    #[Computed]
    public function user(): User
    {
        return User::withTrashed()
            ->with(['profile', 'socialAccounts', 'mentorApplication'])
            ->findOrFail($this->userId);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function security(): array
    {
        $user = $this->user;

        $lastSession = DB::table('sessions')
            ->where('user_id', $user->id)
            ->max('last_activity');

        $latestOtp = EmailOtp::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        return [
            'method' => $user->signInMethod(),
            'google' => $user->hasGoogleAccount(),
            'google_linked_at' => $user->socialAccounts->firstWhere('provider', 'google')?->created_at,
            'password' => $user->hasPassword(),
            'password_set_at' => $user->password_set_at,
            'verified_at' => $user->email_verified_at,
            'welcome_sent_at' => $user->welcome_email_sent_at,
            'sessions' => DB::table('sessions')->where('user_id', $user->id)->count(),
            'last_active_at' => $lastSession ? Carbon::createFromTimestamp((int) $lastSession) : null,
            'otp_count' => EmailOtp::query()->where('user_id', $user->id)->count(),
            'otp_last_at' => $latestOtp?->created_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        $user = $this->user;

        return [
            'builds' => $user->builds()->count(),
            'courses' => $user->courses()->count(),
            'paths' => $user->paths()->count(),
            'playlists' => $user->playlists()->count(),
            'showcases' => $user->showcases()->count(),
            'latest_builds' => $user->builds()
                ->orderByDesc('updated_at')
                ->take(5)
                ->get(['id', 'title', 'slug', 'status', 'updated_at']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function learning(): array
    {
        $user = $this->user;

        $paid = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->sum('total_minor');

        return [
            'enrollments' => $user->enrollments()->count(),
            'steps_completed' => $user->stepProgress()->whereNotNull('completed_at')->count(),
            'quiz_attempts' => $user->quizAttempts()->count(),
            'orders' => $user->orders()->count(),
            'paid_minor' => (int) $paid,
            'passes' => $user->passes()->count(),
            'active_pass' => $user->activePass(),
            'queued_pass' => $user->queuedPass(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function community(): array
    {
        $user = $this->user;

        return [
            'threads' => $user->threads()->count(),
            'posts' => $user->threadPosts()->count(),
            'comments' => $user->comments()->count(),
            'followers' => $user->followers()->count(),
            'following' => $user->following()->count(),
            'reports' => $user->reportsMade()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function ai(): array
    {
        $user = $this->user;

        $stats = AiGeneration::query()
            ->where('user_id', $user->id)
            ->selectRaw('count(*) as total, coalesce(sum(tokens_in), 0) as tokens_in, coalesce(sum(tokens_out), 0) as tokens_out, max(created_at) as last_at')
            ->first();

        return [
            'generations' => (int) ($stats->total ?? 0),
            'tokens_in' => (int) ($stats->tokens_in ?? 0),
            'tokens_out' => (int) ($stats->tokens_out ?? 0),
            'last_at' => $stats->last_at ? Carbon::parse($stats->last_at) : null,
            'conversations' => BethConversation::query()->where('user_id', $user->id)->count(),
            'recent_conversations' => BethConversation::query()
                ->where('user_id', $user->id)
                ->withCount('messages')
                ->orderByDesc('last_message_at')
                ->take(5)
                ->get(),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, AuditLog>
     */
    #[Computed]
    public function auditRows()
    {
        return AuditLog::query()
            ->where(function ($query): void {
                $query->where('actor_id', $this->userId)
                    ->orWhere(function ($query): void {
                        $query->where('auditable_type', (new User)->getMorphClass())
                            ->where('auditable_id', $this->userId);
                    });
            })
            ->latest('id')
            ->take(10)
            ->get();
    }

    public function resendVerification(EmailOtpService $otp): void
    {
        Gate::authorize('access-admin');

        $user = $this->user;

        if ($user->trashed() || $user->email_verified_at !== null) {
            return;
        }

        try {
            $otp->send($user, OtpPurpose::EmailVerification, false);

            app(RecordAuditEntry::class)
                ->handle(auth()->user(), 'user.verification_resent', $user);

            $this->dispatch('toast', type: 'success', message: 'A fresh verification code was sent to '.$user->email.'.');
        } catch (\Throwable $exception) {
            report($exception);

            $this->dispatch('toast', type: 'error', message: 'The verification code could not be sent.');
        }
    }

    public function ban(BanUser $ban): void
    {
        Gate::authorize('access-admin');

        $validated = $this->validate([
            'banReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $ban->handle($this->user, auth()->user(), $validated['banReason']);

            $this->reset('banReason');
            unset($this->user);

            $this->dispatch('toast', type: 'success', message: 'Account banned.');
        } catch (\Throwable $exception) {
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function unban(UnbanUser $unban): void
    {
        Gate::authorize('access-admin');

        try {
            $unban->handle($this->user, auth()->user());

            unset($this->user);

            $this->dispatch('toast', type: 'success', message: 'Account unbanned.');
        } catch (\Throwable $exception) {
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function softDelete(DeleteUserAccount $delete): void
    {
        Gate::authorize('access-admin');

        try {
            $delete->handle($this->user, auth()->user(), $this->deleteReason);

            $this->reset('deleteReason');
            unset($this->user);

            $this->dispatch('toast', type: 'success', message: 'Account soft-deleted. It can be restored.');
        } catch (\Throwable $exception) {
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function restoreAccount(RestoreUserAccount $restore): void
    {
        Gate::authorize('access-admin');

        try {
            $restore->handle($this->user, auth()->user());

            unset($this->user);

            $this->dispatch('toast', type: 'success', message: 'Account restored.');
        } catch (\Throwable $exception) {
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    @php($user = $this->user)

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex min-w-0 items-start gap-4">
            <x-ui.avatar :user="$user" size="xl" />

            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="truncate text-[28px] font-bold leading-tight">{{ $user->name }}</h1>
                    <x-ui.badge :tone="$user->role === \App\Enums\Role::Mentor ? 'ai' : 'locked'">{{ $user->role->label() }}</x-ui.badge>

                    @if ($user->trashed())
                        <x-ui.badge tone="error">Deleted</x-ui.badge>
                    @elseif ($user->isBanned())
                        <x-ui.badge tone="error">Banned</x-ui.badge>
                    @endif

                    @if ($user->email_verified_at)
                        <x-ui.badge tone="free">Verified</x-ui.badge>
                    @else
                        <x-ui.badge tone="locked">Unverified</x-ui.badge>
                    @endif
                </div>

                <p class="text-sm text-muted">
                    {{ '@'.$user->username }} · {{ $user->email }}
                    @if ($user->country)
                        · {{ config('countries')[$user->country] ?? $user->country }}
                    @endif
                </p>

                <p class="text-sm text-muted">
                    Joined {{ $user->created_at?->format('j M Y') }}
                    @if ($user->profile?->headline)
                        · {{ $user->profile->headline }}
                    @endif
                </p>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <a href="{{ route('portfolio.show', $user->username) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                        Open portfolio
                    </a>
                    <span class="text-subtle" aria-hidden="true">·</span>
                    <a href="{{ route('admin.users.index') }}" wire:navigate class="text-sm font-medium text-muted hover:text-fg">
                        Back to People
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if ($user->isBanned())
        <div class="mt-6 rounded-control border border-danger-bright bg-danger-soft px-4 py-3 text-sm text-danger-ink" role="status">
            <p class="font-semibold">Banned {{ $user->banned_at?->diffForHumans() }}</p>
            @if ($user->banned_reason)
                <p class="mt-1">{{ $user->banned_reason }}</p>
            @endif
        </div>
    @endif

    @if ($user->trashed())
        <div class="mt-6 rounded-control border border-line bg-chip px-4 py-3 text-sm text-muted" role="status">
            This account is soft-deleted. The record and all content still exist; the person cannot sign in.
        </div>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Sign-in and security</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Sign-in method</dt>
                    <dd class="font-medium">{{ $this->security['method'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Google linked</dt>
                    <dd class="font-medium">
                        {{ $this->security['google'] ? 'Yes' : 'No' }}
                        @if ($this->security['google_linked_at'])
                            <span class="text-muted">· {{ $this->security['google_linked_at']->format('j M Y') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Password set</dt>
                    <dd class="font-medium">
                        {{ $this->security['password'] ? 'Yes' : 'No' }}
                        @if ($this->security['password_set_at'])
                            <span class="text-muted">· {{ $this->security['password_set_at']->format('j M Y') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Email verified</dt>
                    <dd class="font-medium">
                        @if ($this->security['verified_at'])
                            {{ $this->security['verified_at']->format('j M Y, H:i') }}
                        @else
                            <span class="text-amber-ink">Not verified</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Active sessions</dt>
                    <dd class="font-medium tabular-nums">
                        {{ $this->security['sessions'] }}
                        @if ($this->security['last_active_at'])
                            <span class="text-muted">· last {{ $this->security['last_active_at']->diffForHumans() }}</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Codes issued</dt>
                    <dd class="font-medium tabular-nums">
                        {{ $this->security['otp_count'] }}
                        @if ($this->security['otp_last_at'])
                            <span class="text-muted">· last {{ $this->security['otp_last_at']->diffForHumans() }}</span>
                        @endif
                    </dd>
                </div>
            </dl>

            @if (! $user->email_verified_at && ! $user->trashed())
                <x-ui.button
                    type="button"
                    wire:click="resendVerification"
                    wire:loading.attr="disabled"
                    wire:target="resendVerification"
                    variant="secondary"
                    class="mt-4 w-auto"
                >
                    <span wire:loading.remove wire:target="resendVerification">Resend verification code</span>
                    <span wire:loading wire:target="resendVerification">Sending…</span>
                </x-ui.button>
            @endif
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Content</h2>

            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Builds</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->content['builds']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Courses</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->content['courses']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Paths</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->content['paths']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Playlists</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->content['playlists']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Showcases</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->content['showcases']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Step completions</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->learning['steps_completed']) }}</dd>
                </div>
            </dl>

            @if ($this->content['latest_builds']->isNotEmpty())
                <h3 class="mt-5 border-t border-line pt-4 text-sm font-semibold">Recent Builds</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($this->content['latest_builds'] as $build)
                        <li class="flex items-center justify-between gap-3" wire:key="build-{{ $build->id }}">
                            <a href="{{ route('studio.builds.edit', $build) }}" wire:navigate class="min-w-0 truncate font-medium text-brand-fg hover:underline">
                                {{ $build->title }}
                            </a>
                            <span class="shrink-0 text-xs text-muted">{{ $build->status?->label() ?? $build->status }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Learning and money</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Enrollments</dt>
                    <dd class="font-medium tabular-nums">{{ number_format($this->learning['enrollments']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Quiz attempts</dt>
                    <dd class="font-medium tabular-nums">{{ number_format($this->learning['quiz_attempts']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Active pass</dt>
                    <dd class="font-medium">
                        @if ($this->learning['active_pass'])
                            {{ $this->learning['active_pass']->plan?->name ?? 'Pass' }} · ends {{ $this->learning['active_pass']->ends_at?->diffForHumans() }}
                        @else
                            <span class="text-muted">None</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Queued pass</dt>
                    <dd class="font-medium">
                        {{ $this->learning['queued_pass'] ? ($this->learning['queued_pass']->plan?->name ?? 'Pass') : 'None' }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Orders</dt>
                    <dd class="font-medium tabular-nums">{{ number_format($this->learning['orders']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">Passes bought</dt>
                    <dd class="font-medium tabular-nums">{{ number_format($this->learning['passes']) }}</dd>
                </div>
            </dl>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Community</h2>

            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Threads</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->community['threads']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Replies</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->community['posts']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Comments</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->community['comments']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Reports</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->community['reports']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Followers</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->community['followers']) }}</dd>
                </div>
                <div class="rounded-control border border-line p-3">
                    <dt class="text-xs uppercase tracking-wide text-subtle">Following</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->community['following']) }}</dd>
                </div>
            </dl>
        </section>
    </div>

    <section class="card mt-6 p-5 md:p-6">
        <h2 class="text-lg font-bold">AI activity</h2>

        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs uppercase tracking-wide text-subtle">Generations</dt>
                <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->ai['generations']) }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-subtle">Tokens in / out</dt>
                <dd class="mt-1 font-semibold tabular-nums">{{ number_format($this->ai['tokens_in']) }} / {{ number_format($this->ai['tokens_out']) }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-subtle">Last generation</dt>
                <dd class="mt-1 font-semibold">{{ $this->ai['last_at']?->diffForHumans() ?? 'Never' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-subtle">Beth conversations</dt>
                <dd class="mt-1 text-xl font-bold tabular-nums">{{ number_format($this->ai['conversations']) }}</dd>
            </div>
        </dl>

        @if ($this->ai['recent_conversations']->isNotEmpty())
            <h3 class="mt-5 border-t border-line pt-4 text-sm font-semibold">Recent Beth conversations</h3>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($this->ai['recent_conversations'] as $conversation)
                    <li class="flex items-start justify-between gap-3" wire:key="beth-{{ $conversation->id }}">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $conversation->title ?: 'Untitled conversation' }}</p>
                            <p class="truncate text-xs text-muted">
                                {{ $conversation->build_title ?: 'General' }}
                                @if ($conversation->step_title)
                                    · {{ $conversation->step_title }}
                                @endif
                            </p>
                        </div>
                        <span class="shrink-0 text-xs text-muted">
                            {{ $conversation->messages_count }} messages · {{ $conversation->last_message_at?->diffForHumans() }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-4 text-sm text-muted">No saved Beth conversations.</p>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Account</h2>

            @if ($user->trashed())
                <p class="mt-2 text-sm text-muted">
                    Restoring puts the account back in every query and lets the person sign in again.
                </p>
                <x-ui.button
                    type="button"
                    wire:click="restoreAccount"
                    wire:loading.attr="disabled"
                    wire:target="restoreAccount"
                    variant="secondary"
                    class="mt-4 w-auto"
                >
                    Restore account
                </x-ui.button>
            @else
                <p class="mt-2 text-sm text-muted">
                    Soft delete only: the row, content and history stay, sessions are dropped, and the person cannot sign in.
                </p>

                <label class="mt-4 block">
                    <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Reason (optional)</span>
                    <input type="text" wire:model="deleteReason" maxlength="255" class="field mt-1.5" placeholder="Requested by the account holder">
                </label>

                <x-ui.button
                    type="button"
                    wire:click="softDelete"
                    wire:confirm="Soft-delete this account? It can be restored later."
                    wire:loading.attr="disabled"
                    wire:target="softDelete"
                    variant="secondary"
                    class="mt-3 w-auto"
                >
                    Soft delete account
                </x-ui.button>
            @endif
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Moderation</h2>

            @if ($user->isBanned())
                <p class="mt-2 text-sm text-muted">This account is banned. Unbanning restores access immediately.</p>
                <x-ui.button
                    type="button"
                    wire:click="unban"
                    wire:loading.attr="disabled"
                    wire:target="unban"
                    variant="secondary"
                    class="mt-4 w-auto"
                >
                    Unban account
                </x-ui.button>
            @elseif ($user->isSuperadmin())
                <p class="mt-2 text-sm text-muted">A superadmin account cannot be banned.</p>
            @else
                <p class="mt-2 text-sm text-muted">
                    Banning unpublishes their content and blocks sign-in. The reason is shown to them.
                </p>

                <label class="mt-4 block">
                    <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Reason</span>
                    <input type="text" wire:model="banReason" maxlength="500" class="field mt-1.5" placeholder="Why is this account being banned?">
                </label>
                @error('banReason')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror

                <x-ui.button
                    type="button"
                    wire:click="ban"
                    wire:confirm="Ban this account?"
                    wire:loading.attr="disabled"
                    wire:target="ban"
                    variant="secondary"
                    class="mt-3 w-auto"
                >
                    Ban account
                </x-ui.button>
            @endif
        </section>
    </div>

    <section class="card mt-6 p-5 md:p-6">
        <h2 class="text-lg font-bold">Recent admin activity</h2>

        @if ($this->auditRows->isEmpty())
            <p class="mt-3 text-sm text-muted">No audit entries for this account.</p>
        @else
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($this->auditRows as $entry)
                    <li class="flex items-center justify-between gap-3 py-2" wire:key="audit-{{ $entry->id }}">
                        <span class="font-medium">{{ $entry->action }}</span>
                        <span class="text-xs text-muted">
                            {{ $entry->created_at?->format('j M Y, H:i') }}
                            @if ($entry->actor)
                                · by {{ $entry->actor->name }}
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
