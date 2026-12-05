<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Restrict an admin route to users holding at least one required permission.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::user();

        if (!$user || !$user->hasAnyPermission($permissions)) {
            abort(403, 'You do not have permission to access this administrative control.');
        }

        return $next($request);
    }
}
