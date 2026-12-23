<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Support\Content\Slug;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $durationHours = '24';

    public string $priceNgn = '';

    public string $sortOrder = '0';

    public bool $isActive = true;

    public bool $isHighlighted = false;

    public bool $isEditingFlex = false;

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->with('planPrices')->orderBy('sort_order')->orderBy('id')->get();
    }

    public function edit(int $id): void
    {
        Gate::authorize('access-admin');

        $plan = Plan::query()->findOrFail($id);

        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->description = (string) $plan->description;
        $this->durationHours = (string) $plan->duration_hours;
        $this->priceNgn = ($amount = $plan->priceFor(Currency::Ngn)) !== null
            ? MoneyFormatter::toMajor($amount, Currency::Ngn)
            : '';
        $this->sortOrder = (string) $plan->sort_order;
        $this->isActive = $plan->is_active;
        $this->isHighlighted = $plan->is_highlighted;
        $this->isEditingFlex = $plan->isFlexPass();
    }

    public function save(RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'durationHours' => ['required', 'integer', 'min:1', 'max:8760'],
            'priceNgn' => ['required', 'string', 'max:30'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:255'],
        ]);

        $ngn = MoneyFormatter::toMinor($validated['priceNgn'], Currency::Ngn);

        $editingPlan = $this->editingId ? Plan::query()->find($this->editingId) : null;

        if ($editingPlan?->isFlexPass()) {
            $ngn = $editingPlan->priceFor(Currency::Ngn) ?? 0;
            $validated['durationHours'] = (string) $editingPlan->durationHours();
        }

        if ($ngn <= 0) {
            $this->addError('priceNgn', $editingPlan?->isFlexPass()
                ? 'Set the Day Pass price first; the Flex Pass derives from it.'
                : 'The price must be greater than zero.');

            return;
        }

        DB::transaction(function () use ($validated, $ngn, $audit): void {
            $plan = $this->editingId ? Plan::query()->findOrFail($this->editingId) : new Plan;

            $plan->fill([
                'name' => trim($validated['name']),
                'description' => $validated['description'] !== '' ? trim($validated['description']) : null,
                'duration_hours' => (int) $validated['durationHours'],
                'is_active' => $this->isActive,
                'is_highlighted' => $this->isHighlighted,
                'sort_order' => (int) $validated['sortOrder'],
            ]);

            if (! $plan->exists) {
                $plan->slug = Slug::unique($validated['name'], 'plans');
            }

            $plan->save();

            $price = PlanPrice::query()->firstOrNew([
                'plan_id' => $plan->id,
                'currency' => Currency::Ngn->value,
            ]);

            if ($price->exists && ($price->amount_minor !== $ngn || $plan->wasChanged('name'))) {
                $price->gateway_product_id = null;
                $price->gateway_environment = null;
            }

            $price->amount_minor = $ngn;
            $price->save();

            $audit->handle(auth()->user(), $plan->wasRecentlyCreated ? 'plan.created' : 'plan.updated', $plan, [
                'name' => $plan->name,
                'duration_hours' => $plan->duration_hours,
                'amount_minor' => $ngn,
                'currency' => Currency::Ngn->value,
            ]);
        });

        $this->resetForm();
        unset($this->plans);
        $this->dispatch('toast', type: 'success', message: 'Pass saved.');
    }

    public function toggleActive(int $id, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $plan = Plan::query()->findOrFail($id);
        $plan->forceFill(['is_active' => ! $plan->is_active])->save();

        $audit->handle(auth()->user(), 'plan.toggled', $plan, ['is_active' => $plan->is_active]);
        unset($this->plans);
        $this->dispatch('toast', type: 'success', message: $plan->is_active ? 'Pass activated.' : 'Pass paused.');
    }

    public function highlight(int $id, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        DB::transaction(function () use ($id, $audit): void {
            Plan::query()->whereKeyNot($id)->where('is_highlighted', true)->update(['is_highlighted' => false]);

            $plan = Plan::query()->findOrFail($id);
            $plan->forceFill(['is_highlighted' => ! $plan->is_highlighted])->save();

            $audit->handle(auth()->user(), 'plan.highlighted', $plan, ['is_highlighted' => $plan->is_highlighted]);
        });

        unset($this->plans);
        $this->dispatch('toast', type: 'success', message: 'Highlighted pass updated.');
    }

    public function resetForm(): void
    {
        $this->reset('editingId', 'name', 'description', 'durationHours', 'priceNgn', 'sortOrder', 'isActive', 'isHighlighted', 'isEditingFlex');
        $this->durationHours = '24';
        $this->sortOrder = '0';
        $this->isActive = true;
        $this->isHighlighted = false;
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Passes</h1>
            <p class="text-muted">Edit pass durations and NGN prices. Changes apply to new purchases only.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to Admin</a>
    </div>

    <form wire:submit="save" class="card mt-8 p-5 md:p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold">{{ $editingId ? 'Edit pass' : 'New pass' }}</h2>
            @if ($editingId)
                <button type="button" wire:click="resetForm" class="text-sm font-medium text-muted hover:text-fg">Cancel edit</button>
            @endif
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <label for="plan-name" class="block text-sm font-medium text-fg">Name *</label>
                <input id="plan-name" type="text" wire:model="name" class="field mt-1.5" placeholder="Day Pass">
                @error('name') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-sort" class="block text-sm font-medium text-fg">Sort order</label>
                <input id="plan-sort" type="number" min="0" wire:model="sortOrder" class="field mt-1.5">
                @error('sortOrder') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="plan-description" class="block text-sm font-medium text-fg">One line on the plan card</label>
                <input id="plan-description" type="text" wire:model="description" class="field mt-1.5" placeholder="24 hours of full access. Learn anything, at any hour that suits you.">
                @error('description') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-hours" class="block text-sm font-medium text-fg">Duration (hours) *</label>
                <input id="plan-hours" type="number" min="1" wire:model="durationHours" class="field mt-1.5" @readonly($isEditingFlex)>
                @error('durationHours') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan-ngn" class="block text-sm font-medium text-fg">Price (NGN) *</label>
                <input id="plan-ngn" type="text" inputmode="decimal" wire:model="priceNgn" class="field mt-1.5" placeholder="1,500" @readonly($isEditingFlex)>
                @error('priceNgn') <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
                @if ($isEditingFlex)
                    <p class="mt-1 text-xs text-muted">Derived from the Day Pass 24-hour price. Change it on the Day Pass.</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-4 pt-6">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="isActive" class="size-4 rounded border-edge text-brand-600">
                    Active
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="isHighlighted" class="size-4 rounded border-edge text-brand-600">
                    Highlighted
                </label>
            </div>
        </div>

        <div class="mt-5">
            <x-ui.button type="submit" class="w-auto">
                {{ $editingId ? 'Update pass' : 'Create pass' }}
            </x-ui.button>
        </div>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Pass</th>
                        <th class="px-4 py-3 font-semibold">Duration</th>
                        <th class="px-4 py-3 text-right font-semibold">NGN</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Highlighted</th>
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
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ $plan->formattedPrice(\App\Enums\Currency::Ngn) }}
                                @if ($plan->isFlexPass())
                                    <span class="block text-xs font-normal text-muted">per 24 hours</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="$plan->is_active ? 'free' : 'locked'">{{ $plan->is_active ? 'Active' : 'Paused' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                @if ($plan->is_highlighted)
                                    <x-ui.badge tone="doc">Highlighted</x-ui.badge>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $plan->id }})" class="text-sm font-medium text-brand-fg hover:underline">Edit</button>
                                    <button type="button" wire:click="toggleActive({{ $plan->id }})" class="text-sm font-medium text-muted hover:text-fg">{{ $plan->is_active ? 'Pause' : 'Activate' }}</button>
                                    <button type="button" wire:click="highlight({{ $plan->id }})" class="text-sm font-medium text-muted hover:text-fg">{{ $plan->is_highlighted ? 'Unhighlight' : 'Highlight' }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-muted">No passes yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
