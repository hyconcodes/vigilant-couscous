<?php

use App\Actions\Community\ToggleFollow;
use App\Models\User;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public bool $following = false;

    public int $followers = 0;

    public int $followingCount = 0;

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->followers = $user->followers()->count();
        $this->followingCount = $user->following()->count();
        $this->following = auth()->check() && auth()->user()->isFollowing($user);
    }

    public function toggle(ToggleFollow $toggle): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        try {
            $this->following = $toggle->handle(auth()->user(), $this->user);
        } catch (\InvalidArgumentException $exception) {
            $this->addError('follow', $exception->getMessage());

            return;
        }

        $this->followers = $this->user->followers()->count();
        $this->followingCount = $this->user->following()->count();
        $this->dispatch('toast', type: 'success', message: $this->following ? 'Following '.$this->user->name.'.' : 'Unfollowed '.$this->user->name.'.');
    }
};
?>

<div class="flex items-center gap-3">
    <span class="text-sm text-muted tabular-nums">{{ $followers }} {{ \Illuminate\Support\Str::plural('follower', $followers) }} · {{ $followingCount }} following</span>

    @auth
        @if (auth()->id() !== $user->id)
            <x-ui.button type="button" wire:click="toggle" wire:loading.attr="disabled" wire:target="toggle" variant="secondary" class="w-auto">
                {{ $following ? 'Following' : 'Follow' }}
            </x-ui.button>
        @endif
    @else
        <x-ui.button href="{{ route('login') }}" wire:navigate variant="secondary" class="w-auto">Follow</x-ui.button>
    @endauth

    @error('follow') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
</div>
