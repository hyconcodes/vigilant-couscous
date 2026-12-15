@props(['id' => null, 'tone' => 'default'])

@php
    $tones = [
        'default' => '',
        'canvas' => 'border-y border-line bg-canvas',
        'wash' => 'wash',
    ];
@endphp

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class(['scroll-mt-24', $tones[$tone] ?? '']) }}>
    <div class="mx-auto max-w-[1120px] px-4 py-14 md:px-8 md:py-[88px]">
        {{ $slot }}
    </div>
</section>
