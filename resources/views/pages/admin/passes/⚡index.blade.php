<?php

use App\Actions\Payments\GrantPass;
use App\Actions\Payments\RevokePass;
use App\Models\Pass;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $learner = '';

    public string $planId = '';

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function passes()
    {
        return Pass::query()
            ->with(['user', 'plan'])
            ->latest('id')
            ->take(60)
            ->get();
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->active()->orderBy('sort_order')->get();
    }

    public function grant(GrantPass $grant): void
    {
        Gate::authorize('access-admin');

        $validated = $this->validate([
            'learner' => ['required', 'string', 'max:255'],
            'planId' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $learner = User::query()
            ->where('email', $validated['learner'])
            ->orWhere('username', $validated['learner'])
            ->first();

        if (! $learner) {
            $this->addError('learner', 'No learner matches that email or username.');

            return;
        }

        $plan = Plan::query()->active()->findOrFail($validated['planId']);

        $grant->handle(auth()->user(), $learner, $plan);

        $this->reset('learner', 'planId');
        unset($this->passes);
        $this->dispatch('toast', type: 'success', message: 'Pass granted.');
    }

    public function revoke(int $passId, RevokePass $revoke): void
    {
        Gate::authorize('access-admin');

        $pass = Pass::query()->findOrFail($passId);

        $revoke->handle(auth()->user(), $pass, 'Revoked by admin.');

        unset($this->passes);
        $this->dispatch('toast', type: 'success', message: 'Pass revoked.');
    }

    private function status(Pass $pass): string
    {
        return match (true) {
            $pass->revoked_at !== null => 'Revoked',
            $pass->isActive() => 'Active',
            $pass->isQueued() => 'Queued',
            default => 'Ended',
        };
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Passes</h1>
            <p class="text-muted">Grant or revoke access. Purchases are activated by the Bachs webhook.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to Admin</a>
    </div>

    <form wire:submit="grant" class="card mt-8 p-5 md:p-6">
        <h2 class="text-lg font-bold">Grant a pass</h2>
        <p class="mt-1 text-sm text-muted">Use an email or username. A pass queues after any active pass.</p>

        <div class="mt-4 grid gap-4 sm:grid-cols-[1.4fr_1fr_auto] sm:items-end">
            <div>
                <label for="pass-learner" class="block text-sm font-medium text-fg">Learner</label>
                <input id="pass-learner" type="text" wire:model="learner" class="field mt-1.5" placeholder="email or username">
                @error('learner') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="pass-plan" class="block text-sm font-medium text-fg">Pass</label>
                <select id="pass-plan" wire:model="planId" class="field mt-1.5">
                    <option value="">Choose a pass</option>
                    @foreach ($this->plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                    @endforeach
                </select>
                @error('planId') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <x-ui.button type="submit" class="w-auto">Grant pass</x-ui.button>
        </div>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Learner</th>
                        <th class="px-4 py-3 font-semibold">Pass</th>
                        <th class="px-4 py-3 font-semibold">Starts</th>
                        <th class="px-4 py-3 font-semibold">Ends</th>
                        <th class="px-4 py-3 font-semibold">Source</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($this->passes as $pass)
                        <tr wire:key="admin-pass-{{ $pass->id }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $pass->user?->displayName() ?? 'Deleted user' }}</p>
                                <p class="text-xs text-muted">{{ $pass->user?->username }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $pass->plan?->name ?? 'Deleted pass' }}</td>
                            <td class="px-4 py-3 text-muted tabular-nums">{{ $pass->starts_at->timezone('Africa/Lagos')->format('j M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-muted tabular-nums">{{ $pass->ends_at->timezone('Africa/Lagos')->format('j M Y, H:i') }}</td>
                            <td class="px-4 py-3 text-muted">{{ str_replace('_', ' ', $pass->source) }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="match ($this->status($pass)) {
                                    'Active' => 'free',
                                    'Queued' => 'doc',
                                    'Revoked' => 'error',
                                    default => 'locked',
                                }">{{ $this->status($pass) }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    @if ($pass->revoked_at === null)
                                        <button
                                            type="button"
                                            wire:click="revoke({{ $pass->id }})"
                                            wire:confirm="Revoke this pass? The learner loses access immediately."
                                            class="text-sm font-medium text-danger-ink hover:underline"
                                        >
                                            Revoke
                                        </button>
                                    @else
                                        <span class="text-xs text-muted">Revoked</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-muted">No passes yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
