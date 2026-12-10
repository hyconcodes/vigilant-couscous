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

    @if ($type === 'password')
        <div class="relative mt-1.5">
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="password"
                @if ($required) required @endif
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($hasError) aria-invalid="true" @endif
                {{ $attributes->except('class')->class(['field pr-12', 'field-error' => $hasError]) }}
            >
            <button
                type="button"
                data-password-toggle="{{ $name }}"
                aria-label="Show password"
                aria-pressed="false"
                class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-control text-subtle transition hover:text-fg focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg"
            >
                <svg data-eye-open class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path>
                    <circle cx="12" cy="12" r="2.5"></circle>
                </svg>
                <svg data-eye-off class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="m3 3 18 18"></path>
                    <path d="M10.6 10.7A2.5 2.5 0 0 0 12 14.5c.7 0 1.3-.3 1.8-.7"></path>
                    <path d="M6.2 6.3C3.7 8 2 12 2 12s3.5 6 10 6c1.7 0 3.2-.4 4.5-1"></path>
                    <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 6 10 6a17 17 0 0 1-2.4 3.2"></path>
                </svg>
            </button>
        </div>
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->except('class')->class(['field mt-1.5', 'field-error' => $hasError]) }}
        >
    @endif

    @if ($help && ! $hasError)
        <p id="{{ $name }}-help" class="mt-1.5 text-xs text-muted">{{ $help }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
    @enderror
</div>
