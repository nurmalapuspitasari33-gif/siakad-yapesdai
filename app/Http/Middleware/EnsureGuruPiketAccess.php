<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\GuruPiketAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGuruPiketAccess
{
    public function __construct(private GuruPiketAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $this->access->canAccessGuruPiket($user), 403);

        return $next($request);
    }
}
