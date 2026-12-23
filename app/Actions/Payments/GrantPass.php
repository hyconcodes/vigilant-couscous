<?php

namespace App\Actions\Payments;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Pass;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class GrantPass
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $actor, User $learner, Plan $plan): Pass
    {
        return DB::transaction(function () use ($actor, $learner, $plan): Pass {
            $latestEnds = $learner->passes()
                ->notRevoked()
                ->where('ends_at', '>', now())
                ->max('ends_at');

            $startsAt = $latestEnds ? Carbon::parse($latestEnds) : now();
            $durationHours = $plan->durationHours();
            $endsAt = $startsAt->copy()->addHours($durationHours);

            $pass = Pass::query()->create([
                'user_id' => $learner->id,
                'plan_id' => $plan->id,
                'duration_hours' => $durationHours,
                'source' => Pass::SOURCE_ADMIN_GRANT,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            $this->audit->handle($actor, 'pass.granted', $pass, [
                'user_id' => $learner->id,
                'plan_id' => $plan->id,
                'duration_hours' => $durationHours,
                'starts_at' => $startsAt->toIso8601String(),
                'ends_at' => $endsAt->toIso8601String(),
            ]);

            return $pass;
        });
    }
}
