<?php

namespace App\Actions\Studio;

use App\Enums\PublisherGuideResponse;
use App\Models\PublisherGuideAcknowledgement;
use App\Models\User;

final class RecordPublisherGuideResponse
{
    public function handle(User $user, PublisherGuideResponse $response, string $version = 'v1'): PublisherGuideAcknowledgement
    {
        return PublisherGuideAcknowledgement::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'status' => $response,
                'version' => $version,
                'acknowledged_at' => now(),
            ],
        );
    }
}
