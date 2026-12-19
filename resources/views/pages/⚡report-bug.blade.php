<?php

use App\Actions\Support\SubmitBugReport;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $subject = '';

    public string $description = '';

    public string $errorOutput = '';

    public string $pageUrl = '';

    public $screenshot = null;

    public bool $submitted = false;

    public function mount(): void
    {
        $referer = (string) request()->headers->get('referer', '');

        $this->pageUrl = $referer !== '' ? mb_substr($referer, 0, 2048) : (string) url()->current();
    }

    public function submit(SubmitBugReport $submit): void
    {
        $validated = $this->validate([
            'subject' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'errorOutput' => ['nullable', 'string', 'max:20000'],
            'pageUrl' => ['nullable', 'string', 'max:2048'],
            'screenshot' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:30720'],
        ]);

        $submit->handle(
            auth()->user(),
            [
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'error_output' => $validated['errorOutput'],
                'page_url' => $validated['pageUrl'],
                'user_agent' => (string) request()->userAgent(),
            ],
            $this->screenshot,
        );

        $this->reset('subject', 'description', 'errorOutput', 'screenshot');
        $this->submitted = true;

        $this->dispatch('toast', type: 'success', message: 'Thanks — your report was sent to the team.');
    }

    public function reportAnother(): void
    {
        $this->submitted = false;
        $this->resetValidation();
    }
};
?>

<div class="mx-auto max-w-[720px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Support</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Report a bug</h1>
        <p class="text-muted">
            Something broken, confusing or not right? Tell us what happened and we will look at it.
        </p>
    </div>

    @if ($submitted)
        <div class="card mt-8 p-6">
            <h2 class="text-lg font-bold">Report received</h2>
            <p class="mt-2 text-sm text-muted">
                Thank you. The team can see your report with your account details and the page you were on.
                If we need more information we will email {{ auth()->user()->email }}.
            </p>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <x-ui.button href="{{ route('me') }}" wire:navigate variant="secondary" class="w-auto">Back to dashboard</x-ui.button>
                <button type="button" wire:click="reportAnother" class="text-sm font-medium text-brand-fg hover:underline">
                    Report another bug
                </button>
            </div>
        </div>
    @else
        <form wire:submit="submit" class="card mt-8 space-y-5 p-5 md:p-6">
            <x-ui.field
                name="subject"
                label="Short title"
                wire:model="subject"
                maxlength="120"
                placeholder="Checkpoint did not save on Step 2"
                required
            />

            <label class="block">
                <span class="text-sm font-medium text-fg">
                    What happened <span class="text-danger-ink" aria-hidden="true">*</span>
                </span>
                <textarea
                    wire:model="description"
                    rows="5"
                    maxlength="5000"
                    required
                    placeholder="What were you doing, what did you expect, and what happened instead?"
                    @class([
                        'field field-area mt-1.5',
                        'field-error' => $errors->has('description'),
                    ])
                ></textarea>
                @error('description')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-fg">Error message or output <span class="text-muted">(optional)</span></span>
                <textarea
                    wire:model="errorOutput"
                    rows="4"
                    maxlength="20000"
                    spellcheck="false"
                    placeholder="Paste the exact error text here"
                    @class([
                        'field field-area mt-1.5 font-mono text-[13px]',
                        'field-error' => $errors->has('errorOutput'),
                    ])
                ></textarea>
                @error('errorOutput')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </label>

            <div>
                <label for="bug-screenshot" class="block text-sm font-medium text-fg">
                    Screenshot <span class="text-muted">(optional)</span>
                </label>
                <input
                    id="bug-screenshot"
                    type="file"
                    wire:model="screenshot"
                    accept="image/png,image/jpeg,image/webp"
                    @class([
                        'field mt-1.5 file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-1.5 file:text-sm file:font-medium',
                        'field-error' => $errors->has('screenshot'),
                    ])
                >
                <p class="mt-1.5 text-xs text-muted">PNG, JPG or WebP, up to 30 MB. Only you and the team can see it.</p>

                @error('screenshot')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror

                <div wire:loading wire:target="screenshot" class="mt-2 text-xs text-muted">Uploading…</div>
            </div>

            <label class="block">
                <span class="text-sm font-medium text-fg">Page</span>
                <input type="text" wire:model="pageUrl" maxlength="2048" class="field mt-1.5 text-sm text-muted">
                <span class="mt-1.5 block text-xs text-muted">We capture this automatically, but you can correct it.</span>
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Send report</span>
                    <span wire:loading wire:target="submit">Sending…</span>
                </x-ui.button>

                <a href="{{ route('me') }}" wire:navigate class="text-sm font-medium text-muted hover:text-fg">Cancel</a>
            </div>
        </form>
    @endif
</div>