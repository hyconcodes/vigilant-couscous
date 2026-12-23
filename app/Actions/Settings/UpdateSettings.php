<?php

namespace App\Actions\Settings;

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateSettings
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public function handle(User $actor, array $values): void
    {
        DB::transaction(function () use ($actor, $values): void {
            $changes = [];

            foreach ($values as $key => $value) {
                $settingKey = SettingKey::tryFrom($key);

                if (! $settingKey) {
                    continue;
                }

                $old = Setting::get($settingKey);

                if ($old === $value) {
                    continue;
                }

                Setting::set($settingKey, $value);
                $changes[$key] = $settingKey->isSecret()
                    ? ['old' => '[redacted]', 'new' => '[redacted]']
                    : ['old' => $old, 'new' => $value];
            }

            if ($changes === []) {
                return;
            }

            $this->audit->handle($actor, 'settings.updated', null, ['changes' => $changes]);
        });
    }
}
