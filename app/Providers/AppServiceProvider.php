<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Payments\BachsClient;
use App\Services\Payments\BachsGateway;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->isSuperadmin());
        Gate::define('access-studio', fn (User $user): bool => $user->role->canPublish());
    }
}
