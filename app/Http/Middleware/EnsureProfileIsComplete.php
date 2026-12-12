<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), ['welcome.profile', 'logout', 'terms', 'privacy'], true)) {
            return $next($request);
        }

        $profile = $request->user()->profile()->firstOrCreate();

        if ($profile->isComplete()) {
            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('welcome.profile');
    }
}
