<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\NavigationItem;
use App\Models\PageSection;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class NavigationSeeder extends Seeder
{
    /**
     * Seed default admin-controlled navigation items, settings, and city home flags.
     */
    public function run(): void
    {
        if (NavigationItem::count() === 0) {
            $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

            $mainItems = [
                ['label' => 'Home', 'type' => 'route', 'target' => '/', 'scope' => 'all', 'sort_order' => 1],
            ];

            $order = 2;
            foreach ($categories->take(5) as $cat) {
                $mainItems[] = [
                    'label' => $cat->name,
                    'type' => 'category',
                    'target' => $cat->slug,
                    'category_id' => $cat->id,
                    'scope' => 'all',
                    'sort_order' => $order++,
                ];
            }

            $mainItems = array_merge($mainItems, [
                ['label' => 'Stories', 'type' => 'route', 'target' => 'stories', 'scope' => 'all', 'sort_order' => $order++],
                ['label' => 'Icons', 'type' => 'route', 'target' => 'icons', 'scope' => 'all', 'sort_order' => $order++],
                ['label' => 'Rising', 'type' => 'route', 'target' => 'rising', 'scope' => 'all', 'sort_order' => $order++],
                ['label' => 'The List', 'type' => 'route', 'target' => 'the-list', 'scope' => 'all', 'sort_order' => $order++],
                ['label' => 'Magazine', 'type' => 'route', 'target' => 'magazine', 'scope' => 'all', 'sort_order' => $order++],
            ]);

            foreach ($mainItems as $item) {
                NavigationItem::create(array_merge([
                    'group' => 'main',
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ], $item));
            }

            $publicationItems = [
                ['label' => 'About', 'type' => 'route', 'target' => 'about', 'scope' => 'national', 'sort_order' => 1],
                ['label' => 'Partner With Us', 'type' => 'route', 'target' => 'featured-brands', 'scope' => 'national', 'sort_order' => 2],
                ['label' => 'Nominate', 'type' => 'route', 'target' => 'nominate', 'scope' => 'national', 'sort_order' => 3],
                ['label' => 'Contact', 'type' => 'route', 'target' => 'contact', 'scope' => 'national', 'sort_order' => 4],
            ];

            foreach ($publicationItems as $item) {
                NavigationItem::create(array_merge([
                    'group' => 'publication',
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ], $item));
            }

            $policySlugs = [
                'Editorial Policy' => 'policies/editorial',
                'Selection Policy' => 'policies/selection',
                'Fact-Checking Policy' => 'policies/fact-checking',
                'Political Policy' => 'policies/political',
                'Corrections Policy' => 'policies/corrections',
                'Paid Content Disclosure' => 'policies/paid-content',
                'Editorial Integrity' => 'policies/editorial-integrity',
                'Privacy Policy' => 'policies/privacy',
                'Cookie Policy' => 'policies/cookies',
                'Terms Of Use' => 'policies/terms',
                'Content And Image Rights' => 'policies/content-and-image-rights',
                'Accessibility Statement' => 'policies/accessibility',
            ];

            $pOrder = 1;
            foreach ($policySlugs as $label => $target) {
                NavigationItem::create([
                    'label' => $label,
                    'group' => 'policies',
                    'type' => 'route',
                    'target' => $target,
                    'scope' => 'all',
                    'sort_order' => $pOrder++,
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ]);
            }

            $footerExplore = [
                ['label' => 'All-India Home', 'type' => 'route', 'target' => '/', 'scope' => 'national', 'sort_order' => 1],
                ['label' => 'Stories', 'type' => 'route', 'target' => 'stories', 'scope' => 'all', 'sort_order' => 2],
                ['label' => 'Icons', 'type' => 'route', 'target' => 'icons', 'scope' => 'all', 'sort_order' => 3],
                ['label' => 'Rising', 'type' => 'route', 'target' => 'rising', 'scope' => 'all', 'sort_order' => 4],
                ['label' => 'The List', 'type' => 'route', 'target' => 'the-list', 'scope' => 'all', 'sort_order' => 5],
                ['label' => 'Magazine', 'type' => 'route', 'target' => 'magazine', 'scope' => 'all', 'sort_order' => 6],
                ['label' => 'Search Archive', 'type' => 'route', 'target' => 'search', 'scope' => 'all', 'sort_order' => 7],
            ];

            foreach ($footerExplore as $item) {
                NavigationItem::create(array_merge([
                    'group' => 'footer_explore',
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ], $item));
            }

            $fpOrder = 1;
            foreach ($policySlugs as $label => $target) {
                NavigationItem::create([
                    'label' => $label,
                    'group' => 'footer_policies',
                    'type' => 'route',
                    'target' => $target,
                    'scope' => 'all',
                    'sort_order' => $fpOrder++,
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ]);
            }
        }

        if (NavigationItem::where('group', 'city_sections')->count() === 0) {
            $citySections = [
                ['label' => 'Cover & Top Story', 'target' => '#sec-hero', 'sort_order' => 1],
                ['label' => 'Manifesto', 'target' => '#sec-manifesto', 'sort_order' => 2],
                ['label' => 'Featured Icons', 'target' => '#sec-featured-icons', 'sort_order' => 3],
                ['label' => 'Rising Talent', 'target' => '#sec-rising', 'sort_order' => 4],
                ['label' => 'Editorial Stories', 'target' => '#sec-stories', 'sort_order' => 5],
                ['label' => 'The List', 'target' => '#sec-the-list', 'sort_order' => 6],
                ['label' => 'Magazine', 'target' => '#sec-magazine', 'sort_order' => 7],
                ['label' => 'In {City}', 'target' => '#sec-in-city', 'sort_order' => 8],
            ];

            foreach ($citySections as $sec) {
                NavigationItem::create([
                    'label' => $sec['label'],
                    'group' => 'city_sections',
                    'type' => 'route',
                    'target' => $sec['target'],
                    'scope' => 'city',
                    'sort_order' => $sec['sort_order'],
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ]);
            }
        }

        // Default appearance, footer, homepage, and subscription settings
        $defaults = [
            'header_subscribe_label' => 'Subscribe',
            'header_show_search' => '1',
            'nav_theme_tone' => 'black',
            'nav_accent_color' => '#B51622',
            'nav_show_search' => '1',
            'nav_show_cities_box' => '1',
            'nav_cities_box_title' => 'Explore Cities',
            'nav_follow_handle' => '@cityicons.in',
            'advertise_email' => 'advertise@cityicons.in',
            'footer_tagline' => 'Independent city-focused editorial documentation.',
            'footer_subline' => 'Selected with purpose. Documented with responsibility.',
            'footer_subscribe_label' => 'Subscribe',
            'footer_advertise_label' => 'Advertise with Us',
            'footer_advertise_url' => '/contact?topic=advertise',
            'footer_copyright' => 'Selected with purpose. Documented with responsibility.',
            'facebook_url' => 'https://facebook.com/cityicons.in',
            'linkedin_url' => 'https://linkedin.com/company/cityicons',
            'twitter_url' => 'https://x.com/cityicons_in',
            'threads_url' => 'https://threads.net/@cityicons.in',
            'pinterest_url' => 'https://pinterest.com/cityicons',
            'home_show_news_strip' => '1',
            'home_show_weddings' => '1',
            'header_show_subscribe' => '1',
            'footer_show_explore' => '1',
            'footer_show_policies' => '1',
            'footer_show_social' => '1',
            'notify_subscribers_on_publish' => '1',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'general']
            );
        }

        // Preserve existing default homepage city visibility if none configured yet
        if (City::where('show_on_home', true)->count() === 0) {
            City::where('slug', 'bhavnagar')->update([
                'show_on_home' => true,
                'home_layout' => 'grid',
                'is_flagship' => true,
            ]);
            City::where('slug', 'mumbai')->update([
                'show_on_home' => true,
                'home_layout' => 'grid',
            ]);
            City::where('slug', 'ahmedabad')->update([
                'show_on_home' => true,
                'home_layout' => 'cinema',
            ]);
        }

        PageSection::ensureHomepageDefaults();

        Cache::forget('site_navigation');
        Cache::forget('site_settings');
        Cache::forget('nav_box_cities');
        Cache::forget('active_cities_nav');
        Cache::forget('national_sections');
    }
}
