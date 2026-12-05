<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Restrict an admin route to users matching any permitted role slug or Super Admin status.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'You do not have permission to access this administrative control.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $roleSlug = $user->resolvedRole()?->slug ?? $user->role;
        if (!in_array($roleSlug, $roles, true)) {
            abort(403, 'You do not have permission to access this administrative control.');
        }

        return $next($request);
    }
}
