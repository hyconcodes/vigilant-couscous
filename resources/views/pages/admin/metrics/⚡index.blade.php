<?php

use App\Enums\AiGenerationKind;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\AdminEmail;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Pass;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Report;
use App\Models\Showcase;
use App\Models\Space;
use App\Models\StepProgress;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    /**
     * One pass over the database so the whole board renders in a single request.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function dashboard(): array
    {
        $people = [
            'total' => User::query()->count(),
            'learners' => User::query()->where('role', Role::Learner)->count(),
            'mentors' => User::query()->where('role', Role::Mentor)->count(),
            'verified' => User::query()->whereNotNull('email_verified_at')->count(),
            'banned' => User::query()->whereNotNull('banned_at')->count(),
            'deleted' => User::onlyTrashed()->count(),
            'google' => User::query()->whereHas('socialAccounts', fn ($query) => $query->where('provider', 'google'))->count(),
            'password' => User::query()->whereNotNull('password')->count(),
            'signups' => $this->daily('users', 'created_at', fn ($query) => $query->whereNull('deleted_at')),
        ];

        $paid = Order::query()->where('status', OrderStatus::Paid);

        $money = [
            'revenue_minor' => (int) (clone $paid)->where('paid_at', '>=', now()->subDays(29)->startOfDay())->sum('total_minor'),
            'orders_30' => Order::query()->where('created_at', '>=', now()->subDays(29)->startOfDay())->count(),
            'paid_30' => (clone $paid)->where('paid_at', '>=', now()->subDays(29)->startOfDay())->count(),
            'failed_30' => Order::query()->where('status', OrderStatus::Failed)->where('created_at', '>=', now()->subDays(29)->startOfDay())->count(),
            'active_passes' => Pass::query()->active()->count(),
            'revenue_series' => $this->dailySum('orders', 'paid_at', 'total_minor', fn ($query) => $query->where('status', OrderStatus::Paid->value)),
            'status_bars' => collect(OrderStatus::cases())
                ->map(fn (OrderStatus $status): array => [
                    'label' => $status->label(),
                    'value' => Order::query()->where('status', $status)->count(),
                ])
                ->all(),
        ];

        $generations = AiGeneration::query();
        $ai = [
            'generations_30' => (clone $generations)->where('created_at', '>=', now()->subDays(29)->startOfDay())->count(),
            'tokens_in' => (int) (clone $generations)->sum('tokens_in'),
            'tokens_out' => (int) (clone $generations)->sum('tokens_out'),
            'failed_30' => (clone $generations)->where('status', 'failed')->where('created_at', '>=', now()->subDays(29)->startOfDay())->count(),
            'series' => $this->daily('ai_generations'),
            'kind_bars' => AiGeneration::query()
                ->selectRaw('kind, count(*) as total')
                ->groupBy('kind')
                ->orderByDesc('total')
                ->limit(5)
                ->pluck('total', 'kind')
                ->map(fn ($total, $kind): array => [
                    'label' => AiGenerationKind::tryFrom((string) $kind)?->label() ?? (string) $kind,
                    'value' => (int) $total,
                ])
                ->values()
                ->all(),
        ];

        $email = [
            'subscribers' => NewsletterSubscriber::query()->whereNull('unsubscribed_at')->count(),
            'campaigns' => AdminEmail::query()->count(),
            'sent' => (int) AdminEmail::query()->sum('recipients_count'),
            'failed' => AdminEmail::query()->where('status', 'failed')->count(),
            'otps_30' => (int) array_sum($this->daily('email_otps')),
            'subscriber_series' => $this->daily('newsletter_subscribers', 'created_at', fn ($query) => $query->whereNull('unsubscribed_at')),
            'status_bars' => AdminEmail::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($total, $status): array => [
                    'label' => ucfirst((string) $status),
                    'value' => (int) $total,
                ])
                ->values()
                ->all(),
        ];

        $community = [
            'threads' => Thread::query()->count(),
            'posts' => ThreadPost::query()->count(),
            'comments' => Comment::query()->count(),
            'spaces' => Space::query()->count(),
            'reports' => Report::query()->count(),
            'post_series' => $this->daily('thread_posts'),
            'space_bars' => Space::query()
                ->withCount('threads')
                ->orderByDesc('threads_count')
                ->limit(6)
                ->get()
                ->map(fn (Space $space): array => ['label' => $space->name, 'value' => (int) $space->threads_count])
                ->all(),
        ];

        $content = [
            'builds' => Build::query()->count(),
            'courses' => Course::query()->count(),
            'paths' => Path::query()->count(),
            'playlists' => Playlist::query()->count(),
            'showcases' => Showcase::query()->count(),
            'status_bars' => $this->contentStatusBars(),
            'showcase_series' => $this->daily('showcases'),
        ];

        $learning = [
            'enrollments' => Enrollment::query()->count(),
            'completions_30' => StepProgress::query()->where('completed_at', '>=', now()->subDays(29)->startOfDay())->count(),
            'quiz_attempts' => DB::table('quiz_attempts')->count(),
            'enrollment_series' => $this->daily('enrollments'),
            'completion_series' => $this->daily('step_progress', 'completed_at', fn ($query) => $query->whereNotNull('completed_at')),
        ];

        return compact('people', 'money', 'ai', 'email', 'community', 'content', 'learning');
    }

    /**
     * @return list<int>
     */
    private function daily(string $table, string $column = 'created_at', ?\Closure $where = null): array
    {
        $from = now()->subDays(29)->startOfDay();

        $query = DB::table($table)
            ->selectRaw("date({$column}) as day, count(*) as total")
            ->where($column, '>=', $from)
            ->groupBy('day');

        if ($where !== null) {
            $where($query);
        }

        $rows = $query->pluck('total', 'day');

        $series = [];

        for ($i = 0; $i < 30; $i++) {
            $day = $from->copy()->addDays($i)->toDateString();
            $series[] = (int) ($rows[$day] ?? 0);
        }

        return $series;
    }

    /**
     * @return list<int>
     */
    private function dailySum(string $table, string $column, string $sum, ?\Closure $where = null): array
    {
        $from = now()->subDays(29)->startOfDay();

        $query = DB::table($table)
            ->selectRaw("date({$column}) as day, coalesce(sum({$sum}), 0) as total")
            ->where($column, '>=', $from)
            ->groupBy('day');

        if ($where !== null) {
            $where($query);
        }

        $rows = $query->pluck('total', 'day');

        $series = [];

        for ($i = 0; $i < 30; $i++) {
            $day = $from->copy()->addDays($i)->toDateString();
            $series[] = (int) round(((float) ($rows[$day] ?? 0)) / 100);
        }

        return $series;
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function contentStatusBars(): array
    {
        $totals = [];

        foreach ([Build::class, Course::class, Path::class, Playlist::class] as $model) {
            $counts = $model::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            foreach ($counts as $status => $total) {
                $totals[(string) $status] = ($totals[(string) $status] ?? 0) + (int) $total;
            }
        }

        return collect($totals)
            ->sortDesc()
            ->map(fn ($value, $label): array => [
                'label' => str_replace('_', ' ', ucfirst((string) $label)),
                'value' => (int) $value,
            ])
            ->values()
            ->all();
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Metrics</h1>
            <p class="max-w-2xl text-muted">
                Growth, money, AI, email and community over the last 30 days, with all-time totals.
            </p>
        </div>

        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    {{-- People ---------------------------------------------------------- --}}
    <section class="mt-8">
        <h2 class="text-xl font-bold">People</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">People</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['people']['total']) }}</p>
                <p class="mt-1 text-xs text-muted">{{ number_format($this->dashboard['people']['verified']) }} verified</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Learners</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['people']['learners']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Mentors</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['people']['mentors']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Banned</p>
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->dashboard['people']['banned'] > 0 ? 'text-danger-ink' : '' }}">{{ number_format($this->dashboard['people']['banned']) }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-3">
            <x-charts.line :points="$this->dashboard['people']['signups']" label="Signups" class="lg:col-span-2" />
            <x-charts.bars :data="[
                ['label' => 'Google', 'value' => $this->dashboard['people']['google']],
                ['label' => 'Password', 'value' => $this->dashboard['people']['password']],
                ['label' => 'Deleted', 'value' => $this->dashboard['people']['deleted']],
            ]" label="Sign-in" />
        </div>
    </section>

    {{-- Money ----------------------------------------------------------- --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold">Payments</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Revenue (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">₦{{ number_format($this->dashboard['money']['revenue_minor'] / 100) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Orders (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['money']['orders_30']) }}</p>
                <p class="mt-1 text-xs text-muted">{{ number_format($this->dashboard['money']['paid_30']) }} paid</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Failed (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->dashboard['money']['failed_30'] > 0 ? 'text-danger-ink' : '' }}">{{ number_format($this->dashboard['money']['failed_30']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Active passes</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['money']['active_passes']) }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-3">
            <x-charts.line :points="$this->dashboard['money']['revenue_series']" label="Revenue (₦)" unit="" class="lg:col-span-2" />
            <x-charts.bars :data="$this->dashboard['money']['status_bars']" label="Order status" />
        </div>
    </section>

    {{-- AI -------------------------------------------------------------- --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold">AI usage</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Generations (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['ai']['generations_30']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Tokens in / out</p>
                <p class="mt-1 text-lg font-bold tabular-nums">
                    {{ number_format($this->dashboard['ai']['tokens_in']) }} / {{ number_format($this->dashboard['ai']['tokens_out']) }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Failed (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->dashboard['ai']['failed_30'] > 0 ? 'text-danger-ink' : '' }}">{{ number_format($this->dashboard['ai']['failed_30']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">By kind</p>
                <p class="mt-1 text-sm text-muted">{{ count($this->dashboard['ai']['kind_bars']) }} kinds used</p>
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-3">
            <x-charts.line :points="$this->dashboard['ai']['series']" label="Generations" class="lg:col-span-2" />
            <x-charts.bars :data="$this->dashboard['ai']['kind_bars']" label="Top kinds" />
        </div>
    </section>

    {{-- Email ----------------------------------------------------------- --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold">Email and audience</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Subscribers</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['email']['subscribers']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Campaigns</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['email']['campaigns']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Recipients</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['email']['sent']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Codes (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['email']['otps_30']) }}</p>
                @if ($this->dashboard['email']['failed'] > 0)
                    <p class="mt-1 text-xs text-danger-ink">{{ $this->dashboard['email']['failed'] }} failed campaigns</p>
                @endif
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-3">
            <x-charts.line :points="$this->dashboard['email']['subscriber_series']" label="New subscribers" class="lg:col-span-2" />
            <x-charts.bars :data="$this->dashboard['email']['status_bars']" label="Campaign status" />
        </div>
    </section>

    {{-- Community ------------------------------------------------------- --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold">Community</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Threads</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['community']['threads']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Replies</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['community']['posts']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Comments</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['community']['comments']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Reports</p>
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->dashboard['community']['reports'] > 0 ? 'text-amber-ink' : '' }}">{{ number_format($this->dashboard['community']['reports']) }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-3">
            <x-charts.line :points="$this->dashboard['community']['post_series']" label="Replies" class="lg:col-span-2" />
            <x-charts.bars :data="$this->dashboard['community']['space_bars']" label="Busiest spaces" />
        </div>
    </section>

    {{-- Content --------------------------------------------------------- --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold">Content</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Builds</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['content']['builds']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Courses</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['content']['courses']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Paths</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['content']['paths']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Playlists</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['content']['playlists']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Showcases</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['content']['showcases']) }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-3">
            <x-charts.line :points="$this->dashboard['content']['showcase_series']" label="New showcases" class="lg:col-span-2" />
            <x-charts.bars :data="$this->dashboard['content']['status_bars']" label="Content status" />
        </div>
    </section>

    {{-- Learning -------------------------------------------------------- --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold">Learning</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Enrollments</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['learning']['enrollments']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Step completions (30d)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['learning']['completions_30']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Quiz attempts</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->dashboard['learning']['quiz_attempts']) }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-2">
            <x-charts.line :points="$this->dashboard['learning']['enrollment_series']" label="New enrollments" />
            <x-charts.line :points="$this->dashboard['learning']['completion_series']" label="Steps completed" />
        </div>
    </section>
</div>
