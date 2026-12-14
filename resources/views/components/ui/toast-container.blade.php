@persist('toasts')
<div
    x-data
    x-on:toast.window="$store.toasts.push($event.detail)"
    aria-live="polite"
    aria-atomic="true"
    @class([
        'pointer-events-none fixed inset-x-4 z-[60] flex flex-col items-stretch',
        'bottom-24 md:bottom-6 md:inset-x-auto md:right-6 md:w-96' => auth()->check(),
        'bottom-6 md:bottom-6 md:inset-x-auto md:right-6 md:w-96' => ! auth()->check(),
    ])
>
    <div
        x-show="$store.toasts.current"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-2 opacity-0"
        x-bind:role="$store.toasts.current?.type === 'error' ? 'alert' : 'status'"
        class="pointer-events-auto overflow-hidden rounded-card border border-line bg-raised shadow-lift"
        x-cloak
    >
        <div class="flex items-start gap-3 p-4">
            <span
                class="grid size-9 shrink-0 place-items-center rounded-full"
                aria-hidden="true"
                x-bind:class="{
                    'bg-success-soft text-success-ink': $store.toasts.current?.type === 'success',
                    'bg-danger-soft text-danger-ink': $store.toasts.current?.type === 'error',
                    'bg-amber-soft text-amber-ink': $store.toasts.current?.type === 'warning',
                    'bg-chip text-fg-soft': $store.toasts.current?.type === 'info',
                }"
            >
                <svg x-show="$store.toasts.current?.type === 'success'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <svg x-show="$store.toasts.current?.type === 'error'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 8v5M12 16.5v.5" stroke-linecap="round" />
                    <circle cx="12" cy="12" r="9" />
                </svg>
                <svg x-show="$store.toasts.current?.type === 'warning'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 3 2.5 20h19z" stroke-linejoin="round" />
                    <path d="M12 9v4M12 16.5v.5" stroke-linecap="round" />
                </svg>
                <svg x-show="$store.toasts.current?.type === 'info'" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 11v5M12 7.5v.5" stroke-linecap="round" />
                </svg>
            </span>

            <div class="min-w-0 flex-1">
                <p class="sr-only" x-text="$store.toasts.current?.type"></p>
                <p class="text-sm font-semibold text-fg" x-text="$store.toasts.current?.title"></p>
                <p class="mt-0.5 text-sm text-muted" x-text="$store.toasts.current?.message"></p>

                <a
                    x-show="$store.toasts.current?.actionLabel && $store.toasts.current?.actionUrl"
                    x-bind:href="$store.toasts.current?.actionUrl"
                    x-text="$store.toasts.current?.actionLabel"
                    class="mt-2 inline-flex min-h-9 items-center text-sm font-medium text-brand-fg underline underline-offset-2"
                ></a>
            </div>

            <button
                type="button"
                x-on:click="$store.toasts.dismiss($store.toasts.current?.id)"
                class="icon-btn"
                aria-label="Dismiss notification"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                </svg>
            </button>
        </div>
    </div>
</div>
@endpersist
