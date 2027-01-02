<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\MagazineEdition;
use App\Models\Person;
use App\Models\Tag;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CityController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $this->ensureAllCitiesAccess();

        $cities = City::withCount(['articles', 'people', 'brands', 'magazineEditions', 'categories'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.cities.index', compact('cities'));
    }

    public function create()
    {
        $this->ensureAllCitiesAccess();

        return view('admin.cities.create');
    }

    public function store(Request $request)
    {
        $this->ensureAllCitiesAccess();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:cities,slug'],
            'state' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'logo_image_file' => ['nullable', 'image', 'max:5120'],
            'accent_color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['boolean'],
            'show_in_nav' => ['boolean'],
            'show_on_home' => ['boolean'],
            'home_layout' => ['nullable', 'in:grid,cinema'],
            'is_flagship' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name']);

        $reservedSlugs = [
            'admin', 'icons', 'rising', 'stories', 'the-list', 'magazine',
            'featured-brands', 'nominate', 'advertise', 'advertise-with-us',
            'about', 'contact', 'search', 'newsletter', 'subscribe', 'unsubscribe',
            'policies', 'category', 'person', 'icon', 'article', 'storage',
            'p', 'page', 'media-kit', 'ad', 'sitemap', 'robots', 'up',
        ];
        if (in_array($slug, $reservedSlugs, true)) {
            return back()->withErrors(['slug' => "The slug \"{$slug}\" is reserved for platform navigation. Please choose another slug."])->withInput();
        }

        // Guarantee unique slug if auto-generated
        if (City::where('slug', $slug)->exists()) {
            return back()->withErrors(['slug' => "A city edition with slug \"{$slug}\" already exists."])->withInput();
        }

        $validated['slug'] = $slug;
        $validated['accent_color'] = !empty($validated['accent_color']) ? $validated['accent_color'] : '#B51622';
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['show_in_nav'] = $request->boolean('show_in_nav', true);
        $validated['show_on_home'] = $request->boolean('show_on_home', false);
        $validated['home_layout'] = $validated['home_layout'] ?? 'grid';
        $validated['is_flagship'] = $request->boolean('is_flagship', false);
        $validated['sort_order'] = $validated['sort_order'] ?? ((int) City::max('sort_order') + 1);

        if ($request->hasFile('hero_image_file')) {
            $path = $request->file('hero_image_file')->store('cities', 'public');
            $validated['hero_image'] = '/storage/' . $path;
        } else {
            $validated['hero_image'] = null;
        }

        if ($request->hasFile('logo_image_file')) {
            $validated['logo_image'] = \App\Support\LogoImageProcessor::processAndStore(
                $request->file('logo_image_file'),
                'cities/logos',
                true
            );
        } else {
            $validated['logo_image'] = null;
        }

        unset($validated['hero_image_file'], $validated['logo_image_file']);

        $city = City::create($validated);

        $this->clearCityCaches();

        return redirect()->route('admin.cities.index')
            ->with('success', "Clean city edition \"{$city->name}\" created. Switch into its workspace to add city-specific Icons and magazine editions.");
    }

    public function edit($id)
    {
        $this->ensureAllCitiesAccess();
        $city = City::findOrFail($id);

        return view('admin.cities.edit', compact('city'));
    }

    public function update(Request $request, $id)
    {
        $this->ensureAllCitiesAccess();
        $city = City::findOrFail($id);

        if ($request->filled('slug')) {
            $normalizedSlug = Str::slug((string) $request->input('slug'));
            if ($normalizedSlug === '') {
                return back()->withErrors(['slug' => 'Slug must contain at least one letter or number.'])->withInput();
            }
            $request->merge(['slug' => $normalizedSlug]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:cities,slug,' . $id],
            'state' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'logo_image_file' => ['nullable', 'image', 'max:5120'],
            'accent_color' => ['required', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['boolean'],
            'show_in_nav' => ['boolean'],
            'show_on_home' => ['boolean'],
            'home_layout' => ['nullable', 'in:grid,cinema'],
            'is_flagship' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        if (!empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['slug']);
            $reservedSlugs = [
                'admin', 'icons', 'rising', 'stories', 'the-list', 'magazine',
                'featured-brands', 'nominate', 'advertise', 'advertise-with-us',
                'about', 'contact', 'search', 'newsletter', 'subscribe', 'unsubscribe',
                'policies', 'category', 'person', 'icon', 'article', 'storage',
                'p', 'page', 'media-kit', 'ad', 'sitemap', 'robots', 'up',
            ];
            if (in_array($validated['slug'], $reservedSlugs, true)) {
                return back()->withErrors(['slug' => "The slug \"{$validated['slug']}\" is reserved for platform navigation. Please choose another slug."])->withInput();
            }
        } else {
            unset($validated['slug']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['show_in_nav'] = $request->boolean('show_in_nav');
        $validated['show_on_home'] = $request->boolean('show_on_home');
        $validated['home_layout'] = $validated['home_layout'] ?? $city->home_layout ?? 'grid';
        $validated['is_flagship'] = $request->boolean('is_flagship');

        $filesToDelete = [];
        if ($request->hasFile('hero_image_file')) {
            $filesToDelete[] = $city->hero_image;
            $path = $request->file('hero_image_file')->store('cities', 'public');
            $validated['hero_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_hero_image_file')) {
            $filesToDelete[] = $city->hero_image;
            $validated['hero_image'] = null;
        }

        if ($request->hasFile('logo_image_file')) {
            $filesToDelete[] = $city->logo_image;
            $validated['logo_image'] = \App\Support\LogoImageProcessor::processAndStore(
                $request->file('logo_image_file'),
                'cities/logos',
                true
            );
        } elseif ($request->boolean('remove_logo_image_file')) {
            $filesToDelete[] = $city->logo_image;
            $validated['logo_image'] = null;
        }

        unset($validated['hero_image_file'], $validated['logo_image_file']);

        $city->update($validated);
        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));

        $this->clearCityCaches();

        return redirect()->route('admin.cities.index')->with('success', "City edition \"{$city->name}\" updated.");
    }

    public function destroy($id)
    {
        $this->ensureAllCitiesAccess();
        $city = City::findOrFail($id);

        $filesToDelete = [$city->hero_image, $city->logo_image];
        foreach (\App\Models\MediaKit::where('city_id', $city->id)->get() as $kit) {
            array_push($filesToDelete, $kit->cover_image, $kit->pdf_path);
        }

        DB::transaction(function () use ($city): void {
            // Keep each city completely isolated: soft-delete/remove city-owned resources so nullOnDelete FKs never leak into National
            Article::where('city_id', $city->id)->delete();
            Person::where('city_id', $city->id)->delete();
            Brand::where('city_id', $city->id)->delete();
            MagazineEdition::where('city_id', $city->id)->delete();
            Category::where('city_id', $city->id)->delete();
            Tag::where('city_id', $city->id)->delete();
            \App\Models\AdBanner::where('city_id', $city->id)->delete();
            \App\Models\MediaKit::where('city_id', $city->id)->delete();
            \App\Models\PageSection::where('city_id', $city->id)->delete();
            \App\Models\CustomPage::where('city_id', $city->id)->delete();
            \App\Models\Subscriber::where('city_id', $city->id)->update(['city_id' => null]);
            \App\Models\Inquiry::withTrashed()->where('city_id', $city->id)->update(['city_id' => null]);

            $city->roles()->detach();
            $city->users()->detach();
            $city->delete();
        });

        if (session('admin_city_id') == $city->id) {
            session()->forget('admin_city_id');
        }

        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));
        $cityId = $city->id;
        $cityName = $city->name;
        $citySlug = $city->slug;

        $this->clearCityCaches();
        AdminAuditLogger::record('city.deleted', 'city', $cityId, $cityId, [
            'name' => $cityName,
            'slug' => $citySlug,
        ]);

        return redirect()->route('admin.cities.index')
            ->with('success', "City edition \"{$cityName}\" and its isolated city workspace were removed cleanly.");
    }

    public function switchCity(Request $request, $id = null)
    {
        $user = Auth::user();
        $fallback = route('admin.dashboard');
        $previous = url()->previous();
        $prevHost = $previous ? parse_url($previous, PHP_URL_HOST) : null;
        $prevPath = $previous ? (parse_url($previous, PHP_URL_PATH) ?: '') : '';
        $sameHost = !$prevHost || strcasecmp($prevHost, $request->getHost()) === 0;
        $unsafeSwitchPaths = [
            '/edit',
            '/create',
            '/admin/settings',
            '/admin/navigation',
            '/admin/cities',
            '/admin/roles',
            '/admin/users',
            '/admin/audit-logs',
            '/admin/homepage',
            '/admin/city-sections',
        ];
        $hasUnsafeSwitchPath = false;
        foreach ($unsafeSwitchPaths as $fragment) {
            if (str_contains($prevPath, $fragment)) {
                $hasUnsafeSwitchPath = true;
                break;
            }
        }
        // Avoid dropping a user back into a city-locked /edit or mode-exclusive page after switching cities
        $target = ($previous && $sameHost && $previous !== $request->fullUrl() && !$hasUnsafeSwitchPath)
            ? $previous
            : $fallback;

        if (empty($id) || $id === 'all') {
            if ($user && !$user->hasAllCitiesAccess()) {
                abort(403, 'Your role is restricted to assigned city editions and cannot switch to All Cities.');
            }

            session()->forget('admin_city_id');

            return redirect()->to($target)->with('success', 'Switched to All Cities (National) workspace.');
        }

        $city = City::findOrFail($id);
        if ($user && !$user->canAccessCity((int) $city->id)) {
            abort(403, "You do not have permission to access {$city->name}.");
        }

        session(['admin_city_id' => $city->id]);

        return redirect()->to($target)->with('success', "Switched workspace to {$city->name}.");
    }

    private function clearCityCaches(): void
    {
        Cache::forget('active_cities_nav');
        Cache::forget('nav_box_cities');
        Cache::forget('site_navigation');
        Cache::forget('sitemap_xml');
    }
}
