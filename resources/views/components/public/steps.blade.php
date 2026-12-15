@props(['steps' => [], 'columns' => 4])

@php
    $grid = $columns === 3 ? 'md:grid-cols-3' : 'md:grid-cols-4';
@endphp

<ol @class(['relative space-y-7 border-l border-line pl-7 md:grid md:gap-6 md:space-y-0 md:border-l-0 md:pl-0', $grid])>
    @foreach ($steps as $step)
        <li class="relative">
            <span class="absolute -left-[47px] top-0 grid size-9 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-fg ring-4 ring-brand-100 md:static md:mb-4">
                {{ $loop->iteration }}
            </span>
            <h3 class="text-lg font-bold">{{ $step['title'] }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-muted">{{ $step['body'] }}</p>
        </li>
    @endforeach
</ol>
