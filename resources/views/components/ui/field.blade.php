@props(['name', 'label', 'type' => 'text', 'help' => null, 'required' => false])

@php
    $hasError = $errors->has($name);
    $describedBy = $hasError ? $name.'-error' : ($help ? $name.'-help' : null);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-fg">
        {{ $label }}
        @if ($required)
            <span class="text-danger-ink" aria-hidden="true">*</span>
        @endif
    </label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($required) required @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('class')->class(['field mt-1.5', 'field-error' => $hasError]) }}
    >

    @if ($help && ! $hasError)
        <p id="{{ $name }}-help" class="mt-1.5 text-xs text-muted">{{ $help }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
    @enderror
</div>
