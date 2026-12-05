<?php

use App\Actions\Mentor\SubmitMentorApplication;
use App\Enums\MentorApplicationStatus;
use App\Enums\Role;
use App\Models\MentorApplication;
use Livewire\Component;

new class extends Component
{
    public ?int $applicationId = null;

    public string $applicationStatus = '';

    public ?string $reviewNote = null;

    public string $pitch = '';

    public string $expertise = '';

    /** @var array<int, string> */
    public array $sampleLinks = [''];

    public string $statusMessage = '';

    public function mount(): void
    {
        $application = auth()->user()->mentorApplication;

        if ($application) {
            $this->applicationId = $application->id;
            $this->applicationStatus = $application->status->value;
            $this->reviewNote = $application->note;
        }
    }

    public function addLink(): void
    {
        $this->sampleLinks[] = '';
    }

    public function removeLink(int $index): void
    {
        unset($this->sampleLinks[$index]);
        $this->sampleLinks = array_values($this->sampleLinks);

        if ($this->sampleLinks === []) {
            $this->sampleLinks = [''];
        }
    }

    public function submit(): void
    {
        $this->authorize('create', MentorApplication::class);

        $validated = $this->validate([
            'pitch' => ['required', 'string', 'min:50', 'max:2000'],
            'expertise' => ['required', 'string', 'min:10', 'max:1000'],
            'sampleLinks' => ['array', 'max:5'],
            'sampleLinks.*' => ['nullable', 'url', 'max:255'],
        ]);

        $application = app(SubmitMentorApplication::class)->handle(auth()->user(), [
            'pitch' => $validated['pitch'],
            'expertise' => $validated['expertise'],
            'sample_links' => $validated['sampleLinks'],
        ]);

        $this->applicationId = $application->id;
        $this->applicationStatus = $application->status->value;
        $this->statusMessage = 'Application sent. A Superadmin will review it.';
        $this->reset('pitch', 'expertise');
        $this->sampleLinks = [''];
    }
};
?>

<div class="mx-auto max-w-[820px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Mentor</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight">Apply to publish</h1>
        <p class="max-w-2xl text-muted">
            Approved Mentors can publish Builds, Courses, Playlists and Paths. Tell us what you teach and
            show a little of your work.
        </p>
    </div>

    @if (auth()->user()->role !== Role::Learner)
        <x-ui.alert tone="success" class="mt-6">
            You already have publishing access as {{ auth()->user()->role->label() }}.
        </x-ui.alert>
    @endif

    @if ($statusMessage !== '')
        <x-ui.alert tone="success" class="mt-6">{{ $statusMessage }}</x-ui.alert>
    @endif

    @if ($applicationId && $applicationStatus === MentorApplicationStatus::Pending->value)
        <section class="card mt-6 p-5">
            <h2 class="text-lg font-bold">Your application is pending</h2>
            <p class="mt-2 text-sm text-muted">
                A Superadmin will review it. You will keep learner access while you wait.
            </p>
        </section>
    @elseif ($applicationId && $applicationStatus === MentorApplicationStatus::Approved->value)
        <x-ui.alert tone="success" class="mt-6">
            Your Mentor application was approved. Your account now has publishing access.
        </x-ui.alert>
    @elseif ($applicationId && $applicationStatus === MentorApplicationStatus::Rejected->value)
        <x-ui.alert tone="warning" class="mt-6">
            Your last application was not approved.
            @if ($reviewNote)
                <span class="mt-1 block font-normal">{{ $reviewNote }}</span>
            @endif
            You can apply again below.
        </x-ui.alert>
    @endif

    @if (auth()->user()->role === Role::Learner)
        <form wire:submit="submit" class="card mt-6 space-y-4 p-5 md:p-6">
            <x-ui.textarea
                name="pitch"
                label="What will you teach?"
                wire:model="pitch"
                rows="5"
                help="At least 50 characters. Mention the topic and who it is for."
                required
            />

            <x-ui.textarea
                name="expertise"
                label="Your experience"
                wire:model="expertise"
                rows="4"
                help="A short summary of your background in this topic."
                required
            />

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium text-fg">Sample links</legend>
                <p class="text-xs text-muted">Up to 5 links to your work, portfolio or public profile.</p>

                @foreach ($sampleLinks as $index => $link)
                    <div class="flex items-start gap-2" wire:key="link-{{ $index }}">
                        <input
                            type="url"
                            wire:model="sampleLinks.{{ $index }}"
                            class="field mt-0 flex-1"
                            placeholder="https://"
                            aria-label="Sample link {{ $index + 1 }}"
                        >
                        <button
                            type="button"
                            wire:click="removeLink({{ $index }})"
                            class="icon-btn mt-0"
                            aria-label="Remove link {{ $index + 1 }}"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke-linecap="round"/></svg>
                        </button>
                    </div>
                    @error('sampleLinks.'.$index)
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                @endforeach

                @if (count($sampleLinks) < 5)
                    <button type="button" wire:click="addLink" class="text-sm font-medium text-brand-fg hover:underline">
                        Add another link
                    </button>
                @endif
            </fieldset>

            <x-ui.button type="submit" class="w-full md:w-auto" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">Send application</span>
                <span wire:loading wire:target="submit">Sending…</span>
            </x-ui.button>
        </form>
    @endif
</div>
