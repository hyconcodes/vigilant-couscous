@props(['name', 'label', 'help' => null, 'required' => false, 'rows' => 5])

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

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('class')->class(['field field-area mt-1.5', 'field-error' => $hasError]) }}
    ></textarea>

    @if ($help && ! $hasError)
        <p id="{{ $name }}-help" class="mt-1.5 text-xs text-muted">{{ $help }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
    @enderror
</div>
