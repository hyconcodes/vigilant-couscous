@props(['id' => null, 'button' => 'Start learning'])

@php
    $fieldId = $id ?? 'goal-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
    $hasError = $errors->has('goal');
@endphp

@auth
    <div class="rounded-card border border-line bg-canvas p-5 shadow-soft md:p-6">
        <p class="text-sm text-muted">You are already signed in. Pick up where you left off.</p>
        <x-ui.button href="{{ route('me') }}" class="mt-4 w-auto">
            Continue learning
        </x-ui.button>
    </div>
@else
    <form method="POST" action="{{ route('goal.capture') }}" class="w-full">
        @csrf

        <label for="{{ $fieldId }}" class="block text-sm font-semibold text-fg">
            What do you want to learn?
        </label>

        <div class="mt-2 flex flex-col gap-3 sm:flex-row">
            <input
                id="{{ $fieldId }}"
                name="goal"
                type="text"
                value="{{ old('goal') }}"
                minlength="3"
                maxlength="160"
                required
                data-goal-input
                placeholder="For example: build my first website"
                @if ($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" autofocus @endif
                {{ $attributes->class(['field mt-0 sm:flex-1', 'field-error' => $hasError]) }}
            >

            <x-ui.button type="submit" class="w-full sm:w-auto">
                {{ $button }}
            </x-ui.button>
        </div>

        @error('goal')
            <p id="{{ $fieldId }}-error" class="mt-2 text-sm font-medium text-danger-ink" role="alert">
                {{ $message }}
            </p>
        @enderror

        <p class="mt-3 text-sm text-muted">
            Free to start. Your first Build is free.
        </p>

        <div class="mt-4">
            <x-ui.google-button :public="true" />
        </div>
    </form>
@endauth
