<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\PageSection;
use App\Models\Setting;
use App\Services\AdminAuditLogger;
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
            'site_logo_light_file' => ['nullable', 'image', 'max:2048'],
            'site_logo_dark_file' => ['nullable', 'image', 'max:2048'],
            'nav_theme_tone' => ['required', 'in:black,gray'],
            'nav_accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'nav_cities_box_title' => ['nullable', 'string', 'max:120'],
            'nav_follow_handle' => ['nullable', 'string', 'max:120'],
            'hero_headline' => ['nullable', 'string', 'max:255'],
            'hero_subline' => ['nullable', 'string', 'max:500'],
            'hero_tagline' => ['nullable', 'string', 'max:500'],
            'disclosure_text' => ['nullable', 'string', 'max:2000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'advertise_email' => ['nullable', 'email', 'max:255'],
            'grievance_officer_name' => ['nullable', 'string', 'max:120'],
            'grievance_officer_email' => ['nullable', 'email', 'max:255'],
            'footer_tagline' => ['nullable', 'string', 'max:255'],
            'footer_subline' => ['nullable', 'string', 'max:255'],
            'footer_subscribe_label' => ['required', 'string', 'max:60'],
            'footer_advertise_label' => ['required', 'string', 'max:60'],
            'footer_advertise_url' => ['nullable', 'string', 'max:255'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],
            'footer_explore_title' => ['nullable', 'string', 'max:80'],
            'footer_policies_title' => ['nullable', 'string', 'max:80'],
            'footer_contact_title' => ['nullable', 'string', 'max:80'],
            'about_page_title' => ['nullable', 'string', 'max:180'],
            'about_page_dek' => ['nullable', 'string', 'max:600'],
            'about_mission_heading' => ['nullable', 'string', 'max:180'],
            'about_mission_body' => ['nullable', 'string', 'max:5000'],
            'about_principles_heading' => ['nullable', 'string', 'max:180'],
            'about_principles_body' => ['nullable', 'string', 'max:2000'],
            'about_pillars_heading' => ['nullable', 'string', 'max:180'],
            'about_pillar_1_title' => ['nullable', 'string', 'max:120'],
            'about_pillar_1_body' => ['nullable', 'string', 'max:600'],
            'about_pillar_2_title' => ['nullable', 'string', 'max:120'],
            'about_pillar_2_body' => ['nullable', 'string', 'max:600'],
            'about_pillar_3_title' => ['nullable', 'string', 'max:120'],
            'about_pillar_3_body' => ['nullable', 'string', 'max:600'],
            'about_process_heading' => ['nullable', 'string', 'max:180'],
            'about_process_body' => ['nullable', 'string', 'max:1200'],
            'contact_page_title' => ['nullable', 'string', 'max:180'],
            'contact_page_dek' => ['nullable', 'string', 'max:600'],
            'contact_editorial_note' => ['nullable', 'string', 'max:600'],
            'contact_advertise_note' => ['nullable', 'string', 'max:600'],
            'contact_response_notice' => ['nullable', 'string', 'max:1000'],
            'contact_office_address' => ['nullable', 'string', 'max:400'],
            'advertise_hero_title' => ['nullable', 'string', 'max:180'],
            'advertise_hero_dek' => ['nullable', 'string', 'max:600'],
            'advertise_kit_intro' => ['nullable', 'string', 'max:1000'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'twitter_url' => ['nullable', 'url:http,https', 'max:255'],
            'threads_url' => ['nullable', 'url:http,https', 'max:255'],
            'pinterest_url' => ['nullable', 'url:http,https', 'max:255'],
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
            'notify_subscribers_on_publish',
        ];
        if ($request->boolean('header_footer_controls_submitted')) {
            $booleanSettings = array_merge($booleanSettings, [
                'header_show_subscribe',
                'footer_show_explore',
                'footer_show_policies',
                'footer_show_social',
            ]);
        }

        $textKeys = [
            'site_name', 'tagline', 'header_subscribe_label',
            'nav_theme_tone', 'nav_accent_color', 'nav_cities_box_title', 'nav_follow_handle',
            'hero_headline', 'hero_subline', 'hero_tagline', 'disclosure_text',
            'contact_email', 'advertise_email',
            'grievance_officer_name', 'grievance_officer_email',
            'footer_tagline', 'footer_subline', 'footer_subscribe_label',
            'footer_advertise_label', 'footer_advertise_url', 'footer_copyright',
            'footer_explore_title', 'footer_policies_title', 'footer_contact_title',
            'about_page_title', 'about_page_dek', 'about_mission_heading', 'about_mission_body',
            'about_principles_heading', 'about_principles_body',
            'about_pillars_heading', 'about_pillar_1_title', 'about_pillar_1_body',
            'about_pillar_2_title', 'about_pillar_2_body', 'about_pillar_3_title', 'about_pillar_3_body',
            'about_process_heading', 'about_process_body',
            'contact_page_title', 'contact_page_dek', 'contact_editorial_note',
            'contact_advertise_note', 'contact_response_notice', 'contact_office_address',
            'advertise_hero_title', 'advertise_hero_dek', 'advertise_kit_intro',
            'instagram_url', 'facebook_url', 'linkedin_url', 'twitter_url', 'threads_url', 'pinterest_url',
            'google_analytics_id', 'home_cities_limit',
        ];

        $filesToDelete = [];
        $lightLogoPath = null;
        $darkLogoPath = null;
        $removeLight = false;
        $removeDark = false;

        if ($request->hasFile('site_logo_light_file')) {
            $filesToDelete[] = Setting::get('site_logo_light');
            $lightLogoPath = \App\Support\LogoImageProcessor::processAndStore($request->file('site_logo_light_file'), 'branding', false);
        } elseif ($request->boolean('remove_site_logo_light') || $request->boolean('remove_site_logo_light_file')) {
            $filesToDelete[] = Setting::get('site_logo_light');
            $removeLight = true;
        }

        if ($request->hasFile('site_logo_dark_file')) {
            $filesToDelete[] = Setting::get('site_logo_dark');
            $darkLogoPath = \App\Support\LogoImageProcessor::processAndStore($request->file('site_logo_dark_file'), 'branding', true);
        } elseif ($request->boolean('remove_site_logo_dark') || $request->boolean('remove_site_logo_dark_file')) {
            $filesToDelete[] = Setting::get('site_logo_dark');
            $removeDark = true;
        }

        if (array_key_exists('hero_tagline', $validated) && !array_key_exists('hero_subline', $validated)) {
            $validated['hero_subline'] = $validated['hero_tagline'];
        } elseif (array_key_exists('hero_subline', $validated) && !array_key_exists('hero_tagline', $validated)) {
            $validated['hero_tagline'] = $validated['hero_subline'];
        }

        if (isset($validated['footer_advertise_url']) && trim((string) $validated['footer_advertise_url']) !== '') {
            $validated['footer_advertise_url'] = HtmlSanitizer::safeUrl($validated['footer_advertise_url']) ?? '/advertise';
        }

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $lightLogoPath,
            $darkLogoPath,
            $removeLight,
            $removeDark,
            $textKeys,
            $validated,
            $booleanSettings,
            $request
        ): void {
            if ($lightLogoPath !== null) {
                Setting::set('site_logo_light', $lightLogoPath, 'general');
            } elseif ($removeLight) {
                Setting::set('site_logo_light', '', 'general');
            }

            if ($darkLogoPath !== null) {
                Setting::set('site_logo_dark', $darkLogoPath, 'general');
            } elseif ($removeDark) {
                Setting::set('site_logo_dark', '', 'general');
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

                // Keep existing PageSection homepage rows aligned if already initialized
                if (PageSection::whereNull('page_id')->exists()) {
                    foreach ($landingPayload as $lKey => $lRow) {
                        $dbSec = PageSection::whereNull('page_id')->where('section_key', $lKey)->first();
                        if ($dbSec) {
                            $dbSec->update([
                                'title' => $lRow['title'],
                                'sort_order' => $lRow['order'],
                                'is_active' => $lRow['enabled'],
                            ]);
                        }
                    }
                }
            }

            // Update homepage featured cities (1, 2, or multiple), layout & order if submitted
            if ($request->has('home_cities_submitted')) {
                $homeCityIds = array_map('intval', $validated['home_city_ids'] ?? []);
                $layouts = $validated['city_home_layouts'] ?? [];
                $orders = $validated['city_home_orders'] ?? [];

                foreach (City::all() as $city) {
                    $city->fill([
                        'show_on_home' => in_array($city->id, $homeCityIds, true),
                        'home_layout' => $layouts[$city->id] ?? $city->home_layout ?? 'grid',
                        'home_sort_order' => isset($orders[$city->id]) ? (int) $orders[$city->id] : ($city->home_sort_order ?? 0),
                    ]);
                    if ($city->isDirty()) {
                        $city->save();
                    }
                }
            }
        });

        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));

        Cache::forget('site_settings');
        Cache::forget('nav_box_cities');
        Cache::forget('active_cities_nav');
        Cache::forget('national_sections');
        Cache::forget('menu_categories');
        Cache::forget('sitemap_xml');

        AdminAuditLogger::record('settings.updated', 'setting', 'global', null, [
            'landing_sections_submitted' => $request->has('landing_sections_submitted'),
            'home_cities_submitted' => $request->has('home_cities_submitted'),
        ]);

        $allowedTabs = ['pages-copy', 'brand', 'nav-theme', 'homepage', 'footer', 'alerts'];
        $activeTab = in_array($request->input('active_tab'), $allowedTabs, true)
            ? $request->input('active_tab')
            : null;

        return redirect()
            ->route('admin.settings.index', $activeTab ? ['tab' => $activeTab] : [])
            ->with('success', 'Site settings, landing sections, and homepage city controls updated.');
    }
}
