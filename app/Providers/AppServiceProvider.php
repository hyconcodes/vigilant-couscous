<?php

namespace App\Providers;

use App\Ai\AiGateway;
use App\Ai\LaravelAiGateway;
use App\Contracts\HasAccess;
use App\Events\ProfileCompleted;
use App\Listeners\SendPasswordSetupCodeForCompletedProfile;
use App\Models\User;
use App\Services\Access\AccessGate;
use App\Services\Payments\BachsClient;
use App\Services\Payments\BachsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BachsGateway::class, BachsClient::class);
        $this->app->bind(AiGateway::class, LaravelAiGateway::class);
        $this->app->bind(HasAccess::class, AccessGate::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->isSuperadmin());
        Gate::define('access-studio', fn (User $user): bool => $user->role->canPublish());

        Event::listen(ProfileCompleted::class, SendPasswordSetupCodeForCompletedProfile::class);

        RateLimiter::for('webhooks', function (Request $request): Limit {
            return Limit::perMinute(max(1, (int) config('limits.webhooks.attempts', 120)))
                ->by((string) $request->ip());
        });

        RateLimiter::for('google-redirect', function (Request $request): Limit {
            return Limit::perMinute(max(1, (int) config('limits.google_redirect.attempts', 20)))
                ->by((string) $request->ip());
        });

        RateLimiter::for('google-callback', function (Request $request): Limit {
            return Limit::perMinute(max(1, (int) config('limits.google_callback.attempts', 20)))
                ->by((string) $request->ip());
        });

        Passkeys::authorizeLoginUsing(fn (Request $request, ?PasskeyUser $user): bool => $user !== null && ! $user->isBanned());

        // S3/R2 temporary uploads do not support multiple files; keep Livewire's
        // temporary files local and move the final file to R2 explicitly.
        config([
            'livewire.temporary_file_upload.disk' => 'local',
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:30720'],
        ]);
    }
}
