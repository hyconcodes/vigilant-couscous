<?php

namespace App\Actions\Community;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class RecordActivity
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function handle(User $user, ActivityType $type, Model $subject, array $metadata = []): Activity
    {
        return Activity::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'type' => $type->value,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
            ],
            ['metadata' => $metadata === [] ? null : $metadata],
        );
    }
}
