<?php

namespace App\Services\Access;

use App\Contracts\HasAccess;
use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\SettingKey;
use App\Models\Build;
use App\Models\Setting;
use App\Models\Step;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The single server-side access check.
 *
 * Resolves free content, the learner's own content, staff, and an active pass.
 */
final class AccessGate implements HasAccess
{
    public function canAccessContent(User $user, Model $content): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        if (($content->getAttribute('status') ?? null) === BuildStatus::Suspended
            || ($content->getAttribute('status') ?? null) === BuildStatus::Suspended->value) {
            return false;
        }

        if (method_exists($content, 'isOwnedBy') && $content->isOwnedBy($user)) {
            return true;
        }

        if ($this->isFreeContent($content)) {
            return true;
        }

        return $user->hasActivePass();
    }

    public function canAccessStep(User $user, Step $step): bool
    {
        $build = $step->build;

        if (! $build) {
            return false;
        }

        if ($this->canAccessContent($user, $build)) {
            return true;
        }

        return $this->isFreePreview($build, $step);
    }

    public function isFreeContent(Model $content): bool
    {
        return ($content->getAttribute('access') ?? null) === AccessType::Free
            || ($content->getAttribute('access') ?? null) === AccessType::Free->value;
    }

    public function freePreviewIds(Build $build): array
    {
        $limit = $this->freePreviewLimit();

        if ($limit < 1) {
            return [];
        }

        return $build->steps()
            ->where('is_free_preview', true)
            ->orderBy('position')
            ->limit($limit)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function isFreePreview(Build $build, Step $step): bool
    {
        if (! $step->is_free_preview) {
            return false;
        }

        return in_array((int) $step->id, $this->freePreviewIds($build), true);
    }

    private function freePreviewLimit(): int
    {
        $value = Setting::get(SettingKey::FreePreviewsPerBuild);

        return is_numeric($value) ? max(0, (int) $value) : 2;
    }
}
