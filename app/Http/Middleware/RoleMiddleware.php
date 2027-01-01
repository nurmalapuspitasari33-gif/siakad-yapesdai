<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $wakaIsTeacher = $user?->role === 'waka_kesiswaan'
            && in_array('guru', $roles, true)
            && $user->guru()->exists();

        abort_unless(in_array($user?->role, $roles, true) || $wakaIsTeacher, 403);

        return $next($request);
    }
}
