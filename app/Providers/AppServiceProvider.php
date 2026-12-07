<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\NavigationItem;
use App\Models\Nomination;
use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.default');
        Paginator::defaultSimpleView('vendor.pagination.simple-default');

        View::composer([
            'components.layouts.app',
            'components.header',
            'components.city-header',
            'components.drawer',
            'components.footer',
            'components.subscribe-modal',
            'home',
            'pages.*',
            'city',
            'article',
        ], function ($view): void {
            /** @var array<string, mixed> $siteSettings */
            $siteSettings = Cache::remember('site_settings', 3600, function (): array {
                if (!Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::all()->pluck('value', 'key')->all();
            });

            $navCityRows = Cache::remember('active_cities_nav', 3600, function (): array {
                if (!Schema::hasTable('cities')) {
                    return [];
                }

                return City::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                    ->toArray();
            });
            $navCities = City::hydrate($navCityRows);

            $navBoxCityRows = Cache::remember('nav_box_cities', 3600, function (): array {
                if (!Schema::hasTable('cities')) {
                    return [];
                }

                return City::where('is_active', true)
                    ->where('show_in_nav', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                    ->toArray();
            });
            $navBoxCities = City::hydrate($navBoxCityRows);

            $navItemRows = Cache::remember('site_navigation', 3600, function (): array {
                if (!Schema::hasTable('navigation_items')) {
                    return [];
                }

                return NavigationItem::with(['category', 'page'])
                    ->active()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(function (NavigationItem $item): array {
                        $row = $item->toArray();
                        if ($item->type === 'category' && $item->category) {
                            $row['target'] = $item->category->slug;
                        } elseif ($item->type === 'custom_page' && $item->page) {
                            $row['target'] = $item->page->slug;
                        }
                        unset($row['category'], $row['page']);

                        return $row;
                    })
                    ->all();
            });
            $siteNavigation = NavigationItem::hydrate($navItemRows)->groupBy('group');

            $menuCategoryRows = Cache::remember('menu_categories', 3600, function (): array {
                if (!Schema::hasTable('categories') || !Schema::hasColumn('categories', 'show_in_menu')) {
                    return [];
                }

                return Category::whereNull('city_id')
                    ->where('is_active', true)
                    ->where('show_in_menu', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                    ->toArray();
            });
            $menuCategories = Category::hydrate($menuCategoryRows);

            $view->with([
                'siteSettings' => $siteSettings,
                'navCities' => $navCities,
                'navBoxCities' => $navBoxCities,
                'siteNavigation' => $siteNavigation,
                'menuCategories' => $menuCategories,
            ]);
        });

        View::composer(['layouts.admin', 'admin.*', 'components.admin.*'], function ($view): void {
            $user = Auth::user();
            $allowedCityIds = $user?->allowedCityIds();
            $userHasAllCities = $user ? $user->hasAllCitiesAccess() : true;

            $citiesQuery = Schema::hasTable('cities')
                ? City::orderBy('sort_order')->orderBy('name')
                : null;

            $globalAdminCities = collect();
            if ($citiesQuery) {
                if ($allowedCityIds !== null) {
                    $globalAdminCities = empty($allowedCityIds)
                        ? collect()
                        : (clone $citiesQuery)->whereIn('id', $allowedCityIds)->get();
                } else {
                    $globalAdminCities = $citiesQuery->get();
                }
            }

            $activeAdminCityId = session('admin_city_id');
            if ($allowedCityIds !== null) {
                if ($activeAdminCityId && in_array((int) $activeAdminCityId, $allowedCityIds, true)) {
                    $activeAdminCityId = (int) $activeAdminCityId;
                } else {
                    $activeAdminCityId = $allowedCityIds[0] ?? null;
                }
            }

            $activeAdminCity = ($activeAdminCityId && Schema::hasTable('cities'))
                ? $globalAdminCities->firstWhere('id', (int) $activeAdminCityId) ?? City::find($activeAdminCityId)
                : null;

            $pendingNominationsCount = 0;
            if (Schema::hasTable('nominations')) {
                $nomQuery = Nomination::where('status', 'pending');
                if ($activeAdminCity) {
                    $escaped = addcslashes($activeAdminCity->name, '%_');
                    $nomQuery->where('nominee_city', 'like', "%{$escaped}%");
                } elseif ($allowedCityIds !== null && $globalAdminCities->isNotEmpty()) {
                    $nomQuery->where(function ($q) use ($globalAdminCities): void {
                        foreach ($globalAdminCities as $c) {
                            $escaped = addcslashes($c->name, '%_');
                            $q->orWhere('nominee_city', 'like', "%{$escaped}%");
                        }
                    });
                }
                $pendingNominationsCount = $nomQuery->count();
            }

            $newInquiriesCount = 0;
            if (Schema::hasTable('inquiries')) {
                $inqQuery = Inquiry::where('status', 'new');
                if ($activeAdminCity) {
                    $inqQuery->where('city_id', $activeAdminCity->id);
                } elseif ($allowedCityIds !== null && !empty($allowedCityIds)) {
                    $inqQuery->whereIn('city_id', $allowedCityIds);
                }
                $newInquiriesCount = $inqQuery->count();
            }

            $view->with('globalAdminCities', $globalAdminCities)
                ->with('activeAdminCity', $activeAdminCity)
                ->with('userHasAllCities', $userHasAllCities)
                ->with('allowedCityIds', $allowedCityIds)
                ->with('pendingNominationsCount', $pendingNominationsCount)
                ->with('newInquiriesCount', $newInquiriesCount);
        });
    }
}
