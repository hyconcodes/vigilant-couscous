<?php

use App\Actions\Studio\RecordPublisherGuideResponse;
use App\Enums\PublisherGuideResponse;
use App\Models\PublisherGuideAcknowledgement;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public ?PublisherGuideAcknowledgement $acknowledgement = null;

    public function mount(): void
    {
        Gate::authorize('access-studio');

        $this->acknowledgement = auth()->user()->publisherGuideAcknowledgement()->first();
    }

    public function agree(RecordPublisherGuideResponse $record): void
    {
        Gate::authorize('access-studio');

        $this->acknowledgement = $record->handle(auth()->user(), PublisherGuideResponse::Agreed);
        $this->dispatch('toast', type: 'success', message: 'Thanks. Your publisher guide response is saved. You can reopen this page anytime.');
    }

    public function decline(RecordPublisherGuideResponse $record): void
    {
        Gate::authorize('access-studio');

        $this->acknowledgement = $record->handle(auth()->user(), PublisherGuideResponse::Declined);
        $this->dispatch('toast', type: 'info', message: 'Saved. Studio is still open, and you can read or change this anytime.');
    }
};
?>

<div class="mx-auto max-w-[1120px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-3xl space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="chip">Studio</span>
                <span class="chip">Publisher guide</span>
                @if ($acknowledgement)
                    <x-ui.badge :tone="$acknowledgement->status === PublisherGuideResponse::Agreed ? 'free' : 'locked'">
                        {{ $acknowledgement->status->label() }}
                    </x-ui.badge>
                @endif
            </div>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">What makes up Praxcamp</h1>
            <p class="text-muted">
                Read this before you publish. It explains the pieces, how to write a Course, and how Beth can help you.
                You can reopen this page from Studio at any time.
            </p>
        </div>

        <x-ui.button href="{{ route('studio.dashboard') }}" wire:navigate variant="secondary" class="w-auto">
            Back to Studio
        </x-ui.button>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_280px] lg:items-start">
        <div class="space-y-6">
            <section id="platform" class="card scroll-mt-24 p-5 md:p-6">
                <h2 class="text-xl font-bold">What Praxcamp is</h2>
                <div class="mt-3 space-y-3 text-sm leading-relaxed text-muted">
                    <p>
                        Praxcamp is project-based learning. Learners work through small, doable Steps, build something real,
                        record their Checkpoint answers, then publish a Showcase to their Portfolio.
                    </p>
                    <p>
                        You publish the structure: Builds, Courses, Playlists and Paths. Learners do the work.
                        Their Showcases are <strong class="text-fg">learner-documented</strong>; your content is the guide, not a certificate.
                    </p>
                </div>
            </section>

            <section id="pieces" class="card scroll-mt-24 p-5 md:p-6">
                <h2 class="text-xl font-bold">The pieces</h2>
                <p class="mt-1 text-sm text-muted">Use these words in the Studio and in your copy.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-bold">Build</h3>
                        <p class="mt-1 text-sm text-muted">A hands-on project made of Steps. It is the core unit learners start and finish.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-bold">Step</h3>
                        <p class="mt-1 text-sm text-muted">One action, usually 5–20 minutes. Steps hold teaching blocks and end with a required Checkpoint.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-bold">Checkpoint</h3>
                        <p class="mt-1 text-sm text-muted">A required learner response: reflection, short answer, link or confirmation. It is proof of doing.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-bold">Course</h3>
                        <p class="mt-1 text-sm text-muted">An ordered sequence of Builds that takes a learner through a larger outcome.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-bold">Playlist</h3>
                        <p class="mt-1 text-sm text-muted">An ordered collection of Builds and Courses around a theme. No phases.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-bold">Path</h3>
                        <p class="mt-1 text-sm text-muted">A goal with phases. Each phase lists Builds, Courses or Playlists with a short “why this next” line.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4 sm:col-span-2">
                        <h3 class="font-bold">Showcase and Portfolio</h3>
                        <p class="mt-1 text-sm text-muted">The learner’s own summary, skills and evidence from a completed Build. Public, unlisted or private, chosen by them.</p>
                    </div>
                </div>
            </section>

            <section id="course" class="card scroll-mt-24 p-5 md:p-6">
                <h2 class="text-xl font-bold">How to write a Course</h2>
                <ol class="rail mt-5">
                    <li class="rail-item" data-state="current">
                        <p class="font-semibold">Choose one outcome and audience</p>
                        <p class="mt-1 text-sm text-muted">Example: “A beginner can ship a responsive portfolio page.” Pick the topic and level.</p>
                    </li>
                    <li class="rail-item" data-state="todo">
                        <p class="font-semibold">Build the Builds first</p>
                        <p class="mt-1 text-sm text-muted">Each Build should produce visible work. Add 3–6 Steps, teaching blocks, and a required Checkpoint at the end.</p>
                    </li>
                    <li class="rail-item" data-state="todo">
                        <p class="font-semibold">Publish each Build</p>
                        <p class="mt-1 text-sm text-muted">Only published Builds can go inside a Course. Use Preview and the publish checklist before moving on.</p>
                    </li>
                    <li class="rail-item" data-state="todo">
                        <p class="font-semibold">Create the Course and order the Builds</p>
                        <p class="mt-1 text-sm text-muted">Use published Builds you own. The bundle rule grants access only to included items from the same publisher.</p>
                    </li>
                    <li class="rail-item" data-state="todo">
                        <p class="font-semibold">Set topic, level, access and price</p>
                        <p class="mt-1 text-sm text-muted">Free or paid. Paid Courses need an NGN and/or USD price before publishing.</p>
                    </li>
                    <li class="rail-item" data-state="todo">
                        <p class="font-semibold">Review, publish and maintain</p>
                        <p class="mt-1 text-sm text-muted">Open the public page. Fix anything confusing. Unpublishing never removes access for learners who already own it.</p>
                    </li>
                </ol>
            </section>

            <section id="quality" class="card scroll-mt-24 p-5 md:p-6">
                <h2 class="text-xl font-bold">What good content looks like</h2>
                <ul class="mt-3 grid gap-2 text-sm text-muted sm:grid-cols-2">
                    <li>One idea per Step, with a clear action.</li>
                    <li>Runnable code, real examples and no lorem ipsum.</li>
                    <li>Every Step ends with a required Checkpoint.</li>
                    <li>Accessible copy, headings and links.</li>
                    <li>Honest outcomes: no job or salary promises.</li>
                    <li>No harmful cyber, medical, legal or financial advice.</li>
                    <li>Free and paid items always show their access clearly.</li>
                    <li>AI drafts are reviewed by a human before publishing.</li>
                </ul>
            </section>

            <section id="beth" class="card scroll-mt-24 p-5 md:p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold">How Beth can help you</h2>
                    <x-ui.badge tone="ai">AI-assisted</x-ui.badge>
                </div>
                <p class="mt-2 text-sm text-muted">
                    Beth is Praxcamp’s learning companion. In Studio she works as an editorial assistant, not a publisher.
                </p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-semibold">Draft a Build</h3>
                        <p class="mt-1 text-sm text-muted">On the New Build page, describe the outcome. Beth drafts an editable Build with Steps and blocks.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-semibold">Write or rewrite a Step</h3>
                        <p class="mt-1 text-sm text-muted">In the Build editor, generate blocks for the selected Step or ask Beth to simplify and improve it.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-semibold">Learner support</h3>
                        <p class="mt-1 text-sm text-muted">Learners can highlight text in a Step and ask Beth to explain it, break it down or give step-by-step help.</p>
                    </div>
                    <div class="rounded-control border border-line bg-canvas p-4">
                        <h3 class="font-semibold">Human review</h3>
                        <p class="mt-1 text-sm text-muted">Every AI draft is labelled AI-assisted. You edit it, check it, and publish it yourself. Beth never publishes.</p>
                    </div>
                </div>

                <div class="mt-4 rounded-control bg-brand-50 px-4 py-3 text-sm text-brand-fg">
                    Beth drafts from your brief and the learner’s own work. She does not invent learner progress or outcomes.
                    Your daily publisher assist quota is set by the platform.
                </div>
            </section>

            <section id="publishing" class="card scroll-mt-24 p-5 md:p-6">
                <h2 class="text-xl font-bold">Publishing and access</h2>
                <div class="mt-3 space-y-3 text-sm leading-relaxed text-muted">
                    <p>
                        Approved Mentors publish freely after review. The superadmin can unpublish anything.
                        Every publish checklist checks title, summary, topic, level, at least one item, and prices for paid items.
                    </p>
                    <p>
                        A paid container grants access to the container and its included items owned by the same publisher,
                        as they exist at purchase time. Another publisher’s paid item stays separately priced.
                    </p>
                    <p>
                        Learners keep access after you unpublish. Deleting content with orders is a soft delete.
                    </p>
                </div>
            </section>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24">
            <section class="card p-5">
                <h2 class="text-lg font-bold">On this page</h2>
                <nav class="mt-3 flex flex-col gap-1 text-sm" aria-label="Publisher guide sections">
                    <a href="#platform" class="rounded-control px-2 py-1.5 text-muted hover:bg-chip hover:text-fg">What Praxcamp is</a>
                    <a href="#pieces" class="rounded-control px-2 py-1.5 text-muted hover:bg-chip hover:text-fg">The pieces</a>
                    <a href="#course" class="rounded-control px-2 py-1.5 text-muted hover:bg-chip hover:text-fg">How to write a Course</a>
                    <a href="#quality" class="rounded-control px-2 py-1.5 text-muted hover:bg-chip hover:text-fg">What good looks like</a>
                    <a href="#beth" class="rounded-control px-2 py-1.5 text-muted hover:bg-chip hover:text-fg">How Beth helps</a>
                    <a href="#publishing" class="rounded-control px-2 py-1.5 text-muted hover:bg-chip hover:text-fg">Publishing and access</a>
                </nav>
            </section>

            <section id="agree" class="card scroll-mt-24 p-5">
                <h2 class="text-lg font-bold">Your response</h2>

                @if ($acknowledgement)
                    <p class="mt-2 rounded-control bg-chip px-3 py-2 text-sm text-muted">
                        You {{ $acknowledgement->status === PublisherGuideResponse::Agreed ? 'agreed' : 'declined' }} on {{ $acknowledgement->acknowledged_at?->format('j M Y') }}.
                    </p>
                @endif

                <p class="mt-3 text-sm text-muted">
                    By agreeing, you confirm you understand how the pieces fit together, will review AI drafts before publishing,
                    and will publish honest, safe content. Declining does not block Studio, and you can change your answer anytime.
                </p>

                <div class="mt-4 space-y-2">
                    <x-ui.button type="button" wire:click="agree" wire:loading.attr="disabled" wire:target="agree" class="w-full">
                        {{ $acknowledgement?->status === PublisherGuideResponse::Agreed ? 'Agree again' : 'I agree' }}
                    </x-ui.button>

                    @if ($acknowledgement?->status === PublisherGuideResponse::Agreed)
                        <button type="button" wire:click="decline" class="w-full text-sm font-medium text-muted hover:text-fg">
                            Decline instead
                        </button>
                    @else
                        <x-ui.button type="button" wire:click="decline" variant="secondary" class="w-full">
                            {{ $acknowledgement?->status === PublisherGuideResponse::Declined ? 'Decline again' : 'Decline for now' }}
                        </x-ui.button>
                    @endif
                </div>

                <p class="mt-3 text-xs text-muted">You can reopen this page from Studio anytime.</p>
            </section>
        </aside>
    </div>
</div>
