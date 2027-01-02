<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\AdBanner;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\Inquiry;
use App\Models\MagazineEdition;
use App\Models\MediaKit;
use App\Models\Nomination;
use App\Models\Person;
use App\Models\Subscriber;
use App\Support\AdminPermissions;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $user = Auth::user();
        if ($user && !$user->hasPermission('dashboard.view')) {
            foreach ([
                'people.view' => 'admin.people.index',
                'nominations.view' => 'admin.nominations.index',
                'categories.view' => 'admin.categories.index',
                'magazine.view' => 'admin.magazine-editions.index',
                'brands.view' => 'admin.ad-banners.index',
                'subscribers.view' => 'admin.subscribers.index',
                'tags.view' => 'admin.tags.index',
                'articles.view' => 'admin.articles.index',
                'cities.manage' => 'admin.cities.index',
                'city_sections.manage' => 'admin.city-sections.index',
                'navigation.manage' => 'admin.navigation.index',
                'settings.manage' => 'admin.settings.index',
                'pages.manage' => 'admin.pages.index',
                'roles.manage' => 'admin.roles.index',
                'users.manage' => 'admin.users.index',
            ] as $perm => $routeName) {
                if ($user->hasPermission($perm)) {
                    return redirect()->route($routeName);
                }
            }
            abort(403, 'You do not have permission to view the admin dashboard.');
        }

        $allowedCityIds = $this->allowedCityIds();
        $cityId = $this->effectiveAdminCityId();

        $articlesQuery = $this->applyCityReadScope(Article::query());
        $peopleQuery = $this->applyCityReadScope(Person::query());
        $magazinesQuery = $this->applyCityReadScope(MagazineEdition::query());
        $adsQuery = $this->applyCityReadScope(AdBanner::query());
        $nominationsQuery = Nomination::query();
        $inquiriesQuery = Inquiry::query();
        $subscribersQuery = Subscriber::where('is_active', true);

        if ($cityId) {
            $activeCity = City::find($cityId);
            if ($activeCity) {
                $escapedCity = addcslashes($activeCity->name, '\\%_');
                $nominationsQuery->where('nominee_city', 'like', "%{$escapedCity}%");
            }
            $inquiriesQuery->where('city_id', $cityId);
            $subscribersQuery->where('city_id', $cityId);
        } elseif ($allowedCityIds !== null) {
            $cityNames = City::whereIn('id', $allowedCityIds)->pluck('name');
            $nominationsQuery->where(function ($q) use ($cityNames): void {
                foreach ($cityNames as $cName) {
                    $escaped = addcslashes($cName, '\\%_');
                    $q->orWhere('nominee_city', 'like', "%{$escaped}%");
                }
            });
            $inquiriesQuery->whereIn('city_id', $allowedCityIds);
            $subscribersQuery->whereIn('city_id', $allowedCityIds);
        }

        $accessibleCities = $this->accessibleCities(false);

        $cityHealthList = collect();
        if ($user->hasAllCitiesAccess() && ($user->hasPermission('cities.manage') || $user->hasPermission('city_sections.manage'))) {
            $cityHealthList = City::withCount(['articles', 'people', 'magazineEditions', 'brands'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }

        $stats = [
            'articles_count' => (clone $articlesQuery)->count(),
            'published_articles' => (clone $articlesQuery)->where('status', 'published')->count(),
            'people_count' => (clone $peopleQuery)->count(),
            'icons_count' => (clone $peopleQuery)->where(function ($q): void {
                $q->where('type', 'icon')->orWhereNull('type');
            })->count(),
            'rising_count' => (clone $peopleQuery)->where('type', 'rising')->count(),
            'magazines_count' => (clone $magazinesQuery)->count(),
            'ads_count' => (clone $adsQuery)->count(),
            'active_ads_count' => (clone $adsQuery)->where('is_active', true)->count(),
            'categories_count' => Category::whereNull('city_id')->where('is_active', true)->count(),
            'menu_categories_count' => Category::whereNull('city_id')->where('is_active', true)->where('show_in_menu', true)->count(),
            'media_kits_count' => MediaKit::where('is_active', true)->count(),
            'nominations_count' => (clone $nominationsQuery)->count(),
            'pending_nominations' => (clone $nominationsQuery)->where('status', 'pending')->count(),
            'inquiries_count' => (clone $inquiriesQuery)->count(),
            'new_inquiries_count' => (clone $inquiriesQuery)->where('status', 'new')->count(),
            'subscribers_count' => (clone $subscribersQuery)->count(),
            'cities_count' => $accessibleCities->count(),
            'pages_count' => CustomPage::when($cityId, fn ($q) => $q->where('city_id', $cityId))
                ->when(!$cityId && $allowedCityIds !== null, fn ($q) => $q->whereIn('city_id', $allowedCityIds))
                ->count(),
        ];

        // Clear role permission matrix summary for the logged-in user
        $roleCapabilityGroups = [];
        foreach (AdminPermissions::groups() as $gKey => $group) {
            $granted = [];
            foreach ($group['permissions'] as $permKey => $permMeta) {
                if ($user->hasPermission($permKey)) {
                    // National-only modules are unavailable to city-locked roles even if checked
                    if (in_array($permKey, ['cities.manage', 'navigation.manage', 'settings.manage', 'roles.manage', 'users.manage'], true) && !$user->hasAllCitiesAccess()) {
                        continue;
                    }
                    $granted[] = $permMeta['label'];
                }
            }
            if (!empty($granted)) {
                $roleCapabilityGroups[] = [
                    'label' => $group['label'],
                    'icon' => $group['icon'],
                    'items' => $granted,
                ];
            }
        }

        $recentArticles = $user->hasPermission('articles.view')
            ? (clone $articlesQuery)->with(['category', 'city'])->latest()->take(6)->get()
            : collect();

        $recentNominations = $user->hasPermission('nominations.view')
            ? (clone $nominationsQuery)->latest('submitted_at')->take(6)->get()
            : collect();

        $recentInquiries = $user->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage'])
            ? (clone $inquiriesQuery)->with('city')->latest()->take(6)->get()
            : collect();

        $recentSubscribers = $user->hasPermission('subscribers.view')
            ? (clone $subscribersQuery)->with('city')->latest('subscribed_at')->take(6)->get()
            : collect();

        return view('admin.dashboard', compact(
            'stats',
            'recentArticles',
            'recentNominations',
            'recentInquiries',
            'recentSubscribers',
            'accessibleCities',
            'cityHealthList',
            'roleCapabilityGroups',
            'cityId'
        ));
    }
}
