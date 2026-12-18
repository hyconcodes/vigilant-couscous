<?php

namespace App\Http\Controllers;

use App\Enums\CheckpointKind;
use App\Models\Build;
use App\Models\Step;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StepEvidenceController extends Controller
{
    public function __invoke(Request $request, Build $build, Step $step, string $block): StreamedResponse
    {
        $viewer = $request->user();

        abort_unless($viewer, 403);
        abort_unless($step->build_id === $build->id, 404);
        abort_unless($build->accessibleStepsFor($viewer)->contains('id', $step->id), 403);

        $checkpoint = collect($step->checkpointBlocks())
            ->first(fn (array $item): bool => ($item['id'] ?? null) === $block);

        abort_unless($checkpoint !== null && ($checkpoint['data']['kind'] ?? null) === CheckpointKind::Screenshot->value, 404);

        $owner = $this->evidenceOwner($request, $viewer);

        abort_unless($owner !== null, 403);

        $progress = $step->progressFor($owner);
        $response = $progress?->responses[$block] ?? null;

        abort_unless(is_array($response) && trim((string) ($response['path'] ?? '')) !== '', 404);

        $path = (string) $response['path'];
        abort_unless(Storage::disk('r2')->exists($path), 404);

        return Storage::disk('r2')->response($path, null, [
            'Content-Type' => (string) ($response['mime'] ?? 'image/webp'),
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Learners see their own screenshot. A superadmin may review one by
     * passing the learner's user id.
     */
    private function evidenceOwner(Request $request, User $viewer): ?User
    {
        $requestedId = $request->integer('user');

        if ($requestedId === 0 || $requestedId === $viewer->id) {
            return $viewer;
        }

        if (! $viewer->isSuperadmin()) {
            return null;
        }

        return User::query()->find($requestedId);
    }
}
