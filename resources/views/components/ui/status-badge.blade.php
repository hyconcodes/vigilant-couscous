@props(['status'])

@php
    $value = $status instanceof \App\Enums\BuildStatus
        ? $status
        : \App\Enums\BuildStatus::from($status);

    $tone = match ($value) {
        \App\Enums\BuildStatus::Published => 'free',
        \App\Enums\BuildStatus::PendingReview => 'paid',
        \App\Enums\BuildStatus::Declined => 'error',
        \App\Enums\BuildStatus::Unpublished => 'ai',
        \App\Enums\BuildStatus::Suspended => 'error',
        default => 'locked',
    };
@endphp

<x-ui.badge :tone="$tone">{{ $value->label() }}</x-ui.badge>
