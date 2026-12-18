<?php

namespace App\Jobs;

use App\Enums\AdminEmailStatus;
use App\Mail\AdminBroadcastEmail;
use App\Models\AdminEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendAdminEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public int $adminEmailId) {}

    public function handle(): void
    {
        $campaign = AdminEmail::query()->find($this->adminEmailId);

        if (! $campaign) {
            return;
        }

        try {
            foreach ($campaign->recipients ?? [] as $recipient) {
                $email = trim((string) ($recipient['email'] ?? ''));

                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                Mail::to($email)->queue(new AdminBroadcastEmail(
                    $campaign,
                    isset($recipient['name']) ? (string) $recipient['name'] : null,
                ));
            }

            $campaign->forceFill([
                'status' => AdminEmailStatus::Sent,
                'sent_at' => now(),
                'error' => null,
            ])->save();
        } catch (Throwable $exception) {
            report($exception);

            $campaign->forceFill([
                'status' => AdminEmailStatus::Failed,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ])->save();
        }
    }
}
