<?php

namespace App\Actions\Admin;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Soft-deletes an account. The row, its content and its history stay in the
 * database; the user simply disappears from queries and can no longer sign in.
 */
final class DeleteUserAccount
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $user, User $admin, string $reason = ''): User
    {
        if (! $admin->isSuperadmin()) {
            throw new InvalidArgumentException('Only the superadmin can delete an account.');
        }

        if ($user->id === $admin->id) {
            throw new InvalidArgumentException('You cannot delete your own account.');
        }

        if ($user->isSuperadmin()) {
            throw new InvalidArgumentException('A superadmin cannot be deleted.');
        }

        return DB::transaction(function () use ($user, $admin, $reason): User {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->pushSubscriptions()->delete();
            $user->forceFill(['remember_token' => null])->save();

            $user->delete();

            $this->audit->handle($admin, 'user.deleted', $user, array_filter([
                'reason' => trim($reason) !== '' ? trim($reason) : null,
            ]));

            return $user;
        });
    }
}
