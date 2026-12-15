@props(['title' => 'Tell us what you want to learn', 'lead' => 'We will point you to the right first step.'])

<x-public.section>
    <div class="wash rounded-card border border-line p-6 md:p-10">
        <div class="grid gap-6 md:grid-cols-[1fr_1.1fr] md:items-center">
            <div>
                <h2 class="text-[clamp(28px,3.5vw,40px)] font-bold leading-[1.1] tracking-[-0.02em]">{{ $title }}</h2>
                <p class="mt-3 text-lg text-muted">{{ $lead }}</p>
            </div>
            <div>
                <x-public.goal-box :id="'cta-goal-'.\Illuminate\Support\Str::random(8)" />
            </div>
        </div>
    </div>
</x-public.section>
