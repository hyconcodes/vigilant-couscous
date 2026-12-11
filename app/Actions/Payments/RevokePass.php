<?php

namespace App\Actions\Payments;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Pass;
use App\Models\User;

final class RevokePass
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $actor, Pass $pass, string $note): Pass
    {
        if ($pass->revoked_at === null) {
            $pass->forceFill(['revoked_at' => now()])->save();
        }

        $this->audit->handle($actor, 'pass.revoked', $pass, [
            'user_id' => $pass->user_id,
            'plan_id' => $pass->plan_id,
            'note' => $note,
        ]);

        return $pass;
    }
}
