<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->user()?->must_change_password
            && ! $request->routeIs(
                'dashboard',
                'admin.dashboard',
                'guru.dashboard',
                'siswa.dashboard',
                'verification.notice',
                'verification.verify',
                'verification.send',
                'profile.edit',
                'password.update',
                'logout',
            )
        ) {
            $dashboardRoute = match ($request->user()->role) {
                'admin' => 'admin.dashboard',
                'guru' => 'guru.dashboard',
                'siswa' => 'siswa.dashboard',
                default => 'dashboard',
            };

            return redirect()->route($dashboardRoute)
                ->with('status', 'password-change-required');
        }

        return $next($request);
    }
}
