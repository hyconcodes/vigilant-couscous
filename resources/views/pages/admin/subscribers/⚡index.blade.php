<?php

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function subscribers()
    {
        return NewsletterSubscriber::query()
            ->active()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('email', 'like', $term)
                        ->orWhere('name', 'like', $term);
                });
            })
            ->latest('subscribed_at')
            ->paginate(30);
    }

    #[Computed]
    public function total(): int
    {
        return NewsletterSubscriber::query()->active()->count();
    }
};
?>

<div class="mx-auto max-w-[1000px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Audience</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Learning tips subscribers</h1>
            <p class="text-muted">People who asked for learning tips and updates from the public footer.</p>
        </div>

        <a href="{{ route('admin.subscribers.export') }}" class="btn w-full md:w-auto">
            Export CSV
        </a>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <div class="card p-5">
            <p class="text-sm text-muted">Active subscribers</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $this->total }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-muted">Source</p>
            <p class="mt-2 text-lg font-semibold">Public footer</p>
        </div>
    </div>

    <section class="card mt-6 overflow-hidden">
        <div class="border-b border-line p-4 md:p-5">
            <x-ui.field
                name="subscriber_search"
                label="Search subscribers"
                wire:model.live.debounce.300ms="search"
                placeholder="Email or name"
            />
        </div>

        @if ($this->subscribers->isEmpty())
            <p class="p-6 text-sm text-muted">No active subscribers yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-chip/60 text-xs uppercase tracking-wide text-subtle">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Email</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Source</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Subscribed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->subscribers as $subscriber)
                            <tr wire:key="subscriber-{{ $subscriber->id }}" class="border-b border-line last:border-0">
                                <td class="px-4 py-3 font-medium text-fg">{{ $subscriber->email }}</td>
                                <td class="px-4 py-3 text-muted">{{ ucfirst($subscriber->source) }}</td>
                                <td class="px-4 py-3 text-muted tabular-nums">
                                    {{ $subscriber->subscribed_at?->format('M j, Y') ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line p-4">
                {{ $this->subscribers->links() }}
            </div>
        @endif
    </section>
</div>
