<?php

namespace App\Actions\Admin;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UnbanUser
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $user, User $admin): User
    {
        if (! $admin->isSuperadmin()) {
            throw new InvalidArgumentException('Only the superadmin can unban an account.');
        }

        if (! $user->isBanned()) {
            return $user;
        }

        return DB::transaction(function () use ($user, $admin): User {
            $user->forceFill([
                'banned_at' => null,
                'banned_reason' => null,
                'banned_by' => null,
            ])->save();

            $this->audit->handle($admin, 'user.unbanned', $user);

            return $user->refresh();
        });
    }
}
