<?php

namespace Tests\Feature;

use App\Models\AdBanner;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\MagazineEdition;
use App\Models\NavigationItem;
use App\Models\Nomination;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SearchAdminConnectionsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_search_covers_cities_pivot_categories_zero_query_and_json_parity(): void
    {
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $surat = City::create(['name' => 'Surat', 'slug' => 'surat', 'state' => 'Gujarat', 'is_active' => true]);
        $inactiveCity = City::create(['name' => 'HiddenTown', 'slug' => 'hiddentown', 'state' => 'Gujarat', 'is_active' => false]);

        $architecture = Category::create(['name' => 'Brick Architecture', 'slug' => 'brick-architecture', 'type' => 'person', 'is_active' => true]);
        $craft = Category::create(['name' => 'Handloom Heritage', 'slug' => 'handloom-heritage', 'type' => 'person', 'is_active' => true]);

        $person = Person::create([
            'name' => 'Meera Dave',
            'slug' => 'meera-dave',
            'profession' => 'Studio 0 Architect',
            'city_id' => $bhavnagar->id,
            'category_id' => $architecture->id,
            'status' => 'published',
        ]);
        $person->categories()->sync([$architecture->id, $craft->id]);

        Person::create([
            'name' => 'Arjun Patel',
            'slug' => 'arjun-patel',
            'profession' => 'Master Weaver',
            'city_id' => $surat->id,
            'category_id' => $craft->id,
            'status' => 'published',
        ]);

        // Empty query shows browse discovery links
        $this->get('/search')
            ->assertStatus(200)
            ->assertSee('Explore by City Edition')
            ->assertSee('Bhavnagar')
            ->assertDontSee('HiddenTown');

        // Zero query '0' is treated as a real search term
        $this->get('/search?q=0')
            ->assertStatus(200)
            ->assertSee('Meera Dave');

        // Matching by pivot category + city filter excludes other city
        $this->get('/search?q=Handloom&city=bhavnagar')
            ->assertStatus(200)
            ->assertSee('Meera Dave')
            ->assertDontSee('Arjun Patel');

        // JSON modal endpoint includes matching cities, categories, and pivot categories on people
        $this->getJson('/search?q=Bhavnagar')
            ->assertStatus(200)
            ->assertJsonPath('cities.0.name', 'Bhavnagar')
            ->assertJsonPath('cities.0.url', url('/bhavnagar'))
            ->assertJsonPath('people.0.name', 'Meera Dave');

        $this->getJson('/search?q=Handloom')
            ->assertStatus(200)
            ->assertJsonPath('categories.0.name', 'Handloom Heritage')
            ->assertJsonPath('categories.0.url', url('/category/handloom-heritage'))
            ->assertJsonPath('people.0.name', 'Meera Dave');
    }

    public function test_custom_page_city_scope_isolation_and_city_ad_banner_wiring(): void
    {
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);

        $nationalPage = CustomPage::create([
            'title' => 'National Manifesto',
            'slug' => 'national-manifesto',
            'scope' => 'national',
            'content_type' => 'custom_html',
            'body' => '<p>All India Desk</p>',
            'is_active' => true,
        ]);

        $sharedPage = CustomPage::create([
            'title' => 'Shared Directory Showcase',
            'slug' => 'shared-showcase',
            'scope' => 'all',
            'content_type' => 'custom_html',
            'body' => '<p>Shared Body</p>',
            'is_active' => true,
        ]);
        PageSection::create([
            'page_id' => $sharedPage->id,
            'section_key' => 'legacy-articles',
            'section_type' => 'articles_grid',
            'title' => 'Legacy Article Block Should Be Hidden',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // National-only page must 404 under city prefix
        $this->get('/p/national-manifesto')->assertStatus(200)->assertSee('National Manifesto');
        $this->get('/bhavnagar/p/national-manifesto')->assertStatus(404);

        // Shared custom page under city excludes legacy articles_grid sections
        $this->get('/bhavnagar/p/shared-showcase')
            ->assertStatus(200)
            ->assertSee('Shared Directory Showcase')
            ->assertDontSee('Legacy Article Block Should Be Hidden');

        // City-scoped AdBanner renders on /{city}, and draft paid-article ad falls back to /advertise
        AdBanner::create([
            'city_id' => $bhavnagar->id,
            'ad_type' => 'advertise',
            'brand_name' => 'Nilambagh Heritage Hotel',
            'caption' => 'Royal Bhavnagar Hospitality',
            'placement' => 'city',
            'is_active' => true,
        ]);

        $this->get('/bhavnagar')
            ->assertStatus(200)
            ->assertSee('Nilambagh Heritage Hotel')
            ->assertSee('id="sec-featured-icons"', false);

        $draftArticle = Article::create([
            'title' => 'Unpublished Partner Story',
            'slug' => 'unpublished-partner-story',
            'status' => 'draft',
            'city_id' => $bhavnagar->id,
        ]);
        $draftPaidAd = AdBanner::create([
            'city_id' => $bhavnagar->id,
            'ad_type' => 'article',
            'article_id' => $draftArticle->id,
            'target_url' => '/article/' . $draftArticle->id,
            'brand_name' => 'Draft Story Promo',
            'is_active' => true,
        ]);

        $this->assertSame(url('/bhavnagar/advertise'), $draftPaidAd->resolvedDestinationUrl($bhavnagar));
    }

    public function test_admin_nomination_convert_syncs_compound_city_and_pivot_categories_and_person_page_renders_gallery(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $design = Category::create(['name' => 'Design Studio', 'slug' => 'design-studio', 'type' => 'person', 'is_active' => true]);
        $tag = Tag::create(['name' => 'Patron', 'slug' => 'patron']);

        $nomination = Nomination::create([
            'nominee_name' => 'Kavita Jadeja',
            'nominee_city' => 'Bhavnagar, Gujarat',
            'nominee_profession' => 'Textile Archivist',
            'nominee_category_id' => $design->id,
            'nominee_social_instagram' => 'instagram.com/kavitajadeja',
            'nominator_name' => 'Rohan Shah',
            'nominator_email' => 'rohan@example.com',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->post('/admin/nominations/' . $nomination->id . '/convert', ['type' => 'icon'])
            ->assertRedirect();

        $person = Person::where('name', 'Kavita Jadeja')->firstOrFail();
        $this->assertSame($bhavnagar->id, (int) $person->city_id);
        $this->assertSame([$design->id], $person->categories()->pluck('categories.id')->all());

        // Publish with gallery and verify public person page hides public tags and renders gallery
        $person->update([
            'status' => 'published',
            'gallery_images' => ['/storage/people/gallery/sample-1.jpg'],
        ]);
        $person->tags()->sync([$tag->id]);

        $this->get('/person/' . $person->slug)
            ->assertStatus(200)
            ->assertSee('https://instagram.com/kavitajadeja', false)
            ->assertSee('/storage/people/gallery/sample-1.jpg', false)
            ->assertDontSee('Topics:')
            ->assertDontSee('Patron')
            ->assertSee(url('/bhavnagar/category/design-studio'), false);
    }

    public function test_admin_guards_category_clearing_settings_tab_city_destroy_and_switch_city(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $city = City::create(['name' => 'Rajkot', 'slug' => 'rajkot', 'state' => 'Gujarat', 'is_active' => true]);
        $catA = Category::create(['name' => 'Heritage', 'slug' => 'heritage', 'type' => 'person', 'is_active' => true]);
        $catB = Category::create(['name' => 'Craft', 'slug' => 'craft', 'type' => 'both', 'is_active' => true]);

        // Reserved city slug must be rejected
        $this->actingAs($admin)
            ->post('/admin/cities', [
                'name' => 'Admin Portal',
                'slug' => 'admin',
                'state' => 'Gujarat',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('slug');

        // Person category clearing via category_ids_present sentinel works even with zero checkboxes sent
        $person = Person::create([
            'name' => 'Devansh Mehta',
            'slug' => 'devansh-mehta',
            'city_id' => $city->id,
            'category_id' => $catA->id,
            'status' => 'published',
        ]);
        $person->categories()->sync([$catA->id]);

        $this->actingAs($admin)
            ->put('/admin/people/' . $person->id, [
                'name' => 'Devansh Mehta',
                'city_id' => $city->id,
                'status' => 'published',
                'category_ids_present' => '1',
            ])
            ->assertRedirect(route('admin.people.index'));

        $freshPerson = $person->fresh();
        $this->assertNull($freshPerson->category_id);
        $this->assertCount(0, $freshPerson->categories);

        // Categories index search & type filtering works
        $this->actingAs($admin)
            ->get('/admin/categories?search=Craft&type=both')
            ->assertStatus(200)
            ->assertSee('Craft')
            ->assertDontSee('Delete category Heritage?');

        // Settings save preserves active_tab redirect & header_show_subscribe=0 hides subscribe on city pages
        $this->actingAs($admin)
            ->post('/admin/settings', [
                'site_name' => 'CITYICONS',
                'header_subscribe_label' => 'Subscribe',
                'nav_theme_tone' => 'black',
                'nav_accent_color' => '#b51622',
                'footer_subscribe_label' => 'Subscribe',
                'footer_advertise_label' => 'Advertise with Us',
                'header_footer_controls_submitted' => '1',
                'active_tab' => 'brand',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'brand']));

        $this->assertSame('0', Setting::get('header_show_subscribe'));
        $this->get('/rajkot')->assertStatus(200)->assertDontSee('rm-header-btn-nominate', false);

        // switchCity from /admin/settings returns to dashboard instead of unsafe settings URL
        $this->actingAs($admin)
            ->from('/admin/settings')
            ->get('/admin/switch-city/' . $city->id)
            ->assertRedirect(route('admin.dashboard'));

        // Deleting a city deletes its city-scoped AdBanner and CustomPage rather than leaking them to national scope
        $cityAd = AdBanner::create(['city_id' => $city->id, 'ad_type' => 'advertise', 'brand_name' => 'Rajkot Ad', 'is_active' => true]);
        $cityPage = CustomPage::create(['city_id' => $city->id, 'title' => 'Rajkot Guide', 'slug' => 'rajkot-guide', 'scope' => 'city', 'content_type' => 'custom_html', 'is_active' => true]);

        $this->actingAs($admin)
            ->delete('/admin/cities/' . $city->id)
            ->assertRedirect(route('admin.cities.index'));

        $this->assertSoftDeleted('ad_banners', ['id' => $cityAd->id]);
        $this->assertDatabaseMissing('custom_pages', ['id' => $cityPage->id]);
    }

    public function test_home_city_showcases_do_not_starve_and_the_list_renders_clean_undated_records(): void
    {
        $cityOne = City::create([
            'name' => 'Ahmedabad',
            'slug' => 'ahmedabad',
            'state' => 'Gujarat',
            'is_active' => true,
            'show_on_home' => true,
            'home_sort_order' => 1,
        ]);
        $cityTwo = City::create([
            'name' => 'Vadodara',
            'slug' => 'vadodara',
            'state' => 'Gujarat',
            'is_active' => true,
            'show_on_home' => true,
            'home_sort_order' => 2,
        ]);

        // Seed 30 icons in Ahmedabad with lower sort_order than Vadodara
        for ($i = 1; $i <= 30; $i++) {
            Person::create([
                'name' => "Ahmedabad Icon {$i}",
                'slug' => "ahmedabad-icon-{$i}",
                'city_id' => $cityOne->id,
                'status' => 'published',
                'sort_order' => $i,
            ]);
        }

        Person::create([
            'name' => 'Vadodara Showcase Luminaries',
            'slug' => 'vadodara-showcase-luminaries',
            'city_id' => $cityTwo->id,
            'status' => 'published',
            'sort_order' => 100,
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Vadodara Showcase Luminaries');

        // Dated + undated profiles on /the-list separate cleanly and render aria-labels
        Person::create([
            'name' => 'Dated December Icon',
            'slug' => 'dated-december-icon',
            'city_id' => $cityTwo->id,
            'status' => 'published',
            'year' => 2026,
            'month' => 12,
        ]);

        $this->get('/vadodara/the-list')
            ->assertStatus(200)
            ->assertSee('aria-label="Archive Year"', false)
            ->assertSee('Dated December Icon')
            ->assertSee('Ongoing Permanent Archive')
            ->assertSee('Vadodara Showcase Luminaries');

        // Inactive navigation items do not suppress fallbacks
        NavigationItem::create([
            'label' => 'Disabled Item',
            'group' => 'main',
            'type' => 'custom_url',
            'target' => '/disabled',
            'is_active' => false,
        ]);
        Cache::flush();

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('/disabled');
    }

    public function test_city_street_views_most_recent_and_live_rotation_pool(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'tagline' => 'Coast, Heritage & Living Culture',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        foreach (range(1, 9) as $i) {
            Person::create([
                'name' => "Bhavnagar Luminary {$i}",
                'slug' => "bhavnagar-luminary-{$i}",
                'city_id' => $city->id,
                'status' => 'published',
                'portrait_image' => "/uploads/icon-{$i}.jpg",
            ]);
        }

        $res = $this->get('/bhavnagar')->assertStatus(200);
        $res->assertSee('data-city-rotator-root', false);
        $res->assertSee('data-city-icons-pool', false);
        $res->assertSee('rm-street-grid', false);
        $res->assertSee('rm-street-card--primary', false);
        $res->assertSee('id="sec-most-recent"', false);
        $res->assertSee('rm-recent-grid', false);
        $res->assertSee('Most Recent');
        $res->assertDontSee('id="sec-the-list"', false);

        // Ensure all 9 icons are included in the live rotation JSON pool
        preg_match('/<script type="application\/json" data-city-icons-pool>(.*?)<\/script>/s', $res->getContent(), $poolMatch);
        $this->assertNotEmpty($poolMatch[1] ?? '');
        $poolData = json_decode($poolMatch[1], true);
        $this->assertIsArray($poolData);
        $this->assertCount(9, $poolData);

        // Verify page reload shuffles order (probabilistically deterministic over retries across 9! permutations)
        $firstOrder = array_column($poolData, 'name');
        $orderChanged = false;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $nextRes = $this->get('/bhavnagar')->assertStatus(200);
            preg_match('/<script type="application\/json" data-city-icons-pool>(.*?)<\/script>/s', $nextRes->getContent(), $nextMatch);
            $nextOrder = array_column(json_decode($nextMatch[1], true) ?: [], 'name');
            if ($nextOrder !== $firstOrder) {
                $orderChanged = true;
                break;
            }
        }
        $this->assertTrue($orderChanged, 'Expected city icons showcase order to shuffle across page reloads.');
    }

    public function test_admin_hero_checkbox_requires_hero_image_and_controls_hero_visibility(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'tagline' => 'Coast & Craft Heritage',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        // 1. Checking show_in_hero without uploading hero_image_file must fail validation cleanly
        $this->actingAs($admin)
            ->post('/admin/people', [
                'name' => 'Hero Without Banner',
                'city_id' => $city->id,
                'status' => 'published',
                'show_in_hero' => '1',
            ])
            ->assertSessionHasErrors('hero_image_file');

        $this->assertDatabaseMissing('people', ['name' => 'Hero Without Banner']);

        // 2. Uploading portrait + unchecked show_in_hero stores Icon cleanly but keeps it OUT of Hero
        $portraitFile = \Illuminate\Http\UploadedFile::fake()->image('portrait.jpg', 800, 1000);
        $this->actingAs($admin)
            ->post('/admin/people', [
                'name' => 'Street Views Only Icon',
                'city_id' => $city->id,
                'status' => 'published',
                'portrait_image_file' => $portraitFile,
            ])
            ->assertRedirect(route('admin.people.index'));

        $nonHeroIcon = Person::where('name', 'Street Views Only Icon')->firstOrFail();
        $this->assertFalse((bool) $nonHeroIcon->show_in_hero);
        $this->assertNull($nonHeroIcon->hero_image);

        // City page renders fallback hero (never portrait headshot) when 0 hero-enabled Icons exist
        $cityPageWithoutHero = $this->get('/bhavnagar')->assertStatus(200);
        $cityPageWithoutHero->assertSee('rm-hero-slide--fallback', false);
        $cityPageWithoutHero->assertSee('Street Views Only Icon');

        // Homepage Hero also excludes non-hero Icon
        $homeWithoutHero = $this->get('/')->assertStatus(200);
        $homeWithoutHero->assertDontSee('hero-big-banner--spotlight', false);

        // 3. Checking show_in_hero + uploading 16:9 hero_image_file puts ONLY that Icon in City & Home Hero
        $heroBannerFile = \Illuminate\Http\UploadedFile::fake()->image('hero-cover.jpg', 1600, 900);
        $this->actingAs($admin)
            ->post('/admin/people', [
                'name' => 'Opted In Hero Luminary',
                'city_id' => $city->id,
                'status' => 'published',
                'show_in_hero' => '1',
                'portrait_image_file' => \Illuminate\Http\UploadedFile::fake()->image('luminary-portrait.jpg', 800, 1000),
                'hero_image_file' => $heroBannerFile,
            ])
            ->assertRedirect(route('admin.people.index'));

        $heroIcon = Person::where('name', 'Opted In Hero Luminary')->firstOrFail();
        $this->assertTrue((bool) $heroIcon->show_in_hero);
        $this->assertStringStartsWith('/storage/people/heroes/', (string) $heroIcon->hero_image);

        $cityPageWithHero = $this->get('/bhavnagar')->assertStatus(200);
        $cityPageWithHero->assertSee($heroIcon->hero_image, false);
        $cityPageWithHero->assertSee('Opted In Hero Luminary');
        $cityPageWithHero->assertDontSee('rm-hero-slide--fallback', false);

        $homeWithHero = $this->get('/')->assertStatus(200);
        $homeWithHero->assertSee('hero-big-banner--spotlight', false);
        $homeWithHero->assertSee($heroIcon->hero_image, false);
        $homeWithHero->assertSee('Opted In Hero Luminary');

        // Unchecking show_in_hero removes it cleanly from Hero on update
        $this->actingAs($admin)
            ->put('/admin/people/' . $heroIcon->id, [
                'name' => 'Opted In Hero Luminary',
                'city_id' => $city->id,
                'status' => 'published',
                'show_in_hero' => '0',
            ])
            ->assertRedirect(route('admin.people.index'));

        $this->assertFalse((bool) $heroIcon->fresh()->show_in_hero);
        $this->get('/bhavnagar')->assertStatus(200)->assertSee('rm-hero-slide--fallback', false);
    }

    public function test_drawer_omits_hardcoded_publication_and_city_single_page_menus(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        // 1. City drawer never renders "{City} Single Page", "All-India Portal", or hardcoded "PUBLICATION" menu
        $cityRes = $this->get('/bhavnagar')->assertStatus(200);
        $cityHtml = $cityRes->getContent();
        $drawerStart = strpos($cityHtml, 'id="vogue-drawer"');
        $drawerEnd = strpos($cityHtml, '</aside>', (int) $drawerStart);
        $this->assertNotFalse($drawerStart);
        $this->assertNotFalse($drawerEnd);
        $cityDrawerHtml = substr($cityHtml, $drawerStart, $drawerEnd - $drawerStart);

        $this->assertStringNotContainsString('Bhavnagar Single Page', $cityDrawerHtml);
        $this->assertStringNotContainsString('All-India Portal', $cityDrawerHtml);
        $this->assertStringNotContainsString('>PUBLICATION<', $cityDrawerHtml);

        // 2. Main site drawer preserves the PUBLICATION menu (About, Nominate, Advertise With Us, Contact)
        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $hDrawerStart = strpos($homeHtml, 'id="vogue-drawer"');
        $hDrawerEnd = strpos($homeHtml, '</aside>', (int) $hDrawerStart);
        $this->assertNotFalse($hDrawerStart);
        $this->assertNotFalse($hDrawerEnd);
        $homeDrawerHtml = substr($homeHtml, $hDrawerStart, $hDrawerEnd - $hDrawerStart);

        $this->assertStringContainsString('>PUBLICATION<', $homeDrawerHtml);
        $this->assertStringContainsString('About', $homeDrawerHtml);
        $this->assertStringContainsString('Advertise With Us', $homeDrawerHtml);

        // 3. When Admin adds a dynamic publication nav item, it shows in National drawer (still excluded on city page)
        NavigationItem::create([
            'label' => 'Editorial Charter',
            'group' => 'publication',
            'scope' => 'national',
            'type' => 'custom_url',
            'target' => '/editorial-charter',
            'is_active' => true,
        ]);
        Cache::flush();

        $configuredHomeHtml = $this->get('/')->assertStatus(200)->getContent();
        $cStart = strpos($configuredHomeHtml, 'id="vogue-drawer"');
        $cEnd = strpos($configuredHomeHtml, '</aside>', (int) $cStart);
        $configuredDrawer = substr($configuredHomeHtml, $cStart, $cEnd - $cStart);
        $this->assertStringContainsString('>PUBLICATION<', $configuredDrawer);
        $this->assertStringContainsString('Editorial Charter', $configuredDrawer);

        $configuredCityHtml = $this->get('/bhavnagar')->assertStatus(200)->getContent();
        $ccStart = strpos($configuredCityHtml, 'id="vogue-drawer"');
        $ccEnd = strpos($configuredCityHtml, '</aside>', (int) $ccStart);
        $this->assertStringNotContainsString('>PUBLICATION<', substr($configuredCityHtml, $ccStart, $ccEnd - $ccStart));
    }

    public function test_ad_banners_include_four_second_autohide_attribute(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        AdBanner::create([
            'city_id' => $city->id,
            'ad_type' => 'advertise',
            'brand_name' => 'Timed Bhavnagar Partner',
            'placement' => 'city',
            'is_active' => true,
        ]);

        $nationalAd = AdBanner::create([
            'city_id' => null,
            'ad_type' => 'advertise',
            'brand_name' => 'National Permanent Partner',
            'placement' => 'home',
            'is_active' => true,
        ]);

        // Main homepage keeps ads permanently visible without data-ad-autohide
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('National Permanent Partner')
            ->assertDontSee('data-ad-autohide', false);

        // City-wise page auto-hides quickly (3000ms)
        $this->get('/bhavnagar')
            ->assertStatus(200)
            ->assertSee('Timed Bhavnagar Partner')
            ->assertSee('data-ad-autohide="3000"', false);
    }

    public function test_luxury_editorial_city_hero_slider_and_dynamic_fields(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);
        $cat = Category::create(['name' => 'Architecture', 'slug' => 'architecture', 'type' => 'person', 'is_active' => true]);

        foreach (range(1, 3) as $idx) {
            Person::create([
                'name' => "Editorial Icon {$idx}",
                'slug' => "editorial-icon-{$idx}",
                'tagline' => "Pioneering architectural heritage across Gohilwad {$idx}.",
                'city_id' => $city->id,
                'category_id' => $cat->id,
                'show_in_hero' => true,
                'is_featured' => $idx === 1,
                'hero_image' => "/storage/people/heroes/bhavnagar-{$idx}.jpg",
                'status' => 'published',
            ]);
        }

        $res = $this->get('/bhavnagar')->assertStatus(200);
        $res->assertSee('ci-city-hero', false);
        $res->assertSee('ci-hero-editorial', false);
        $res->assertSee('Architecture');
        $res->assertSee('Pioneering architectural heritage across Gohilwad', false);
        $res->assertSee('Explore Profile');
        $res->assertSee('Featured Personality');
        $res->assertSee('object-position: center 20%;', false);
        $res->assertSee('data-hero-current', false);
        $res->assertSee('03');
        $res->assertSee('ci-hero-progress__fill', false);
        $res->assertSee('rm-edge-prev', false);
        $res->assertSee('rm-edge-next', false);
        $res->assertDontSee('class="rm-hero-dots"', false);
    }

    public function test_city_hero_loads_hero_enabled_icons_even_beyond_sixty_city_records(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        // Oldest hero-enabled icon created before 65 newer non-hero icons
        $oldHero = Person::create([
            'name' => 'Archive Hero Elder',
            'slug' => 'archive-hero-elder',
            'city_id' => $city->id,
            'show_in_hero' => true,
            'hero_image' => '/storage/people/heroes/archive-elder.jpg',
            'status' => 'published',
        ]);
        $oldHero->forceFill(['created_at' => now()->subDays(10)])->save();

        foreach (range(1, 65) as $idx) {
            Person::create([
                'name' => "Newer Directory Icon {$idx}",
                'slug' => "newer-directory-icon-{$idx}",
                'city_id' => $city->id,
                'show_in_hero' => false,
                'status' => 'published',
            ]);
        }

        $res = $this->get('/bhavnagar')->assertStatus(200);
        $res->assertSee('/storage/people/heroes/archive-elder.jpg', false);
        $res->assertSee('Archive Hero Elder');
    }
}
