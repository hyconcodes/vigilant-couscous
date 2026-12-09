<?php

use App\Actions\Community\ReportContent;
use App\Enums\ReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public $reportable;

    public bool $open = false;

    public string $reason = 'spam';

    public string $details = '';

    public function mount(Model $reportable): void
    {
        $this->reportable = $reportable;
    }

    public function openModal(): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $this->open = true;
        $this->reason = 'spam';
        $this->details = '';
        $this->resetErrorBag();
    }

    public function closeModal(): void
    {
        $this->open = false;
    }

    public function report(ReportContent $report): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $validated = $this->validate([
            'reason' => ['required', Rule::in(ReportReason::values())],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $key = 'report:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('details', 'You are reporting too quickly. Try again in a minute.');

            return;
        }

        RateLimiter::hit($key, 60);

        try {
            $report->handle(
                auth()->user(),
                $this->reportable,
                ReportReason::from($validated['reason']),
                $validated['details'] ?? null,
            );
        } catch (\InvalidArgumentException $exception) {
            $this->addError('details', $exception->getMessage());

            return;
        }

        $this->open = false;
        $this->dispatch('toast', type: 'success', message: 'Report sent to the moderators.');
    }
};
?>

<div>
    <button type="button" wire:click="openModal" class="text-xs font-medium text-muted hover:text-danger-ink">
        Report
    </button>

    @if ($open)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-scrim p-4 md:items-center" role="dialog" aria-modal="true" aria-labelledby="report-title">
            <div class="card w-full max-w-md p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="report-title" class="text-lg font-bold">Report content</h2>
                        <p class="mt-1 text-sm text-muted">Moderators will review this. Your name is not shown to the author.</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="icon-btn" aria-label="Close report form">×</button>
                </div>

                <form wire:submit="report" class="mt-4 space-y-3">
                    <fieldset>
                        <legend class="text-sm font-medium text-fg">Why are you reporting this?</legend>
                        <div class="mt-2 space-y-2">
                            @foreach (ReportReason::cases() as $option)
                                <label @class(['flex cursor-pointer items-center gap-2 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $reason === $option->value, 'border-edge bg-canvas' => $reason !== $option->value])>
                                    <input type="radio" wire:model.live="reason" value="{{ $option->value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                                    <span class="text-sm">{{ $option->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <x-ui.textarea name="details" label="Anything else?" wire:model="details" rows="3" help="Optional. Add context for the moderator." />

                    @error('details') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror

                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="report" variant="secondary" class="w-auto">Send report</x-ui.button>
                        <button type="button" wire:click="closeModal" class="text-sm font-medium text-muted hover:text-fg">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
