<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">{{ auth()->user()->role->label() }}</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight">
                Hi, {{ auth()->user()->name }}.
            </h1>
            <p class="max-w-2xl text-muted">
                This is your learning home. Your Builds, progress and Showcases will appear here as you start them.
            </p>
        </div>

        <x-ui.avatar :user="auth()->user()" size="size-14" />
    </div>

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Your learning</h2>
            <p class="mt-2 text-sm text-muted">
                Nothing in progress yet. Start with a Build when content is published.
            </p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <x-ui.button href="{{ route('settings') }}" variant="secondary" class="sm:w-auto">
                    Complete your profile
                </x-ui.button>
            </div>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Your account</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Username</dt>
                    <dd class="font-medium">&#64;{{ auth()->user()->username }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Email</dt>
                    <dd class="truncate font-medium">{{ auth()->user()->email }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Currency</dt>
                    <dd class="font-medium">{{ auth()->user()->preferred_currency->value }}</dd>
                </div>
            </dl>
            <div class="mt-4">
                <x-ui.button href="{{ route('settings') }}" variant="secondary" class="sm:w-auto">
                    Edit settings
                </x-ui.button>
            </div>
        </section>

        @if (auth()->user()->role === \App\Enums\Role::Learner)
            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Want to publish?</h2>
                <p class="mt-2 text-sm text-muted">
                    Approved Mentors publish Builds, Courses, Playlists and Paths. Apply when you are ready.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('mentor.apply') }}" variant="secondary" class="sm:w-auto">
                        Apply to be a Mentor
                    </x-ui.button>
                </div>
            </section>
        @endif

        @can('access-admin')
            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Admin</h2>
                <p class="mt-2 text-sm text-muted">
                    Review Mentor applications, edit platform settings and inspect the audit log.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('admin.dashboard') }}" variant="secondary" class="sm:w-auto">
                        Open admin
                    </x-ui.button>
                </div>
            </section>
        @endcan
    </div>
</div>
