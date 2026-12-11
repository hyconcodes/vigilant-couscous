<?php

use App\Models\Plan;
use App\Support\Seo\PageMeta;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        PageMeta::share('Billing: Praxcamp', 'Your pass, receipts and renewal options.');
    }

    #[Computed]
    public function plans()
    {
        return Plan::query()->active()->orderBy('sort_order')->get();
    }

    public function choose(int $planId): void
    {
        $this->dispatch('toast', type: 'info', message: 'Pass checkout opens soon. Your account is ready when it does.');
    }
};
?>

<div class="mx-auto max-w-[900px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Billing</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Your pass</h1>
            <p class="text-muted">Current pass, queued pass and receipts. Passes never renew automatically.</p>
        </div>
        <x-ui.pass-status :show-empty="true" />
    </div>

    <section class="card mt-8 p-5 md:p-6">
        <h2 class="text-lg font-bold">Current pass</h2>
        <p class="mt-2 text-sm text-muted">
            You do not have an active pass. Your first Build is free, and free-preview Steps stay open.
        </p>
        <p class="mt-1 text-sm text-muted">
            Your Showcases, Portfolio and saved answers are yours, always.
        </p>
    </section>

    <section class="card mt-4 p-5 md:p-6">
        <h2 class="text-lg font-bold">Queued pass</h2>
        <p class="mt-2 text-sm text-muted">No pass is waiting. A new pass starts when the current one ends.</p>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-bold">Pick a pass</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($this->plans as $plan)
                <x-ui.plan-card :plan="$plan" :action="'choose('.$plan->id.')'" />
            @endforeach
        </div>
        <p class="mt-4 text-sm text-muted">
            Passes don't renew automatically. Your Showcases and Portfolio stay yours, always.
        </p>
    </section>

    <section class="card mt-8 p-5 md:p-6">
        <h2 class="text-lg font-bold">Receipts</h2>
        <p class="mt-2 text-sm text-muted">Your receipts will appear here after a pass is confirmed.</p>
    </section>
</div>
