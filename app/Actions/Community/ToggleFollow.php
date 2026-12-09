<?php

namespace App\Actions\Community;

use App\Models\User;
use App\Support\Notifications\PushNotifier;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ToggleFollow
{
    public function __construct(private readonly PushNotifier $push) {}

    public function handle(User $follower, User $following): bool
    {
        if ($follower->is($following)) {
            throw new InvalidArgumentException('You cannot follow yourself.');
        }

        $isFollowing = DB::transaction(function () use ($follower, $following): bool {
            $existing = $follower->following()->whereKey($following->id)->first();

            if ($existing) {
                $follower->following()->detach($following->id);

                return false;
            }

            $follower->following()->attach($following->id);

            return true;
        });

        if ($isFollowing) {
            $this->push->send(
                $following,
                'new_follower',
                'New follower',
                $follower->name.' started following you.',
                route('portfolio.show', $follower->username),
            );
        }

        return $isFollowing;
    }
}
