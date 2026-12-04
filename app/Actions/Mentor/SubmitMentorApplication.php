<?php

namespace App\Actions\Mentor;

use App\Enums\MentorApplicationStatus;
use App\Models\MentorApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SubmitMentorApplication
{
    /**
     * @param  array{pitch: string, expertise: string, sample_links?: array<int, string|null>}  $data
     */
    public function handle(User $user, array $data): MentorApplication
    {
        return DB::transaction(function () use ($user, $data): MentorApplication {
            $links = collect($data['sample_links'] ?? [])
                ->map(fn (?string $link) => is_string($link) ? trim($link) : null)
                ->filter()
                ->values()
                ->all();

            return $user->mentorApplication()->create([
                'pitch' => $data['pitch'],
                'expertise' => $data['expertise'],
                'sample_links' => $links,
                'status' => MentorApplicationStatus::Pending,
            ]);
        });
    }
}
