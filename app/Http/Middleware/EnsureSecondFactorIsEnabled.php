<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSecondFactorIsEnabled
{
    /**
     * Routes a staff member may still reach while they have no second factor.
     *
     * @var list<string>
     */
    private const ALLOWED_ROUTES = [
        'security.show',
        'logout',
        'password.confirm',
        'account.create-password',
        'welcome.profile',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->requiresSecondFactor() || $user->hasSecondFactor()) {
            return $next($request);
        }

        if ($request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->is('livewire/*', 'user/*', 'auth/google/*')) {
            return $next($request);
        }

        return redirect()->route('security.show');
    }
}
