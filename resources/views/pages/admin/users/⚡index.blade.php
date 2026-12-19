<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = 'all';

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $method = 'all';

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRole(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedMethod(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users()
    {
        $search = trim($this->search);

        return User::query()
            ->with(['profile', 'socialAccounts'])
            ->when($this->status === 'deleted', fn ($query) => $query->onlyTrashed())
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($this->role !== 'all', fn ($query) => $query->where('role', $this->role))
            ->when($this->status === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($this->status === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->when($this->status === 'banned', fn ($query) => $query->whereNotNull('banned_at'))
            ->when($this->status === 'active', function ($query): void {
                $query->whereNull('banned_at')->whereNotNull('email_verified_at');
            })
            ->when($this->method === 'google', fn ($query) => $query->whereHas('socialAccounts', fn ($query) => $query->where('provider', 'google')))
            ->when($this->method === 'password', fn ($query) => $query->whereNotNull('password'))
            ->orderByDesc('id')
            ->paginate(25);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        return [
            'all' => User::query()->count(),
            'learners' => User::query()->where('role', Role::Learner)->count(),
            'mentors' => User::query()->where('role', Role::Mentor)->count(),
            'unverified' => User::query()->whereNull('email_verified_at')->count(),
            'banned' => User::query()->whereNotNull('banned_at')->count(),
            'deleted' => User::onlyTrashed()->count(),
        ];
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">People</h1>
            <p class="max-w-2xl text-muted">
                Every learner and mentor, with their sign-in method, verification, content and AI activity.
            </p>
        </div>

        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">All</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['all']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Learners</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['learners']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Mentors</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['mentors']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Unverified</p>
            <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->counts['unverified'] > 0 ? 'text-amber-ink' : '' }}">{{ number_format($this->counts['unverified']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Banned</p>
            <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->counts['banned'] > 0 ? 'text-danger-ink' : '' }}">{{ number_format($this->counts['banned']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Deleted</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['deleted']) }}</p>
        </div>
    </div>

    <div class="card mt-6 p-4 md:p-5">
        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Search</span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Name, username or email"
                    class="field mt-1.5"
                >
            </label>

            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Role</span>
                <select wire:model.live="role" class="field mt-1.5">
                    <option value="all">Everyone</option>
                    <option value="learner">Learners</option>
                    <option value="mentor">Mentors</option>
                    <option value="superadmin">Superadmins</option>
                </select>
            </label>

            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Status</span>
                <select wire:model.live="status" class="field mt-1.5">
                    <option value="all">Any status</option>
                    <option value="active">Active and verified</option>
                    <option value="verified">Verified</option>
                    <option value="unverified">Unverified</option>
                    <option value="banned">Banned</option>
                    <option value="deleted">Deleted</option>
                </select>
            </label>

            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Sign-in</span>
                <select wire:model.live="method" class="field mt-1.5">
                    <option value="all">Any method</option>
                    <option value="google">Google</option>
                    <option value="password">Has a password</option>
                </select>
            </label>
        </div>
    </div>

    @if ($this->users->isEmpty())
        <div class="card mt-6 p-8 text-center text-sm text-muted">
            No people match these filters.
        </div>
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Person</th>
                        <th class="px-4 py-3 font-semibold">Email</th>
                        <th class="px-4 py-3 font-semibold">Role</th>
                        <th class="px-4 py-3 font-semibold">Sign-in</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Joined</th>
                        <th class="px-4 py-3 text-right font-semibold"><span class="sr-only">View</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($this->users as $user)
                        <tr wire:key="user-{{ $user->id }}" class="transition hover:bg-chip">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <x-ui.avatar :user="$user" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-muted">
                                            {{ '@'.$user->username }}
                                            @if ($user->trashed())
                                                · deleted
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="$user->role === \App\Enums\Role::Mentor ? 'ai' : 'locked'">{{ $user->role->label() }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $user->signInMethod() }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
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
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $user->created_at?->format('j M Y') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    href="{{ route('admin.users.show', $user->id) }}"
                                    wire:navigate
                                    class="inline-flex items-center gap-1 rounded-control px-2 py-1 text-sm font-medium text-brand-fg hover:bg-chip"
                                    aria-label="Open {{ $user->name }}"
                                >
                                    View
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $this->users->links() }}
        </div>
    @endif
</div>
