<?php

namespace App\Ai;

use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\SettingKey;
use App\Models\AiGeneration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class AiQuota
{
    public function limit(AiGenerationKind $kind): ?int
    {
        $key = match ($kind->quotaGroup()) {
            'learner_build' => SettingKey::AiDailyBuildQuota,
            'publisher_assist' => SettingKey::AiDailyAssistQuota,
            default => null,
        };

        if (! $key) {
            return null;
        }

        $value = Setting::get($key) ?? $key->default();

        return is_numeric($value) ? max(0, (int) $value) : (int) $key->default();
    }

    public function usedToday(User $user, AiGenerationKind $kind): int
    {
        $kinds = match ($kind->quotaGroup()) {
            'learner_build' => [AiGenerationKind::LearnerBuild->value, AiGenerationKind::JobPlan->value],
            'publisher_assist' => [
                AiGenerationKind::PublisherDraft->value,
                AiGenerationKind::PublisherStepBlocks->value,
                AiGenerationKind::PublisherRewrite->value,
            ],
            default => [],
        };

        if ($kinds === []) {
            return 0;
        }

        return AiGeneration::query()
            ->where('user_id', $user->id)
            ->whereIn('kind', $kinds)
            ->where('status', '!=', AiGenerationStatus::Failed->value)
            ->whereDate('created_at', today())
            ->count();
    }

    public function remaining(User $user, AiGenerationKind $kind): ?int
    {
        $limit = $this->limit($kind);

        return $limit === null ? null : max(0, $limit - $this->usedToday($user, $kind));
    }

    public function assertAvailable(User $user, AiGenerationKind $kind): void
    {
        $limit = $this->limit($kind);

        if ($limit === null) {
            return;
        }

        if ($this->usedToday($user, $kind) >= $limit) {
            throw ValidationException::withMessages([
                'ai' => 'You have reached today’s AI limit. Try again tomorrow.',
            ]);
        }
    }
}
