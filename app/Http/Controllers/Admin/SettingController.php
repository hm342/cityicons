<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\Setting;
use App\Support\HtmlSanitizer;
use App\Support\PageSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    private function ensureNationalAccess(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasAllCitiesAccess()) {
            abort(403, 'Landing page and global site settings can only be edited by unrestricted admins.');
        }
    }

    public function index()
    {
        $this->ensureNationalAccess();

        $settings = Cache::remember('site_settings', 3600, fn (): array => Setting::all()->pluck('value', 'key')->all());
        $cities = City::orderBy('home_sort_order')->orderBy('sort_order')->orderBy('name')->get();
        $landingSections = PageSections::resolveLandingSections();
        $categories = Category::whereNull('city_id')->where('is_active', true)->orderBy('name')->get();

        return view('admin.settings.index', compact('settings', 'cities', 'landingSections', 'categories'));
    }

    public function update(Request $request): RedirectResponse
    {
        $this->ensureNationalAccess();

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'header_subscribe_label' => ['required', 'string', 'max:60'],
            'nav_theme_tone' => ['required', 'in:black,gray'],
            'nav_accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'nav_cities_box_title' => ['nullable', 'string', 'max:120'],
            'nav_follow_handle' => ['nullable', 'string', 'max:120'],
            'hero_headline' => ['nullable', 'string', 'max:255'],
            'hero_subline' => ['nullable', 'string', 'max:500'],
            'disclosure_text' => ['nullable', 'string', 'max:2000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'advertise_email' => ['nullable', 'email', 'max:255'],
            'footer_tagline' => ['nullable', 'string', 'max:255'],
            'footer_subline' => ['nullable', 'string', 'max:255'],
            'footer_subscribe_label' => ['required', 'string', 'max:60'],
            'footer_advertise_label' => ['required', 'string', 'max:60'],
            'footer_advertise_url' => ['nullable', 'string', 'max:255'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'twitter_url' => ['nullable', 'url', 'max:255'],
            'threads_url' => ['nullable', 'url', 'max:255'],
            'pinterest_url' => ['nullable', 'url', 'max:255'],
            'google_analytics_id' => ['nullable', 'regex:/^(G|UA|AW|DC)-[A-Za-z0-9-]+$/', 'max:40'],
            'home_city_ids' => ['nullable', 'array'],
            'home_city_ids.*' => ['integer', 'exists:cities,id'],
            'city_home_layouts' => ['nullable', 'array'],
            'city_home_layouts.*' => ['in:grid,cinema'],
            'city_home_orders' => ['nullable', 'array'],
            'city_home_orders.*' => ['integer', 'min:0'],
            'landing_sections' => ['nullable', 'array'],
            'landing_sections.*.title' => ['nullable', 'string', 'max:180'],
            'landing_sections.*.order' => ['nullable', 'integer', 'min:1'],
            'landing_sections.*.category_slug' => ['nullable', 'string', 'max:120'],
            'home_cities_limit' => ['nullable', 'integer', 'min:3', 'max:12'],
        ]);

        $booleanSettings = [
            'header_show_search',
            'nav_show_search',
            'nav_show_cities_box',
            'home_show_news_strip',
            'home_show_weddings',
            'notify_subscribers_on_publish',
        ];

        $textKeys = [
            'site_name', 'tagline', 'header_subscribe_label',
            'nav_theme_tone', 'nav_accent_color', 'nav_cities_box_title', 'nav_follow_handle',
            'hero_headline', 'hero_subline', 'disclosure_text',
            'contact_email', 'advertise_email',
            'footer_tagline', 'footer_subline', 'footer_subscribe_label',
            'footer_advertise_label', 'footer_advertise_url', 'footer_copyright',
            'instagram_url', 'facebook_url', 'linkedin_url', 'twitter_url', 'threads_url', 'pinterest_url',
            'google_analytics_id', 'home_cities_limit',
        ];

        if (isset($validated['footer_advertise_url']) && trim((string) $validated['footer_advertise_url']) !== '') {
            $validated['footer_advertise_url'] = HtmlSanitizer::safeUrl($validated['footer_advertise_url']) ?? '/contact?topic=advertise';
        }

        foreach ($textKeys as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::set($key, (string) ($validated[$key] ?? ''), 'general');
            }
        }

        foreach ($booleanSettings as $boolKey) {
            Setting::set($boolKey, $request->boolean($boolKey) ? '1' : '0', 'general');
        }

        // Persist ordered & toggleable Landing Page Sections configuration
        if ($request->has('landing_sections')) {
            $defaults = PageSections::landingDefaults();
            $submittedSections = $request->input('landing_sections', []);
            $landingPayload = [];

            foreach ($defaults as $key => $def) {
                $row = $submittedSections[$key] ?? [];
                $landingPayload[$key] = [
                    'title' => !empty($row['title']) ? (string) $row['title'] : $def['title'],
                    'order' => (int) ($row['order'] ?? $def['order']),
                    'enabled' => !empty($row['enabled']),
                    'category_slug' => $row['category_slug'] ?? ($def['category_slug'] ?? null),
                ];
            }

            Setting::set('landing_sections', json_encode($landingPayload), 'general');
            Setting::set('home_show_news_strip', $landingPayload['city_news_strip']['enabled'] ? '1' : '0', 'general');
            Setting::set('home_show_weddings', $landingPayload['weddings']['enabled'] ? '1' : '0', 'general');
        }

        // Update homepage featured cities (1, 2, or multiple), layout & order if submitted
        if ($request->has('home_cities_submitted')) {
            $homeCityIds = array_map('intval', $validated['home_city_ids'] ?? []);
            $layouts = $validated['city_home_layouts'] ?? [];
            $orders = $validated['city_home_orders'] ?? [];

            foreach (City::all() as $city) {
                $city->update([
                    'show_on_home' => in_array($city->id, $homeCityIds, true),
                    'home_layout' => $layouts[$city->id] ?? $city->home_layout ?? 'grid',
                    'home_sort_order' => isset($orders[$city->id]) ? (int) $orders[$city->id] : ($city->home_sort_order ?? 0),
                ]);
            }
        }

        Cache::forget('site_settings');
        Cache::forget('site_ga_id');
        Cache::forget('nav_box_cities');
        Cache::forget('active_cities_nav');

        return back()->with('success', 'Site settings, landing sections, and homepage city controls updated.');
    }
}
