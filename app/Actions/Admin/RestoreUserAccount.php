<?php

namespace App\Actions\Admin;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RestoreUserAccount
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $user, User $admin): User
    {
        if (! $admin->isSuperadmin()) {
            throw new InvalidArgumentException('Only the superadmin can restore an account.');
        }

        return DB::transaction(function () use ($user, $admin): User {
            $user->restore();

            $this->audit->handle($admin, 'user.restored', $user);

            return $user->refresh();
        });
    }
}
