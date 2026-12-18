<?php

namespace App\Providers;

use App\Ai\AiGateway;
use App\Ai\LaravelAiGateway;
use App\Contracts\HasAccess;
use App\Events\ProfileCompleted;
use App\Listeners\SendCreatePasswordLinkForCompletedProfile;
use App\Models\User;
use App\Services\Access\AccessGate;
use App\Services\Payments\BachsClient;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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

        Event::listen(ProfileCompleted::class, SendCreatePasswordLinkForCompletedProfile::class);

        // S3/R2 temporary uploads do not support multiple files; keep Livewire's
        // temporary files local and move the final file to R2 explicitly.
        config([
            'livewire.temporary_file_upload.disk' => 'local',
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:30720'],
        ]);
    }
}
