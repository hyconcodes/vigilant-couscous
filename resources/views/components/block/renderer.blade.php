@props(['block'])

@if (is_array($block) && ! empty($block['type']))
    @php($data = is_array($block['data'] ?? null) ? $block['data'] : [])

    @switch($block['type'])
        @case('text')
            <x-block.text :data="$data" />
            @break

        @case('image')
            <x-block.image :data="$data" />
            @break

        @case('video')
            <x-block.video :data="$data" />
            @break

        @case('code')
            <x-block.code :data="$data" />
            @break

        @case('callout')
            <x-block.callout :data="$data" />
            @break

        @case('checkpoint')
            <x-block.checkpoint :data="$data" :preview="true" />
            @break
    @endswitch
@endif
