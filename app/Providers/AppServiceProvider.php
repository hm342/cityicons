<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\Inquiry;
use App\Models\NavigationItem;
use App\Models\Nomination;
use App\Models\Person;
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
            $req = request();
            $cached = $req?->attributes->get('_public_composer_cache');
            if (is_array($cached)) {
                $view->with($cached);
                return;
            }

            /** @var array<string, mixed> $siteSettings */
            $siteSettings = Cache::remember('site_settings', 3600, function (): array {
                return Schema::hasTable('settings')
                    ? Setting::all()->pluck('value', 'key')->all()
                    : [];
            });

            $navBoxCityRows = Cache::remember('nav_box_cities', 3600, function (): array {
                return Schema::hasTable('cities')
                    ? City::where('is_active', true)
                        ->where('show_in_nav', true)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get()
                        ->toArray()
                    : [];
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
                return Schema::hasTable('categories') && Schema::hasColumn('categories', 'show_in_menu')
                    ? Category::whereNull('city_id')
                        ->where('is_active', true)
                        ->where('show_in_menu', true)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get()
                        ->toArray()
                    : [];
            });
            $menuCategories = Category::hydrate($menuCategoryRows);

            $navGroupFlags = Cache::remember('nav_group_flags', 3600, function (): array {
                return Schema::hasTable('navigation_items')
                    ? NavigationItem::query()
                        ->where('is_active', true)
                        ->whereIn('group', ['main', 'publication', 'policies', 'footer_explore', 'footer_policies'])
                        ->select('group')
                        ->distinct()
                        ->pluck('group')
                        ->flip()
                        ->map(fn (): bool => true)
                        ->all()
                    : [];
            });

            $payload = [
                'siteSettings' => $siteSettings,
                'navBoxCities' => $navBoxCities,
                'siteNavigation' => $siteNavigation,
                'menuCategories' => $menuCategories,
                'navGroupFlags' => $navGroupFlags,
            ];
            $req?->attributes->set('_public_composer_cache', $payload);
            $view->with($payload);
        });

        // Invalidate sitemap XML, nav, & city section availability caches cleanly when content changes
        $flushContentCaches = static function ($model = null): void {
            Cache::forget('sitemap_xml');
            $cityId = is_object($model) ? ($model instanceof City ? $model->id : ($model->city_id ?? null)) : null;
            if ($cityId) {
                Cache::forget("city_section_avail_{$cityId}");
            } elseif (Schema::hasTable('cities')) {
                foreach (City::pluck('id') as $cId) {
                    Cache::forget("city_section_avail_{$cId}");
                }
            }
            if (is_object($model) && !$model instanceof City && method_exists($model, 'wasChanged') && $model->wasChanged('city_id')) {
                $oldCityId = $model->getOriginal('city_id');
                if ($oldCityId) {
                    Cache::forget("city_section_avail_{$oldCityId}");
                }
            }
            if ($model instanceof Category) {
                Cache::forget('menu_categories');
            }
            if ($model instanceof City) {
                Cache::forget('active_cities_nav');
                Cache::forget('nav_box_cities');
            }
        };
        foreach ([Article::class, Person::class, City::class, Category::class, CustomPage::class, \App\Models\MagazineEdition::class] as $modelClass) {
            $modelClass::saved($flushContentCaches);
            $modelClass::deleted($flushContentCaches);
        }
        Setting::saved(static function (): void {
            Cache::forget('site_settings');
        });
        Setting::deleted(static function (): void {
            Cache::forget('site_settings');
        });
        NavigationItem::saved(static function (): void {
            Cache::forget('nav_group_flags');
            Cache::forget('site_navigation');
        });
        NavigationItem::deleted(static function (): void {
            Cache::forget('nav_group_flags');
            Cache::forget('site_navigation');
        });

        View::composer(['layouts.admin', 'admin.*', 'components.admin.*'], function ($view): void {
            $req = request();
            $cached = $req?->attributes->get('_admin_composer_cache');
            if (is_array($cached)) {
                $view->with($cached);
                return;
            }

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
                    $escaped = addcslashes($activeAdminCity->name, '\\%_');
                    $nomQuery->where('nominee_city', 'like', "%{$escaped}%");
                } elseif ($allowedCityIds !== null && $globalAdminCities->isNotEmpty()) {
                    $nomQuery->where(function ($q) use ($globalAdminCities): void {
                        foreach ($globalAdminCities as $c) {
                            $escaped = addcslashes($c->name, '\\%_');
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

            $payload = [
                'globalAdminCities' => $globalAdminCities,
                'activeAdminCity' => $activeAdminCity,
                'userHasAllCities' => $userHasAllCities,
                'allowedCityIds' => $allowedCityIds,
                'pendingNominationsCount' => $pendingNominationsCount,
                'newInquiriesCount' => $newInquiriesCount,
            ];

            $req?->attributes->set('_admin_composer_cache', $payload);
            $view->with($payload);
        });
    }
}
