@props([
    'name' => 'code',
    'label' => '6-digit code',
    'length' => 6,
    'value' => '',
    'help' => null,
    'required' => false,
])

@php
    $hasError = $errors->has($name);
    $describedBy = $hasError ? $name.'-error' : ($help ? $name.'-help' : null);
@endphp

<div
    x-data="otpInput({ length: {{ (int) $length }}, initial: @js((string) $value) })"
    {{ $attributes->only('class') }}
>
    <label for="{{ $name }}-digit-0" class="block text-sm font-medium text-fg">
        {{ $label }}
        @if ($required)
            <span class="text-danger-ink" aria-hidden="true">*</span>
        @endif
    </label>

    {{-- The single source of truth for Livewire. The boxes below write into it. --}}
    <input type="hidden" x-ref="value" wire:model="{{ $name }}">

    <div class="mt-1.5 flex gap-2" role="group" aria-label="{{ $label }}">
        @for ($i = 0; $i < (int) $length; $i++)
            <input
                type="text"
                id="{{ $name }}-digit-{{ $i }}"
                x-ref="digit{{ $i }}"
                x-model="digits[{{ $i }}]"
                @input="onInput({{ $i }}, $event)"
                @keydown="onKeydown({{ $i }}, $event)"
                @paste="onPaste($event)"
                inputmode="numeric"
                pattern="[0-9]*"
                @if ($i === 0) autocomplete="one-time-code" @else autocomplete="off" @endif
                aria-label="Digit {{ $i + 1 }} of {{ $length }}"
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($hasError) aria-invalid="true" @endif
                @class([
                    'h-14 w-11 rounded-control border border-edge bg-canvas text-center text-xl font-semibold tabular-nums text-fg caret-brand-fg focus:border-brand-fg focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-fg md:h-12',
                    'border-danger-bright' => $hasError,
                ])
            >
        @endfor
    </div>

    @if ($help && ! $hasError)
        <p id="{{ $name }}-help" class="mt-1.5 text-xs text-muted">{{ $help }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
    @enderror
</div>
