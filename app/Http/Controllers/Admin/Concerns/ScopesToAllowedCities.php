<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\City;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait ScopesToAllowedCities
{
    /**
     * Return allowed city IDs for the authenticated admin user, or null for all-city access.
     *
     * @return array<int, int>|null
     */
    protected function allowedCityIds(): ?array
    {
        return Auth::user()?->allowedCityIds();
    }

    /**
     * Return the active workspace city ID constrained to the user's allowed cities.
     */
    protected function effectiveAdminCityId(): ?int
    {
        $allowed = $this->allowedCityIds();
        $sessionId = session('admin_city_id');

        if ($allowed === null) {
            return $sessionId ? (int) $sessionId : null;
        }

        if ($sessionId && in_array((int) $sessionId, $allowed, true)) {
            return (int) $sessionId;
        }

        return $allowed[0] ?? null;
    }

    /**
     * Abort with 403 if a city-restricted user attempts to access or modify a different city's resource.
     */
    protected function authorizeCityAccess(?int $cityId): void
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessCity($cityId)) {
            abort(403, 'You do not have permission to manage content outside your assigned city edition(s).');
        }
    }

    /**
     * Restrict an Eloquent query cleanly to the user's allowed cities and active workspace city.
     */
    protected function applyCityReadScope(Builder $query, string $column = 'city_id'): Builder
    {
        $allowed = $this->allowedCityIds();
        $activeCityId = $this->effectiveAdminCityId();

        if ($allowed !== null) {
            if (empty($allowed)) {
                return $query->whereRaw('1 = 0');
            }

            if ($activeCityId && in_array($activeCityId, $allowed, true)) {
                return $query->where($column, $activeCityId);
            }

            return $query->whereIn($column, $allowed);
        }

        if ($activeCityId) {
            return $query->where($column, $activeCityId);
        }

        return $query;
    }

    /**
     * Fetch city options visible to the current admin user in forms and filters.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, City>
     */
    protected function accessibleCities(bool $onlyActive = true)
    {
        $query = City::orderBy('sort_order')->orderBy('name');
        if ($onlyActive) {
            $query->where('is_active', true);
        }

        $allowed = $this->allowedCityIds();
        if ($allowed !== null) {
            if (empty($allowed)) {
                return $query->whereRaw('1 = 0')->get();
            }
            $query->whereIn('id', $allowed);
        }

        return $query->get();
    }

    /**
     * Abort with 403 if the user does not have All-Cities access (for National/System modules).
     */
    protected function ensureAllCitiesAccess(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasAllCitiesAccess()) {
            abort(403, 'This section is restricted to All-Cities administrators.');
        }
    }

    /**
     * Resolve and authorize target city_id on create/update requests.
     */
    protected function resolveSubmittedCityId(mixed $requestedCityId, bool $respectExplicitEmpty = false): ?int
    {
        $allowed = $this->allowedCityIds();
        $activeCityId = $this->effectiveAdminCityId();

        if ($allowed !== null) {
            $candidate = $requestedCityId !== null && $requestedCityId !== ''
                ? (int) $requestedCityId
                : $activeCityId;

            if (!$candidate || !in_array($candidate, $allowed, true)) {
                abort(403, 'You must assign content to one of your allowed city editions.');
            }

            return $candidate;
        }

        if ($requestedCityId !== null && $requestedCityId !== '') {
            return (int) $requestedCityId;
        }

        if ($respectExplicitEmpty) {
            return null;
        }

        if ($activeCityId) {
            return $activeCityId;
        }

        return null;
    }

    /**
     * Restrict submitted category IDs to global categories or those belonging to the user's allowed cities.
     *
     * @param array<int, int> $categoryIds
     * @return array<int, int>
     */
    protected function filterAllowedCategoryIds(array $categoryIds): array
    {
        if (empty($categoryIds) || Auth::user()?->hasAllCitiesAccess()) {
            return $categoryIds;
        }

        $allowed = $this->allowedCityIds() ?? [];

        return \App\Models\Category::whereIn('id', $categoryIds)
            ->where(function ($q) use ($allowed): void {
                $q->whereNull('city_id');
                if (!empty($allowed)) {
                    $q->orWhereIn('city_id', $allowed);
                }
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Restrict submitted tag IDs to global tags or those belonging to the user's allowed cities.
     *
     * @param array<int, int> $tagIds
     * @return array<int, int>
     */
    protected function filterAllowedTagIds(array $tagIds): array
    {
        if (empty($tagIds) || Auth::user()?->hasAllCitiesAccess()) {
            return $tagIds;
        }

        $allowed = $this->allowedCityIds() ?? [];

        return \App\Models\Tag::whereIn('id', $tagIds)
            ->where(function ($q) use ($allowed): void {
                $q->whereNull('city_id');
                if (!empty($allowed)) {
                    $q->orWhereIn('city_id', $allowed);
                }
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
