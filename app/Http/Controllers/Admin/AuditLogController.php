<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\City;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ScopesToAllowedCities;

    /**
     * Display filterable security and editorial activity logs for administrators.
     */
    public function index(Request $request)
    {
        $this->ensureAllCitiesAccess();

        $query = AdminAuditLog::with(['user', 'city'])->orderByDesc('created_at')->orderByDesc('id');

        if ($request->filled('action')) {
            $action = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $request->input('action')));
            $query->where('action', 'like', '%' . $action . '%');
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('city_id')) {
            $query->where('city_id', (int) $request->input('city_id'));
        }

        if ($request->filled('resource_type')) {
            $query->where('resource_type', trim((string) $request->input('resource_type')));
        }

        $logs = $query->paginate(40)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $cities = City::orderBy('name')->get(['id', 'name']);
        $resourceTypes = AdminAuditLog::query()
            ->whereNotNull('resource_type')
            ->distinct()
            ->orderBy('resource_type')
            ->pluck('resource_type');

        return view('admin.audit-logs.index', compact('logs', 'users', 'cities', 'resourceTypes'));
    }
}
