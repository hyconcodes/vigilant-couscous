<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Plan;
use App\Support\Content\Slug;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $durationUnit = 'month';

    public string $durationValue = '1';

    public string $priceNgn = '';

    public string $priceUsd = '';

    public string $sortOrder = '0';

    public bool $isActive = true;

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->orderBy('sort_order')->orderBy('price_ngn_minor')->get();
    }

    public function edit(int $id): void
    {
        Gate::authorize('access-admin');

        $plan = Plan::query()->findOrFail($id);

        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->description = (string) $plan->description;
        $this->durationUnit = $plan->duration_unit;
        $this->durationValue = (string) $plan->duration_value;
        $this->priceNgn = MoneyFormatter::toMajor($plan->price_ngn_minor, \App\Enums\Currency::Ngn);
        $this->priceUsd = $plan->price_usd_minor
            ? MoneyFormatter::toMajor($plan->price_usd_minor, \App\Enums\Currency::Usd)
            : '';
        $this->sortOrder = (string) $plan->sort_order;
        $this->isActive = $plan->is_active;
    }

    public function save(RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'durationUnit' => ['required', Rule::in(['day', 'week', 'month'])],
            'durationValue' => ['required', 'integer', 'min:1', 'max:365'],
            'priceNgn' => ['required', 'string', 'max:30'],
            'priceUsd' => ['nullable', 'string', 'max:30'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:255'],
        ]);

        $ngn = MoneyFormatter::toMinor($validated['priceNgn'], \App\Enums\Currency::Ngn);
        $usd = $validated['priceUsd'] !== ''
            ? MoneyFormatter::toMinor($validated['priceUsd'], \App\Enums\Currency::Usd)
            : null;

        if ($ngn <= 0 || ($usd !== null && $usd <= 0)) {
            $this->addError('priceNgn', 'Prices must be greater than zero.');

            return;
        }

        $plan = $this->editingId ? Plan::query()->findOrFail($this->editingId) : new Plan;

        $plan->fill([
            'name' => trim($validated['name']),
            'description' => $validated['description'] !== '' ? trim($validated['description']) : null,
            'duration_unit' => $validated['durationUnit'],
            'duration_value' => (int) $validated['durationValue'],
            'price_ngn_minor' => $ngn,
            'price_usd_minor' => $usd,
            'is_active' => $this->isActive,
            'sort_order' => (int) $validated['sortOrder'],
        ]);

        if (! $plan->exists) {
            $plan->slug = Slug::unique($validated['name'], 'plans');
        }

        $plan->save();

        $audit->handle(auth()->user(), $plan->wasRecentlyCreated ? 'plan.created' : 'plan.updated', $plan, [
            'name' => $plan->name,
            'price_ngn_minor' => $plan->price_ngn_minor,
            'price_usd_minor' => $plan->price_usd_minor,
        ]);

        $this->resetForm();
        unset($this->plans);
        $this->dispatch('toast', type: 'success', message: 'Plan saved.');
    }

    public function toggleActive(int $id, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $plan = Plan::query()->findOrFail($id);
        $plan->forceFill(['is_active' => ! $plan->is_active])->save();

        $audit->handle(auth()->user(), 'plan.toggled', $plan, ['is_active' => $plan->is_active]);
        unset($this->plans);
        $this->dispatch('toast', type: 'success', message: $plan->is_active ? 'Plan activated.' : 'Plan paused.');
    }

    public function resetForm(): void
    {
        $this->reset('editingId', 'name', 'description', 'durationUnit', 'durationValue', 'priceNgn', 'priceUsd', 'sortOrder', 'isActive');
        $this->durationUnit = 'month';
        $this->durationValue = '1';
        $this->sortOrder = '0';
        $this->isActive = true;
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Subscription plans</h1>
            <p class="text-muted">Set durations and NGN/USD prices. Changes apply to new purchases only.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to Admin</a>
    </div>

    <form wire:submit="save" class="card mt-8 p-5 md:p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold">{{ $editingId ? 'Edit plan' : 'New plan' }}</h2>
            @if ($editingId)
                <button type="button" wire:click="resetForm" class="text-sm font-medium text-muted hover:text-fg">Cancel edit</button>
            @endif
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <label for="plan-name" class="block text-sm font-medium text-fg">Name *</label>
                <input id="plan-name" type="text" wire:model="name" class="field mt-1.5" placeholder="3 Months">
                @error('name') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-sort" class="block text-sm font-medium text-fg">Sort order</label>
                <input id="plan-sort" type="number" min="0" wire:model="sortOrder" class="field mt-1.5">
                @error('sortOrder') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="plan-description" class="block text-sm font-medium text-fg">Description</label>
                <input id="plan-description" type="text" wire:model="description" class="field mt-1.5" placeholder="Full access to every Praxcamp Build, Course, Playlist and Path.">
                @error('description') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-unit" class="block text-sm font-medium text-fg">Duration unit</label>
                <select id="plan-unit" wire:model="durationUnit" class="field mt-1.5">
                    <option value="day">Days</option>
                    <option value="week">Weeks</option>
                    <option value="month">Months</option>
                </select>
            </div>

            <div>
                <label for="plan-value" class="block text-sm font-medium text-fg">Duration value</label>
                <input id="plan-value" type="number" min="1" wire:model="durationValue" class="field mt-1.5">
                @error('durationValue') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-ngn" class="block text-sm font-medium text-fg">Price NGN *</label>
                <input id="plan-ngn" type="text" inputmode="decimal" wire:model="priceNgn" class="field mt-1.5" placeholder="25000">
                @error('priceNgn') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-usd" class="block text-sm font-medium text-fg">Price USD</label>
                <input id="plan-usd" type="text" inputmode="decimal" wire:model="priceUsd" class="field mt-1.5" placeholder="15.00">
                @error('priceUsd') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="isActive" class="size-4 rounded border-edge text-brand-600">
                Active
            </label>
        </div>

        <div class="mt-5">
            <x-ui.button type="submit" class="w-auto">
                {{ $editingId ? 'Update plan' : 'Create plan' }}
            </x-ui.button>
        </div>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Plan</th>
                        <th class="px-4 py-3 font-semibold">Duration</th>
                        <th class="px-4 py-3 text-right font-semibold">NGN</th>
                        <th class="px-4 py-3 text-right font-semibold">USD</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($this->plans as $plan)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $plan->name }}</p>
                                <p class="text-xs text-muted">{{ $plan->slug }}</p>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $plan->durationLabel() }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $plan->formattedPrice(\App\Enums\Currency::Ngn) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $plan->price_usd_minor ? $plan->formattedPrice(\App\Enums\Currency::Usd) : '—' }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="$plan->is_active ? 'free' : 'locked'">{{ $plan->is_active ? 'Active' : 'Paused' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $plan->id }})" class="text-sm font-medium text-brand-fg hover:underline">Edit</button>
                                    <button type="button" wire:click="toggleActive({{ $plan->id }})" class="text-sm font-medium text-muted hover:text-fg">{{ $plan->is_active ? 'Pause' : 'Activate' }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-muted">No plans yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
