<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming admin request and enforce assigned city-edition workspace scoping.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->with('error', 'Please log in to access the admin panel.');
        }

        $user = Auth::user();
        if (!$user->canAccessAdmin()) {
            abort(403, 'Unauthorized access to CityIcons administration.');
        }

        if (!$user->hasAllCitiesAccess()) {
            $allowedCityIds = $user->allowedCityIds() ?? [];
            if (empty($allowedCityIds)) {
                abort(403, 'No city editions are currently assigned to your account. Contact a Super Admin.');
            }

            $sessionCityId = session('admin_city_id');
            if (!$sessionCityId || !in_array((int) $sessionCityId, $allowedCityIds, true)) {
                session(['admin_city_id' => $allowedCityIds[0]]);
            }
        }

        return $next($request);
    }
}
