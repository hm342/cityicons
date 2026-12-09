<?php

namespace Tests\Feature;

use App\Mail\NewStoryPublishedMail;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\NavigationItem;
use App\Models\Person;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppDesignAndAdminControlsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_homepage_removes_horizontal_navbars_and_uses_fullscreen_drawer_and_single_footer(): void
    {
        $city = City::create([
            'name' => 'Surat',
            'slug' => 'surat',
            'state' => 'Gujarat',
            'is_active' => true,
            'show_in_nav' => true,
            'show_on_home' => true,
            'home_layout' => 'grid',
            'sort_order' => 1,
        ]);

        $category = Category::create([
            'name' => 'Fashion',
            'slug' => 'fashion',
            'type' => 'article',
            'is_active' => true,
        ]);

        Article::create([
            'title' => 'Silk Looms of Surat',
            'slug' => 'silk-looms-of-surat',
            'excerpt' => 'Craftsmanship documented.',
            'body' => '<p>Story body.</p>',
            'city_id' => $city->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'is_cover' => true,
        ]);

        NavigationItem::create([
            'label' => 'Fashion',
            'group' => 'main',
            'type' => 'category',
            'target' => 'fashion',
            'category_id' => $category->id,
            'scope' => 'all',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        NavigationItem::create([
            'label' => 'About',
            'group' => 'publication',
            'type' => 'route',
            'target' => 'about',
            'scope' => 'all',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        NavigationItem::create([
            'label' => 'Editorial Policy',
            'group' => 'policies',
            'type' => 'route',
            'target' => 'policies/editorial',
            'scope' => 'all',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        NavigationItem::create([
            'label' => 'Stories',
            'group' => 'footer_explore',
            'type' => 'route',
            'target' => 'stories',
            'scope' => 'all',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        NavigationItem::create([
            'label' => 'Privacy Policy',
            'group' => 'footer_policies',
            'type' => 'route',
            'target' => 'policies/privacy',
            'scope' => 'all',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        // Horizontal navbars removed
        $response->assertDontSee('class="city-navbar"', false);
        $response->assertDontSee('class="rm-subnav"', false);
        // Header & footer use Subscribe instead of Nominate a Story
        $response->assertDontSee('Nominate a Story');
        $response->assertSee('data-open-subscribe', false);
        // Fullscreen nav & single-part footer structure
        $response->assertSee('id="vogue-drawer"', false);
        $response->assertSee('ci-fs-nav', false);
        $response->assertSee('/category/fashion', false);
        $response->assertSee('Explore Cities');
        $response->assertSee('Surat');
        // Single-part footer with Explore, Policies, Contact, Subscribe, Advertise with Us, and NO Information column
        $response->assertSee('ci-footer-single', false);
        $response->assertSee('Advertise with Us');
        $response->assertDontSee('>Information<', false);
        // Dynamic homepage city section rendered without hardcoded city names
        $response->assertSee('Silk Looms of Surat');
    }

    public function test_city_edition_page_removes_subnav_and_renders_subscribe_cta(): void
    {
        $city = City::create([
            'name' => 'Jaipur',
            'slug' => 'jaipur',
            'state' => 'Rajasthan',
            'is_active' => true,
            'show_in_nav' => true,
            'is_flagship' => true,
        ]);

        $response = $this->get('/jaipur');

        $response->assertStatus(200);
        $response->assertDontSee('class="rm-subnav"', false);
        $response->assertDontSee('Nominate a Story');
        $response->assertSee('data-open-subscribe', false);
        $response->assertSee('Flagship Edition');
    }

    public function test_category_wise_pages_render_matching_articles(): void
    {
        $fashion = Category::create([
            'name' => 'Fashion',
            'slug' => 'fashion',
            'type' => 'article',
            'description' => 'Style and craftsmanship.',
            'is_active' => true,
        ]);

        $beauty = Category::create([
            'name' => 'Beauty',
            'slug' => 'beauty',
            'type' => 'article',
            'is_active' => true,
        ]);

        Article::create([
            'title' => 'Handloom Couture Feature',
            'slug' => 'handloom-couture-feature',
            'category_id' => $fashion->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        Article::create([
            'title' => 'Botanical Skincare Rituals',
            'slug' => 'botanical-skincare-rituals',
            'category_id' => $beauty->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->get('/category/fashion');

        $response->assertStatus(200);
        $response->assertSee('Handloom Couture Feature');
        $response->assertDontSee('Botanical Skincare Rituals');
    }

    public function test_subscribe_endpoint_stores_subscriber_and_unsubscribe_works(): void
    {
        $city = City::create([
            'name' => 'Mumbai',
            'slug' => 'mumbai',
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        $response = $this->postJson('/newsletter', [
            'email' => 'reader@example.com',
            'city_id' => $city->id,
            'source' => 'header',
            'privacy_consent' => true,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $subscriber = Subscriber::where('email', 'reader@example.com')->first();
        $this->assertNotNull($subscriber);
        $this->assertTrue($subscriber->is_active);
        $this->assertSame($city->id, $subscriber->city_id);
        $this->assertNotEmpty($subscriber->unsubscribe_token);

        $unsubResponse = $this->get('/unsubscribe/' . $subscriber->unsubscribe_token);
        $unsubResponse->assertRedirect('/');
        $this->assertFalse($subscriber->fresh()->is_active);
    }

    public function test_publishing_new_article_notifies_matching_subscribers_once(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $cityA = City::create(['name' => 'City A', 'slug' => 'city-a', 'state' => 'State', 'is_active' => true]);
        $cityB = City::create(['name' => 'City B', 'slug' => 'city-b', 'state' => 'State', 'is_active' => true]);

        Subscriber::create([
            'email' => 'national@example.com',
            'city_id' => null,
            'source' => 'footer',
            'is_active' => true,
            'subscribed_at' => now(),
        ]);

        Subscriber::create([
            'email' => 'citya@example.com',
            'city_id' => $cityA->id,
            'source' => 'footer',
            'is_active' => true,
            'subscribed_at' => now(),
        ]);

        Subscriber::create([
            'email' => 'cityb@example.com',
            'city_id' => $cityB->id,
            'source' => 'footer',
            'is_active' => true,
            'subscribed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post('/admin/articles', [
            'title' => 'New City A Dispatch',
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'city_id' => $cityA->id,
            'notify_subscribers' => '1',
        ]);

        $response->assertRedirect(route('admin.articles.index'));

        Mail::assertSent(NewStoryPublishedMail::class, 2);
        Mail::assertSent(NewStoryPublishedMail::class, fn (NewStoryPublishedMail $mail) => $mail->hasTo('national@example.com'));
        Mail::assertSent(NewStoryPublishedMail::class, fn (NewStoryPublishedMail $mail) => $mail->hasTo('citya@example.com'));
        Mail::assertNotSent(NewStoryPublishedMail::class, fn (NewStoryPublishedMail $mail) => $mail->hasTo('cityb@example.com'));

        $article = Article::where('title', 'New City A Dispatch')->firstOrFail();
        $this->assertNotNull($article->notified_at);

        // Updating the already-notified article does not send duplicate emails
        Mail::fake();
        $this->actingAs($admin)->put('/admin/articles/' . $article->id, [
            'title' => 'New City A Dispatch Updated',
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'city_id' => $cityA->id,
        ]);
        Mail::assertNothingSent();
    }

    public function test_admin_navigation_manager_and_cities_box_controls(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['name' => 'Beauty', 'slug' => 'beauty', 'type' => 'article', 'is_active' => true]);
        $city1 = City::create(['name' => 'Pune', 'slug' => 'pune', 'state' => 'Maharashtra', 'is_active' => true, 'show_in_nav' => true]);
        $city2 = City::create(['name' => 'Goa', 'slug' => 'goa', 'state' => 'Goa', 'is_active' => true, 'show_in_nav' => true]);

        $this->actingAs($admin)->post('/admin/navigation', [
            'label' => 'Beauty',
            'group' => 'main',
            'type' => 'category',
            'category_id' => $category->id,
            'scope' => 'all',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('navigation_items', [
            'label' => 'Beauty',
            'group' => 'main',
            'type' => 'category',
            'target' => 'beauty',
        ]);

        // Hide Goa from bottom Cities Box while keeping Pune visible
        $this->actingAs($admin)->post('/admin/navigation/cities-box', [
            'nav_show_cities_box' => '1',
            'nav_cities_box_title' => 'Choose Your City',
            'city_nav_ids' => [$city1->id],
            'city_orders' => [$city1->id => 1, $city2->id => 2],
        ])->assertRedirect();

        $this->assertTrue($city1->fresh()->show_in_nav);
        $this->assertFalse($city2->fresh()->show_in_nav);

        $home = $this->get('/');
        $home->assertSee('Choose Your City');
        $home->assertSee('Pune');
        $home->assertDontSee('href="' . url('/goa') . '"', false);
    }

    public function test_rbac_restricts_contributor_and_allows_super_admin_controls(): void
    {
        $contributor = User::factory()->create(['role' => 'contributor']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($contributor)->get('/admin')->assertStatus(200);
        $this->actingAs($contributor)->get('/admin/articles')->assertStatus(200);

        $this->actingAs($contributor)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($contributor)->get('/admin/navigation')->assertStatus(403);
        $this->actingAs($contributor)->get('/admin/users')->assertStatus(403);
        $this->actingAs($contributor)->get('/admin/cities')->assertStatus(403);
        $this->actingAs($contributor)->get('/admin/categories')->assertStatus(403);

        $this->actingAs($superAdmin)->get('/admin/settings')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/admin/navigation')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/admin/users')->assertStatus(200);
    }

    public function test_bulk_actions_and_soft_delete_restore_for_articles_and_people(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $article = Article::create(['title' => 'Draft Feature', 'slug' => 'draft-feature', 'status' => 'draft']);
        $person = Person::create(['name' => 'Aarav Shah', 'slug' => 'aarav-shah', 'type' => 'icon', 'status' => 'draft']);

        $this->actingAs($editor)->post('/admin/articles/bulk', [
            'action' => 'delete',
            'ids' => [$article->id],
        ])->assertRedirect();

        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $this->actingAs($editor)->post('/admin/articles/' . $article->id . '/restore')
            ->assertRedirect();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'deleted_at' => null]);

        $this->actingAs($editor)->post('/admin/people/bulk', [
            'action' => 'publish',
            'ids' => [$person->id],
        ])->assertRedirect();

        $this->assertSame('published', $person->fresh()->status);
    }

    public function test_admin_settings_and_team_user_management_controls(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $city = City::create([
            'name' => 'Baroda',
            'slug' => 'baroda',
            'state' => 'Gujarat',
            'is_active' => true,
            'show_on_home' => false,
        ]);

        Article::create([
            'title' => 'Baroda Heritage Walk',
            'slug' => 'baroda-heritage-walk',
            'city_id' => $city->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        // Update site & design settings + enable Baroda on homepage with cinema layout
        $this->actingAs($superAdmin)->post('/admin/settings', [
            'site_name' => 'CITYICONS',
            'tagline' => 'India Edition',
            'header_subscribe_label' => 'Join Updates',
            'nav_theme_tone' => 'gray',
            'nav_accent_color' => '#B51622',
            'nav_cities_box_title' => 'Cities',
            'footer_subscribe_label' => 'Subscribe Now',
            'footer_advertise_label' => 'Partner With Us',
            'footer_advertise_url' => '/contact',
            'home_cities_submitted' => '1',
            'home_city_ids' => [$city->id],
            'city_home_layouts' => [$city->id => 'cinema'],
        ])->assertRedirect();

        $this->assertTrue($city->fresh()->show_on_home);
        $this->assertSame('cinema', $city->fresh()->home_layout);

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Join Updates');
        $home->assertSee('ci-fs-nav--gray', false);
        $home->assertSee('Subscribe Now');
        $home->assertSee('Partner With Us');
        $home->assertSee('Baroda Heritage Walk');

        // Team user CRUD
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Meera Editor',
            'email' => 'meera@cityicons.in',
            'role' => 'editor',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'meera@cityicons.in',
            'role' => 'editor',
        ]);
    }

    public function test_security_hardening_article_body_xss_like_escaping_and_headers(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['name' => 'Culture', 'slug' => 'culture', 'type' => 'article', 'is_active' => true]);

        // 1. Article body renders cleanly and strips script/event handlers (XSS defense)
        $article = Article::create([
            'title' => 'Safe Rich Story',
            'slug' => 'safe-rich-story',
            'body' => '<p onclick="alert(1)">Hello <strong>world</strong></p><script>alert("xss")</script><a href="javascript:alert(2)">bad</a>',
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $res = $this->get('/article/' . $article->id);
        $res->assertStatus(200);
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertSee('<strong>world</strong>', false);
        $res->assertDontSee('<script>alert("xss")</script>', false);
        $res->assertDontSee('onclick=', false);
        $res->assertDontSee('javascript:alert', false);

        // 2. Nomination rejects javascript: URLs in profile_link
        $nomRes = $this->post('/nominate', [
            'nominee_name' => 'Test Nominee',
            'profession' => 'Architect',
            'city_connection' => 'Surat',
            'category' => 'Culture',
            'about_nominee' => 'Bio',
            'achievements' => 'Awards',
            'why_documented' => 'Impact',
            'profile_link' => 'javascript:alert(1)',
            'nominator_name' => 'Nominator',
            'email' => 'nom@example.com',
            'phone' => '9999999999',
            'confirm_accurate' => '1',
            'confirm_permission' => '1',
            'confirm_editorial' => '1',
            'confirm_privacy' => '1',
        ]);
        $nomRes->assertSessionHasErrors('profile_link');

        // 3. LIKE wildcard % in search does not match arbitrary records
        $searchRes = $this->get('/search?q=%25');
        $searchRes->assertStatus(200);
        $searchRes->assertDontSee('Safe Rich Story');

        // 4. Duplicate Category/Brand/Tag names generate unique slugs without 500 error
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Culture',
            'type' => 'article',
        ])->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'culture-1']);

        // 5. Navigation URL rejects javascript: scheme
        $this->actingAs($admin)->post('/admin/navigation', [
            'label' => 'Evil',
            'group' => 'main',
            'type' => 'url',
            'target' => 'javascript:alert(1)',
            'scope' => 'all',
        ])->assertSessionHasErrors('target');
    }

    public function test_custom_role_with_granular_permissions_and_city_wise_isolation(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);

        $bhavnagarArticle = Article::create([
            'title' => 'Bhavnagar Heritage Story',
            'slug' => 'bhavnagar-heritage-story',
            'city_id' => $bhavnagar->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        // Super Admin creates custom Mumbai Manager role
        $this->actingAs($superAdmin)->post('/admin/roles', [
            'name' => 'Mumbai City Manager',
            'description' => 'Controls all Mumbai content only.',
            'all_cities' => '0',
            'city_ids' => [$mumbai->id],
            'permissions' => [
                'dashboard.view',
                'articles.view',
                'articles.create',
                'articles.edit',
                'articles.publish',
                'articles.delete',
                'people.view',
                'people.create',
                'people.edit',
            ],
        ])->assertRedirect(route('admin.roles.index'));

        $mumbaiRole = \App\Models\Role::where('slug', 'mumbai-city-manager')->firstOrFail();

        $mumbaiManager = User::factory()->create([
            'role' => $mumbaiRole->slug,
            'role_id' => $mumbaiRole->id,
            'city_scope' => 'inherit',
        ]);

        // Spoofed city_id for another city must be rejected with 403
        $this->actingAs($mumbaiManager)->post('/admin/articles', [
            'title' => 'Unauthorized Bhavnagar Post',
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'city_id' => $bhavnagar->id,
        ])->assertStatus(403);

        // Authorized submission creates article strictly inside Mumbai
        $this->actingAs($mumbaiManager)->post('/admin/articles', [
            'title' => 'Mumbai Marine Drive Essay',
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'city_id' => $mumbai->id,
        ])->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseHas('articles', [
            'title' => 'Mumbai Marine Drive Essay',
            'city_id' => $mumbai->id,
        ]);

        // Cannot view/edit/delete Bhavnagar's article
        $this->actingAs($mumbaiManager)->get('/admin/articles/' . $bhavnagarArticle->id . '/edit')->assertStatus(403);
        $this->actingAs($mumbaiManager)->delete('/admin/articles/' . $bhavnagarArticle->id)->assertStatus(403);

        // Cannot switch out of Mumbai or access unauthorized admin modules
        $this->actingAs($mumbaiManager)->get('/admin/switch-city/all')->assertStatus(403);
        $this->actingAs($mumbaiManager)->get('/admin/switch-city/' . $bhavnagar->id)->assertStatus(403);
        $this->actingAs($mumbaiManager)->get('/admin/cities')->assertStatus(403);
        $this->actingAs($mumbaiManager)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($mumbaiManager)->get('/admin/subscribers')->assertStatus(403);
    }

    public function test_super_admin_can_add_clean_isolated_city_and_delete_city(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $bhavnagar = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
            'is_flagship' => true,
        ]);

        Article::create([
            'title' => 'Bhavnagar Only Story',
            'slug' => 'bhavnagar-only-story',
            'city_id' => $bhavnagar->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        \App\Models\Brand::create([
            'name' => 'National Partner Co',
            'slug' => 'national-partner-co',
            'city_id' => null,
            'is_active' => true,
        ]);

        // Create clean Mumbai edition
        $this->actingAs($superAdmin)->post('/admin/cities', [
            'name' => 'Mumbai',
            'state' => 'Maharashtra',
            'tagline' => 'Maximum City',
            'is_active' => '1',
            'show_in_nav' => '1',
        ])->assertRedirect(route('admin.cities.index'));

        $mumbai = City::where('slug', 'mumbai')->firstOrFail();

        // Mumbai page must be completely clean, contain zero Bhavnagar stories, and auto-hide empty data sections
        $mumbaiPage = $this->get('/mumbai');
        $mumbaiPage->assertStatus(200);
        $mumbaiPage->assertDontSee('Bhavnagar Only Story');
        $mumbaiPage->assertSee('#sec-hero', false);
        $mumbaiPage->assertSee('#sec-manifesto', false);
        $mumbaiPage->assertDontSee('ci-city-empty-card', false);
        $mumbaiPage->assertDontSee('The Permanent Mumbai Record');
        $mumbaiPage->assertDontSee('#sec-the-list', false);

        // Mumbai brands must NOT pull National/global brands
        $mumbaiBrands = $this->get('/mumbai/featured-brands');
        $mumbaiBrands->assertStatus(200);
        $mumbaiBrands->assertDontSee('National Partner Co');

        // Delete city cleanly
        $this->actingAs($superAdmin)->delete('/admin/cities/' . $mumbai->id)
            ->assertRedirect(route('admin.cities.index'));
        $this->assertDatabaseMissing('cities', ['id' => $mumbai->id]);
    }

    public function test_city_about_page_is_removed_and_city_navigation_uses_section_links(): void
    {
        $bhavnagar = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
            'show_in_nav' => true,
        ]);

        // City-wise about page no longer exists
        $this->get('/bhavnagar/about')->assertStatus(404);

        // National About page still works
        $this->get('/about')->assertStatus(200)->assertSee('About CityIcons');

        // Seed one Icon and one Article for Bhavnagar to confirm populated sections appear while empty ones stay hidden
        Person::create([
            'name' => 'Bhavnagar Patron',
            'slug' => 'bhavnagar-patron',
            'city_id' => $bhavnagar->id,
            'type' => 'icon',
            'status' => 'published',
        ]);
        Article::create([
            'title' => 'Bhavnagar Harbour Feature',
            'slug' => 'bhavnagar-harbour-feature',
            'city_id' => $bhavnagar->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        // City page drawer navigation contains section links only for populated sections
        $cityResponse = $this->get('/bhavnagar');
        $cityResponse->assertStatus(200);
        $cityResponse->assertSee('#sec-featured-icons', false);
        $cityResponse->assertSee('#sec-stories', false);
        $cityResponse->assertSee('#sec-in-city', false);
        $cityResponse->assertDontSee('#sec-rising', false);
        $cityResponse->assertDontSee('#sec-magazine', false);
        $cityResponse->assertDontSee('/bhavnagar/about', false);
    }

    public function test_city_locked_role_blocked_from_national_settings_and_can_manage_own_city_sections(): void
    {
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);
        $surat = City::create(['name' => 'Surat', 'slug' => 'surat', 'state' => 'Gujarat', 'is_active' => true]);

        $mumbaiRole = \App\Models\Role::create([
            'name' => 'Mumbai Exclusive Admin',
            'slug' => 'mumbai-exclusive-admin',
            'is_system' => false,
            'is_super_admin' => false,
            'all_cities' => false,
            'permissions' => ['dashboard.view', 'city_sections.manage', 'navigation.manage', 'settings.manage'],
        ]);
        $mumbaiRole->cities()->sync([$mumbai->id]);

        $user = User::factory()->create([
            'role' => $mumbaiRole->slug,
            'role_id' => $mumbaiRole->id,
            'city_scope' => 'inherit',
        ]);

        // Blocked from National Settings & National Navigation even if permissions are checked
        $this->actingAs($user)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($user)->get('/admin/navigation')->assertStatus(403);

        // Blocked from editing Surat's sections
        $this->actingAs($user)->get('/admin/city-sections?city_id=' . $surat->id)->assertStatus(403);

        // Allowed to manage Mumbai's own sections & customize section nav
        $this->actingAs($user)->post('/admin/city-sections/' . $mumbai->id, [
            'sections' => [
                'hero' => ['nav_label' => 'Cover', 'title' => 'Mumbai Cover', 'subtitle' => 'Main', 'order' => 1, 'enabled' => '1', 'show_in_nav' => '1'],
                'manifesto' => ['nav_label' => 'Manifesto', 'title' => 'Manifesto', 'subtitle' => 'Sub', 'order' => 2, 'enabled' => '1', 'show_in_nav' => '1'],
                'featured_icons' => ['nav_label' => 'Mumbai Icons', 'title' => 'Mumbai Icons Heading', 'subtitle' => 'Sub', 'order' => 3, 'enabled' => '1', 'show_in_nav' => '1'],
                'rising' => ['nav_label' => 'Rising Talent', 'title' => 'Rising', 'subtitle' => 'Sub', 'order' => 4, 'show_in_nav' => '0', 'show_in_nav' => '1'],
                'stories' => ['nav_label' => 'Mumbai Stories', 'title' => 'Mumbai Deep Reads', 'subtitle' => 'Sub', 'order' => 5, 'enabled' => '1', 'show_in_nav' => '1'],
                'the_list' => ['nav_label' => 'The List', 'title' => 'The List', 'subtitle' => 'Sub', 'order' => 6, 'enabled' => '1', 'show_in_nav' => '1'],
                'magazine' => ['nav_label' => 'Magazine', 'title' => 'Magazine', 'subtitle' => 'Sub', 'order' => 7, 'enabled' => '1', 'show_in_nav' => '1'],
                'in_city' => ['nav_label' => 'In Mumbai', 'title' => 'In Mumbai', 'subtitle' => 'Sub', 'order' => 8, 'enabled' => '1', 'show_in_nav' => '1'],
                'closing' => ['nav_label' => 'Closing', 'title' => 'Closing', 'subtitle' => 'Note', 'order' => 9, 'enabled' => '1'],
            ],
        ])->assertRedirect();

        Person::create([
            'name' => 'Mumbai Craft Icon',
            'slug' => 'mumbai-craft-icon',
            'city_id' => $mumbai->id,
            'type' => 'icon',
            'status' => 'published',
        ]);
        Article::create([
            'title' => 'Mumbai Harbour Essay',
            'slug' => 'mumbai-harbour-essay',
            'city_id' => $mumbai->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $mumbaiRes = $this->get('/mumbai');
        $mumbaiRes->assertStatus(200);
        $mumbaiRes->assertSee('Mumbai Icons Heading');
        $mumbaiRes->assertSee('Mumbai Deep Reads');
        $mumbaiRes->assertDontSee('id="sec-rising"', false);
        $mumbaiRes->assertDontSee('#sec-rising', false);
    }

    public function test_custom_menu_page_builder_and_local_only_image_forms(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['name' => 'Architecture', 'slug' => 'architecture', 'type' => 'article', 'is_active' => true]);

        Article::create([
            'title' => 'Art Deco Bombay',
            'slug' => 'art-deco-bombay',
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        // Ensure data-entry forms no longer show external URL image link inputs
        $this->actingAs($superAdmin)->get('/admin/articles/create')
            ->assertStatus(200)
            ->assertDontSee('cover_image_url')
            ->assertSee('data-local-upload', false);

        // Create a Custom Page with category feed + auto bind to navigation drawer
        $this->actingAs($superAdmin)->post('/admin/pages', [
            'title' => 'Architecture Showcase',
            'subtitle' => 'Exploring historic facades.',
            'scope' => 'national',
            'content_type' => 'articles_category',
            'category_id' => $category->id,
            'items_limit' => 8,
            'is_active' => '1',
            'add_to_main_nav' => '1',
        ])->assertRedirect(route('admin.pages.index'));

        $this->get('/p/architecture-showcase')
            ->assertStatus(200)
            ->assertSee('Architecture Showcase')
            ->assertSee('Art Deco Bombay');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('/p/architecture-showcase', false);
    }

    public function test_about_contact_and_all_policy_pages_are_permanent_in_left_slidenav_and_footer(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        // Zero navigation_items exist in DB — permanent links must still render
        $this->assertSame(0, NavigationItem::count());

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee(url('/about'), false);
        $home->assertSee(url('/contact'), false);
        foreach (array_keys(\App\Support\EditorialLinks::policies()) as $policySlug) {
            $home->assertSee(url('/policies/' . $policySlug), false);
            $this->get('/policies/' . $policySlug)->assertStatus(200);
        }

        // City edition left slidenav shows permanent global /about, city /contact, and city policy pages
        $cityRes = $this->get('/bhavnagar');
        $cityRes->assertStatus(200);
        $cityRes->assertSee(url('/about'), false);
        $cityRes->assertSee(url('/bhavnagar/contact'), false);
        $cityRes->assertDontSee('/bhavnagar/about', false);
        foreach (array_keys(\App\Support\EditorialLinks::policies()) as $policySlug) {
            $cityRes->assertSee(url('/bhavnagar/policies/' . $policySlug), false);
            $this->get('/bhavnagar/policies/' . $policySlug)->assertStatus(200);
        }
    }

    public function test_landing_page_has_permanent_home_link_and_clean_city_home_design(): void
    {
        // Clean empty database: 0 cities, 0 articles, 0 navigation items
        $emptyHome = $this->get('/');
        $emptyHome->assertStatus(200);
        $emptyHome->assertSee('hero-big-banner--fallback', false);
        $emptyHome->assertSee('ci-landing-editions-empty', false);
        // Permanent Home link rendered inside Primary Editorial Navigation & footer even with 0 nav rows
        $emptyHome->assertSee('<span>Home</span>', false);
        $emptyHome->assertSee('<a href="' . url('/') . '">Home</a>', false);

        // Add a brand-new clean city without articles, people, or magazine issues
        $city = City::create([
            'name' => 'Mumbai',
            'slug' => 'mumbai',
            'state' => 'Maharashtra',
            'tagline' => 'Maximum City, Documented.',
            'accent_color' => '#C81620',
            'is_active' => true,
            'show_in_nav' => true,
            'show_on_home' => true,
        ]);
        Cache::flush();

        $homeWithCity = $this->get('/');
        $homeWithCity->assertStatus(200);
        $homeWithCity->assertSee('ci-city-showcase-empty', false);
        $homeWithCity->assertSee('Mumbai Icons');
        $homeWithCity->assertSee(url('/mumbai'), false);

        $cityPage = $this->get('/mumbai');
        $cityPage->assertStatus(200);
        $cityPage->assertSee('rm-hero-slide--fallback', false);
        $cityPage->assertSee('--city-accent: #C81620', false);
        $cityPage->assertSee('Maximum City, Documented.');
        $cityPage->assertDontSee('ci-city-empty-card', false);
        $cityPage->assertDontSee('Mumbai Icons Selection Underway');
    }

    public function test_admin_full_crud_cycle_and_article_publishing(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        // 1. City CRUD
        $this->actingAs($superAdmin)->post('/admin/cities', [
            'name' => 'Ahmedabad',
            'state' => 'Gujarat',
            'tagline' => 'Heritage & Modernism',
            'accent_color' => '#B51622',
            'is_active' => '1',
            'show_in_nav' => '1',
            'show_on_home' => '1',
        ])->assertRedirect(route('admin.cities.index'));

        $city = City::where('slug', 'ahmedabad')->firstOrFail();

        $this->actingAs($superAdmin)->put('/admin/cities/' . $city->id, [
            'name' => 'Ahmedabad',
            'state' => 'Gujarat',
            'tagline' => 'Design, Looms & Pol Architecture',
            'accent_color' => '#C81620',
            'is_active' => '1',
            'show_in_nav' => '1',
            'show_on_home' => '1',
        ])->assertRedirect(route('admin.cities.index'));

        $this->assertSame('Design, Looms & Pol Architecture', $city->fresh()->tagline);

        // 2. Category & Tag CRUD
        $this->actingAs($superAdmin)->post('/admin/categories', [
            'name' => 'Architecture',
            'type' => 'article',
            'color' => '#B51622',
            'is_active' => '1',
        ])->assertRedirect();

        $category = Category::where('slug', 'architecture')->firstOrFail();

        $this->actingAs($superAdmin)->put('/admin/categories/' . $category->id, [
            'name' => 'Heritage & Architecture',
            'type' => 'article',
            'color' => '#111111',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('Heritage & Architecture', $category->fresh()->name);

        $this->actingAs($superAdmin)->post('/admin/tags', [
            'name' => 'Pol Houses',
        ])->assertRedirect();

        $tag = \App\Models\Tag::where('slug', 'pol-houses')->firstOrFail();

        // 3. Article Create (Publish), Read, Update, Soft Delete, Restore, Force Delete
        $this->actingAs($superAdmin)->post('/admin/articles', [
            'title' => 'Timber Pol Courtyards of Old Ahmedabad',
            'excerpt' => 'How carved wooden facades shaped resilient civic communities.',
            'body' => '<p>Detailed architectural documentation across centuries.</p>',
            'author_name' => 'Editorial Desk',
            'category_id' => $category->id,
            'city_id' => $city->id,
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'is_cover' => '1',
            'is_featured' => '1',
            'read_time' => '6 min read',
            'tags' => [$tag->id],
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('title', 'Timber Pol Courtyards of Old Ahmedabad')->firstOrFail();
        $this->assertSame('published', $article->status);
        $this->assertTrue($article->is_cover);

        // Verify live frontend rendering
        $this->actingAs($superAdmin)->get('/admin/articles')->assertStatus(200)->assertSee('Timber Pol Courtyards of Old Ahmedabad');
        $this->get('/')->assertStatus(200)->assertSee('Timber Pol Courtyards of Old Ahmedabad');
        $this->get('/ahmedabad')->assertStatus(200)->assertSee('Timber Pol Courtyards of Old Ahmedabad');
        $this->get('/article/' . $article->id)->assertStatus(200)->assertSee('Detailed architectural documentation across centuries.');

        // Update article
        $this->actingAs($superAdmin)->put('/admin/articles/' . $article->id, [
            'title' => 'Timber Pol Courtyards of Historic Ahmedabad',
            'excerpt' => 'Updated standfirst.',
            'body' => '<p>Updated body content.</p>',
            'category_id' => $category->id,
            'city_id' => $city->id,
            'type' => 'story',
            'section' => 'general',
            'status' => 'published',
            'is_cover' => '1',
            'is_featured' => '1',
        ])->assertRedirect(route('admin.articles.index'));

        $this->assertSame('Timber Pol Courtyards of Historic Ahmedabad', $article->fresh()->title);

        // Soft Delete -> Trash -> Restore -> Force Delete
        $this->actingAs($superAdmin)->delete('/admin/articles/' . $article->id)->assertRedirect(route('admin.articles.index'));
        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $this->actingAs($superAdmin)->post('/admin/articles/' . $article->id . '/restore')
            ->assertRedirect(route('admin.articles.index', ['trashed' => 1]));
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'deleted_at' => null]);

        $this->actingAs($superAdmin)->delete('/admin/articles/' . $article->id)->assertRedirect();
        $this->actingAs($superAdmin)->delete('/admin/articles/' . $article->id . '/force')
            ->assertRedirect(route('admin.articles.index', ['trashed' => 1]));
        $this->assertDatabaseMissing('articles', ['id' => $article->id]);

        // 4. Category & Tag Delete cleanup
        $this->actingAs($superAdmin)->delete('/admin/tags/' . $tag->id)->assertRedirect();
        $this->assertSoftDeleted('tags', ['id' => $tag->id]);

        $this->actingAs($superAdmin)->delete('/admin/categories/' . $category->id)->assertRedirect();
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_nominations_subscribers_categories_and_tags_support_full_admin_crud_workflow(): void
    {
        \App\Models\Role::ensureDefaults();
        $superRoleId = \App\Models\Role::where('slug', 'super_admin')->value('id');
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@cityicons.com',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'role_id' => $superRoleId,
        ]);

        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        $cat = Category::create([
            'name' => 'Culture',
            'slug' => 'culture',
            'type' => 'article',
            'city_id' => $city->id,
            'is_active' => true,
        ]);

        $tag = \App\Models\Tag::create([
            'name' => 'Old Tag',
            'slug' => 'old-tag',
            'city_id' => $city->id,
        ]);

        // Categories & Tags Edit UI + Global Toggle Update
        $this->actingAs($superAdmin)->get('/admin/categories')->assertStatus(200)->assertSee('openCategoryEditModal');
        $this->actingAs($superAdmin)->put('/admin/categories/' . $cat->id, [
            'name' => 'Culture & Arts',
            'type' => 'person',
            'color' => '#2a7d6e',
            'description' => 'Updated category description.',
            'sort_order' => 2,
            'is_active' => '1',
            'is_global' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $cat->id, 'name' => 'Culture & Arts', 'city_id' => null]);

        $this->actingAs($superAdmin)->get('/admin/tags')->assertStatus(200)->assertSee('openTagEditModal');
        $this->actingAs($superAdmin)->put('/admin/tags/' . $tag->id, [
            'name' => 'Renamed Tag',
            'is_global' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'Renamed Tag', 'city_id' => null]);

        // Nominations Full CRUD: Create -> Store -> Show -> Edit -> Update -> Delete
        $this->actingAs($superAdmin)->get('/admin/nominations/create')->assertStatus(200)->assertSee('Create New Nomination');
        $this->actingAs($superAdmin)->post('/admin/nominations', [
            'nominee_name' => 'Kiran Vyas',
            'nominee_city' => 'Bhavnagar',
            'nominee_profession' => 'Architect',
            'nominee_category_id' => $cat->id,
            'nominee_description' => 'Restored historic public facades.',
            'nominator_name' => 'Desk Lead',
            'nominator_email' => 'desk@cityicons.com',
            'nominator_phone' => '+91 99999 11111',
            'relationship_to_nominee' => 'Editorial Desk',
            'status' => 'reviewed',
            'admin_notes' => 'Initial verification started.',
        ])->assertRedirect();

        $nomination = \App\Models\Nomination::where('nominee_name', 'Kiran Vyas')->firstOrFail();
        $this->actingAs($superAdmin)->get('/admin/nominations/' . $nomination->id . '/edit')->assertStatus(200)->assertSee('Kiran Vyas');

        $this->actingAs($superAdmin)->put('/admin/nominations/' . $nomination->id, [
            'nominee_name' => 'Kiran Vyas Updated',
            'nominee_city' => 'Bhavnagar',
            'nominee_profession' => 'Master Architect',
            'nominee_category_id' => $cat->id,
            'nominee_description' => 'Updated narrative.',
            'nominator_name' => 'Desk Lead',
            'nominator_email' => 'desk@cityicons.com',
            'status' => 'approved',
            'admin_notes' => 'Approved by editorial board.',
        ])->assertRedirect(route('admin.nominations.show', $nomination->id));
        $this->assertDatabaseHas('nominations', ['id' => $nomination->id, 'nominee_name' => 'Kiran Vyas Updated', 'status' => 'approved']);

        $this->actingAs($superAdmin)->delete('/admin/nominations/' . $nomination->id)->assertRedirect(route('admin.nominations.index'));
        $this->assertSoftDeleted('nominations', ['id' => $nomination->id]);

        // Subscribers Full CRUD: Create -> Store -> Edit -> Update -> Toggle -> Delete
        $this->actingAs($superAdmin)->get('/admin/subscribers/create')->assertStatus(200)->assertSee('Add Subscriber');
        $this->actingAs($superAdmin)->post('/admin/subscribers', [
            'email' => 'testreader@example.com',
            'name' => 'Test Reader',
            'city_id' => $city->id,
            'source' => 'other',
            'is_active' => '1',
        ])->assertRedirect(route('admin.subscribers.index'));

        $sub = Subscriber::where('email', 'testreader@example.com')->firstOrFail();
        $this->actingAs($superAdmin)->get('/admin/subscribers/' . $sub->id . '/edit')->assertStatus(200)->assertSee('testreader@example.com');

        $this->actingAs($superAdmin)->put('/admin/subscribers/' . $sub->id, [
            'email' => 'updatedreader@example.com',
            'name' => 'Updated Reader',
            'city_id' => $city->id,
            'source' => 'homepage',
            'is_active' => '1',
        ])->assertRedirect(route('admin.subscribers.index'));
        $this->assertDatabaseHas('subscribers', ['id' => $sub->id, 'email' => 'updatedreader@example.com', 'name' => 'Updated Reader']);

        $this->actingAs($superAdmin)->post('/admin/subscribers/' . $sub->id . '/toggle')->assertRedirect();
        $this->assertFalse((bool) $sub->fresh()->is_active);

        $this->actingAs($superAdmin)->delete('/admin/subscribers/' . $sub->id)->assertRedirect();
        $this->assertDatabaseMissing('subscribers', ['id' => $sub->id]);
    }

    public function test_database_seeder_populates_admin_cityicons_com_and_multi_field_data_across_all_tables(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::where('email', 'admin@cityicons.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password123', $admin->password));
        $this->assertTrue($admin->canAccessAdmin());

        $this->assertGreaterThanOrEqual(10, City::count());
        $this->assertGreaterThanOrEqual(14, Category::count());
        $this->assertGreaterThanOrEqual(40, \App\Models\Tag::count());
        $this->assertGreaterThanOrEqual(25, Article::count());
        $this->assertGreaterThanOrEqual(15, Person::count());
        $this->assertGreaterThanOrEqual(5, \App\Models\Brand::count());
        $this->assertGreaterThanOrEqual(6, \App\Models\MagazineEdition::count());
        $this->assertGreaterThanOrEqual(5, \App\Models\Nomination::count());
        $this->assertGreaterThanOrEqual(7, Subscriber::count());
        $this->assertGreaterThanOrEqual(3, \App\Models\CustomPage::count());

        // Verify seeded frontend pages & admin login/dashboard load cleanly
        $this->get('/')->assertStatus(200)->assertSee('Velvet, Patola');
        $this->get('/bhavnagar')->assertStatus(200)->assertSee('Bhavnagar');
        $this->get('/surat')->assertStatus(200)->assertSee('Textile Futures of Surat');
        $this->get('/jaipur')->assertStatus(200)->assertSee('Block Prints of Bagru');
        $this->get('/bhavnagar/magazine')->assertStatus(200)->assertSee('Bhavnagar Issue 02');
        $this->get('/bhavnagar/featured-brands')->assertStatus(200)->assertSee('Nilambag Heritage Crafts');
        $this->actingAs($admin)->get('/admin')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/nominations')->assertStatus(200)->assertSee('Dr. Rajeshwari Kulkarni');
        $this->actingAs($admin)->get('/admin/subscribers')->assertStatus(200)->assertSee('reader.india@example.com');
    }

    public function test_magazine_pdf_upload_renders_cover_book_and_explore_more_open_rows(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \App\Models\Role::ensureDefaults();
        $superRoleId = \App\Models\Role::where('slug', 'super_admin')->value('id');
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@cityicons.com',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'role_id' => $superRoleId,
        ]);

        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        // Fake minimal valid PDF + 1x1 valid PNG data URL generated cover
        $pdf = \Illuminate\Http\UploadedFile::fake()->create('issue03.pdf', 120, 'application/pdf');
        $fakePngDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

        $this->actingAs($admin)->post('/admin/magazine-editions', [
            'city_id' => $city->id,
            'issue_number' => 3,
            'title' => 'Issue 03 — The Monsoon Archive',
            'description' => 'Full interactive PDF magazine showcase.',
            'published_date' => '2026-12-05',
            'is_active' => '1',
            'pdf_file' => $pdf,
            'detected_page_count' => 8,
            'generated_cover_data' => $fakePngDataUrl,
        ])->assertRedirect(route('admin.magazine-editions.index'));

        $edition = \App\Models\MagazineEdition::where('issue_number', 3)->firstOrFail();
        $this->assertNotNull($edition->pdf_path);
        $this->assertSame(8, $edition->page_count);
        $this->assertNotNull($edition->cover_image);

        // City page #sec-magazine renders single-rack 3D bookshelf + Explore More CTA, zero toolbar or eyebrows
        $this->get('/bhavnagar')
            ->assertStatus(200)
            ->assertSee('Explore Our Collection')
            ->assertSee('ci-shelf-rack', false)
            ->assertSee('ci-shelf-slot__ledge', false)
            ->assertSee('ci-book-3d', false)
            ->assertSee('data-open-book', false)
            ->assertSee('ciBookReaderModal', false)
            ->assertDontSee('ci-flipbook-toolbar', false)
            ->assertDontSee('Interactive Flipbook')
            ->assertSee('Explore More Magazines')
            ->assertSee($edition->pdf_path, false);

        // Explore More page renders multi-rack 3D digital bookshelf + fullscreen modal + PDF downloads
        $this->get('/bhavnagar/magazine')
            ->assertStatus(200)
            ->assertSee('Explore Our Collection')
            ->assertSee('ci-bookshelf-racks', false)
            ->assertSee('ci-shelf-rack', false)
            ->assertSee('ci-book-3d', false)
            ->assertSee('ciBookReaderModal', false)
            ->assertSee('Open Magazine')
            ->assertDontSee('ci-flipbook-toolbar', false)
            ->assertDontSee('ci-mag-book-row', false)
            ->assertSee('Issue 03 — The Monsoon Archive')
            ->assertSee('8 Pages');
    }

    public function test_admin_can_build_dynamic_national_homepage_sections_by_category_city_and_limit(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);

        $beauty = Category::create(['name' => 'Beauty', 'slug' => 'beauty', 'type' => 'article', 'is_active' => true]);
        $tech = Category::create(['name' => 'Tech', 'slug' => 'tech', 'type' => 'article', 'is_active' => true]);

        Article::create(['title' => 'Botanical Skincare Revival', 'slug' => 'botanical-skincare', 'category_id' => $beauty->id, 'city_id' => $mumbai->id, 'status' => 'published', 'published_at' => now()->subMinutes(10)]);
        Article::create(['title' => 'Legacy Perfumers of Kannauj', 'slug' => 'perfumers-kannauj', 'category_id' => $beauty->id, 'city_id' => $mumbai->id, 'status' => 'published', 'published_at' => now()->subMinutes(5)]);
        Article::create(['title' => 'Clean Beauty Dispatch Three', 'slug' => 'clean-beauty-three', 'category_id' => $beauty->id, 'city_id' => $mumbai->id, 'status' => 'published', 'published_at' => now()->subMinutes(1)]);
        Article::create(['title' => 'Cloud Infra Story Unrelated', 'slug' => 'cloud-infra-unrelated', 'category_id' => $tech->id, 'city_id' => $mumbai->id, 'status' => 'published', 'published_at' => now()->subMinutes(2)]);

        // Visit homepage builder & confirm defaults initialize cleanly
        $this->actingAs($admin)->get('/admin/homepage')->assertStatus(200);

        // Hide city showcases & news strip so we isolate our Beauty category section assertion cleanly
        \App\Models\PageSection::whereNull('page_id')->update(['is_active' => false]);

        // Add a dynamic Beauty Category feed limited to 2 items sorted alphabetical
        $this->actingAs($admin)->post('/admin/homepage', [
            'section_type' => 'articles_grid',
            'layout' => 'sticky_lead',
            'title' => 'Beauty & Grooming Edit',
            'category_id' => $beauty->id,
            'sort_by' => 'latest',
            'items_limit' => 2,
            'background_tone' => 'default',
            'is_active' => '1',
        ])->assertRedirect(route('admin.homepage.index'));

        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('Beauty &amp; Grooming Edit', false);
        $home->assertSee('Clean Beauty Dispatch Three');
        $home->assertSee('Legacy Perfumers of Kannauj');
        $home->assertDontSee('Botanical Skincare Revival'); // Respects items_limit = 2
        $home->assertDontSee('Cloud Infra Story Unrelated'); // Respects category_id = Beauty

        // Toggle section off -> hides from homepage
        $beautySec = \App\Models\PageSection::where('title', 'Beauty & Grooming Edit')->firstOrFail();
        $this->actingAs($admin)->post('/admin/homepage/' . $beautySec->id . '/toggle')->assertRedirect();
        $this->get('/')->assertDontSee('Beauty &amp; Grooming Edit', false);
    }

    public function test_custom_page_supports_multiple_reusable_dynamic_sections(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $jaipur = City::create(['name' => 'Jaipur', 'slug' => 'jaipur', 'state' => 'Rajasthan', 'is_active' => true]);
        $beauty = Category::create(['name' => 'Beauty', 'slug' => 'beauty', 'type' => 'article', 'is_active' => true]);
        $design = Category::create(['name' => 'Design', 'slug' => 'design', 'type' => 'article', 'is_active' => true]);

        Article::create(['title' => 'Ayurvedic Apothecary Jaipur', 'slug' => 'ayurvedic-apothecary', 'category_id' => $beauty->id, 'city_id' => $jaipur->id, 'status' => 'published', 'published_at' => now()->subMinute()]);
        Article::create(['title' => 'Block Print Architecture', 'slug' => 'block-print-arch', 'category_id' => $design->id, 'city_id' => $jaipur->id, 'status' => 'published', 'published_at' => now()->subMinute()]);

        Person::create(['name' => 'Meera Artisan', 'slug' => 'meera-artisan', 'type' => 'icon', 'city_id' => $jaipur->id, 'category_id' => $beauty->id, 'status' => 'published']);

        $this->actingAs($admin)->post('/admin/pages', [
            'title' => 'Beauty Collective',
            'slug' => 'beauty-collective',
            'scope' => 'national',
            'content_type' => 'custom_html',
            'body' => '<p>Intro manifesto for Indian beauty.</p>',
            'meta_title' => 'Beauty Collective — Custom SEO Title',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pages.index'));

        $page = \App\Models\CustomPage::where('slug', 'beauty-collective')->firstOrFail();

        // Add Section 1: Beauty Category Articles
        $this->actingAs($admin)->post('/admin/pages/' . $page->id . '/sections', [
            'section_type' => 'articles_grid',
            'layout' => '4col',
            'title' => 'Beauty Stories',
            'category_id' => $beauty->id,
            'sort_by' => 'latest',
            'items_limit' => 4,
            'background_tone' => 'paper',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pages.edit', $page->id));

        // Add Section 2: Beauty Icons Directory
        $this->actingAs($admin)->post('/admin/pages/' . $page->id . '/sections', [
            'section_type' => 'people_directory',
            'layout' => '4col',
            'title' => 'Beauty Creators',
            'category_id' => $beauty->id,
            'person_type' => 'icon',
            'sort_by' => 'sort_order',
            'items_limit' => 4,
            'background_tone' => 'default',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pages.edit', $page->id));

        foreach (['/p/beauty-collective', '/page/beauty-collective'] as $url) {
            $res = $this->get($url)->assertStatus(200);
            $res->assertSee('Beauty Collective — Custom SEO Title');
            $res->assertSee('Beauty Stories');
            $res->assertSee('Ayurvedic Apothecary Jaipur');
            $res->assertDontSee('Block Print Architecture');
            $res->assertSee('Beauty Creators');
            $res->assertSee('Meera Artisan');
        }
    }

    public function test_admin_controls_national_top_header_drawer_and_footer_without_hardcoding(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $beauty = Category::create(['name' => 'Beauty', 'slug' => 'beauty', 'type' => 'article', 'is_active' => true]);

        // Seed National Navigation items + verify Admin has 100% control (even hiding default links)
        $this->actingAs($admin)->post('/admin/navigation', [
            'label' => 'Beauty Guide',
            'group' => 'header',
            'type' => 'category',
            'category_id' => $beauty->id,
            'scope' => 'national',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/navigation', [
            'label' => 'Custom Drawer Only',
            'group' => 'main',
            'type' => 'route',
            'target' => 'stories',
            'scope' => 'national',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/navigation', [
            'label' => 'Custom Explore Link',
            'group' => 'footer_explore',
            'type' => 'route',
            'target' => 'magazine',
            'scope' => 'national',
            'is_active' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/settings', [
            'site_name' => 'CITYICONS',
            'tagline' => 'National Archive',
            'header_subscribe_label' => 'Join National',
            'header_show_subscribe' => '1',
            'header_show_search' => '1',
            'header_footer_controls_submitted' => '1',
            'nav_theme_tone' => 'black',
            'nav_accent_color' => '#B51622',
            'footer_subscribe_label' => 'Join Footer',
            'footer_advertise_label' => 'Partner',
            'footer_explore_title' => 'Curated Links',
            'footer_show_explore' => '1',
            'footer_show_policies' => '0',
            'footer_show_social' => '1',
        ])->assertRedirect();

        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('Beauty Guide');
        $home->assertSee('/category/beauty', false);
        $home->assertSee('Custom Drawer Only');
        $home->assertSee('Curated Links');
        $home->assertSee('Custom Explore Link');
        $home->assertDontSee('class="ci-footer-col__title">Policies<', false);

        // City-wise page remains completely untouched & isolated (auto-hiding empty sections cleanly)
        $cityRes = $this->get('/bhavnagar')->assertStatus(200);
        $cityRes->assertDontSee('Beauty Guide');
        $cityRes->assertSee('#sec-hero', false);
        $cityRes->assertSee('#sec-manifesto', false);
    }

    public function test_admin_category_menu_toggle_drives_national_menu_while_keeping_city_menu_fixed(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);

        $beauty = Category::create(['name' => 'Beauty', 'slug' => 'beauty', 'type' => 'article', 'is_active' => true, 'show_in_menu' => false]);
        $heritage = Category::create(['name' => 'Heritage', 'slug' => 'heritage', 'type' => 'article', 'is_active' => true, 'show_in_menu' => false]);

        // Initially neither is in National Menu
        $homeBefore = $this->get('/')->assertStatus(200);
        $homeBefore->assertDontSee('/category/beauty', false);
        $homeBefore->assertDontSee('/category/heritage', false);

        // Admin toggles Beauty into National Main Menu
        $this->actingAs($admin)->post("/admin/categories/{$beauty->id}/toggle-menu")->assertRedirect();
        $beauty->refresh();
        $this->assertTrue($beauty->show_in_menu);

        $homeAfter = $this->get('/')->assertStatus(200);
        $homeAfter->assertSee('/category/beauty', false);
        $homeAfter->assertSee('Beauty');
        $homeAfter->assertDontSee('/category/heritage', false);
        $homeAfter->assertDontSee('class="ci-header-top-links"', false);

        // City Edition keeps its fixed section navigation menu (only populated sections & structural frame shown)
        $cityRes = $this->get('/bhavnagar')->assertStatus(200);
        $cityRes->assertSee('#sec-hero', false);
        $cityRes->assertSee('#sec-manifesto', false);
        $cityRes->assertDontSee('ci-city-empty-card', false);
        $cityRes->assertDontSee('class="ci-header-top-links"', false);
    }

    public function test_category_hub_displays_multi_city_articles_blogs_icons_magazines_and_pdf_attachments(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = User::factory()->create(['role' => 'super_admin']);

        $jaipur = City::create(['name' => 'Jaipur', 'slug' => 'jaipur', 'state' => 'Rajasthan', 'is_active' => true]);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);

        $beauty = Category::create([
            'name' => 'Beauty',
            'slug' => 'beauty',
            'type' => 'article',
            'description' => 'All-India botanical & craft beauty.',
            'is_active' => true,
            'show_in_menu' => true,
        ]);
        $heritage = Category::create(['name' => 'Heritage', 'slug' => 'heritage', 'type' => 'article', 'is_active' => true]);

        // 1. Admin creates an Article with PDF upload & Beauty category
        $articlePdf = \Illuminate\Http\UploadedFile::fake()->create('ayurveda-guide.pdf', 120, 'application/pdf');
        $this->actingAs($admin)->post('/admin/articles', [
            'title' => 'Jaipur Botanical Rituals Article',
            'city_id' => $jaipur->id,
            'category_id' => $beauty->id,
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'pdf_file' => $articlePdf,
            'notify_subscribers' => '0',
        ])->assertRedirect();

        // 2. Beauty longform blog from Mumbai + Heritage article (for /stories category showcase)
        Article::create([
            'title' => 'Mumbai Atelier Journal Blog',
            'slug' => 'mumbai-atelier-journal-blog',
            'city_id' => $mumbai->id,
            'category_id' => $beauty->id,
            'type' => 'story',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        Article::create([
            'title' => 'Stepwells of Rajasthan Article',
            'slug' => 'stepwells-of-rajasthan-article',
            'city_id' => $jaipur->id,
            'category_id' => $heritage->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        // 3. Beauty Icon across cities
        Person::create([
            'name' => 'Dr. Meera Kapoor',
            'slug' => 'dr-meera-kapoor',
            'city_id' => $mumbai->id,
            'category_id' => $beauty->id,
            'type' => 'icon',
            'status' => 'published',
        ]);

        // 4. Admin uploads Magazine Edition attached to Beauty category
        $magPdf = \Illuminate\Http\UploadedFile::fake()->create('beauty-issue-07.pdf', 200, 'application/pdf');
        $this->actingAs($admin)->post('/admin/magazine-editions', [
            'city_id' => $jaipur->id,
            'category_id' => $beauty->id,
            'issue_number' => 7,
            'title' => 'Beauty Issue Vol 7',
            'pdf_file' => $magPdf,
            'is_active' => '1',
        ])->assertRedirect();

        // Verify /category/beauty renders all 4 distinct sections with mixed city items & Explore More buttons
        $catPage = $this->get('/category/beauty')->assertStatus(200);
        $catPage->assertSee('Articles');
        $catPage->assertSee('Jaipur Botanical Rituals Article');
        $catPage->assertSee('Blogs &amp; Stories', false);
        $catPage->assertSee('Mumbai Atelier Journal Blog');
        $catPage->assertSee('Icons &amp; Profiles', false);
        $catPage->assertSee('Dr. Meera Kapoor');
        $catPage->assertSee('Magazine Editions');
        $catPage->assertSee('Beauty Issue Vol 7');
        $catPage->assertSee('/stories?category=beauty&amp;type=article', false);
        $catPage->assertSee('/stories?category=beauty&amp;type=story', false);
        $catPage->assertSee('/icons?category=beauty', false);
        $catPage->assertSee('/magazine?category=beauty', false);

        // Verify Explore More destinations honor type & category filters
        $articlesFeed = $this->get('/stories?category=beauty&type=article')->assertStatus(200);
        $articlesFeed->assertSee('Jaipur Botanical Rituals Article');
        $articlesFeed->assertDontSee('Mumbai Atelier Journal Blog');

        $allArticlesByCat = $this->get('/stories?type=article')->assertStatus(200);
        $allArticlesByCat->assertSee('Jaipur Botanical Rituals Article');
        $allArticlesByCat->assertSee('Stepwells of Rajasthan Article');

        $magFiltered = $this->get('/magazine?category=beauty')->assertStatus(200);
        $magFiltered->assertSee('Beauty Issue Vol 7');

        // Verify uploaded Article PDF shows on /article/{id}
        $createdArticle = Article::where('title', 'Jaipur Botanical Rituals Article')->firstOrFail();
        $this->assertNotNull($createdArticle->pdf_path);
        $articlePage = $this->get("/article/{$createdArticle->id}")->assertStatus(200);
        $articlePage->assertSee('Open PDF');
    }

    public function test_city_wise_pages_use_open_real_moments_styling_and_top_category_explore_pages(): void
    {
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $fashion = Category::create(['name' => 'Fashion', 'slug' => 'fashion', 'type' => 'article', 'is_active' => true]);
        $heritage = Category::create(['name' => 'Heritage', 'slug' => 'heritage', 'type' => 'article', 'is_active' => true]);

        Article::create([
            'title' => 'Bhavnagar Indigo Dye Craft',
            'slug' => 'bhavnagar-indigo-dye-craft',
            'city_id' => $bhavnagar->id,
            'category_id' => $fashion->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        Article::create([
            'title' => 'Gaurishankar Lake Walks',
            'slug' => 'gaurishankar-lake-walks',
            'city_id' => $bhavnagar->id,
            'category_id' => $heritage->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        Person::create([
            'name' => 'Raghav Mehta',
            'slug' => 'raghav-mehta',
            'city_id' => $bhavnagar->id,
            'category_id' => $fashion->id,
            'type' => 'icon',
            'status' => 'published',
        ]);

        Person::create([
            'name' => 'Kavita Shah',
            'slug' => 'kavita-shah',
            'city_id' => $bhavnagar->id,
            'category_id' => $heritage->id,
            'type' => 'icon',
            'status' => 'published',
        ]);

        // City homepage keeps fixed section nav inside drawer, zero horizontal navbar, and clean Explore links
        $cityHome = $this->get('/bhavnagar')->assertStatus(200);
        $cityHome->assertDontSee('class="ci-header-top-links"', false);
        $cityHome->assertSee('#sec-featured-icons', false);
        $cityHome->assertSee('#sec-stories', false);
        $cityHome->assertSee('/bhavnagar/stories?type=article', false);
        $cityHome->assertSee('/bhavnagar/icons', false);
        $cityHome->assertSee('class="rm-explore-link"', false);

        // Clicking Explore All Articles opens /bhavnagar/stories?type=article with ALL Bhavnagar articles & top category tabs
        $cityArticles = $this->get('/bhavnagar/stories?type=article')->assertStatus(200);
        $cityArticles->assertSee('rm-filter-pill', false);
        $cityArticles->assertSee('Fashion');
        $cityArticles->assertSee('Heritage');
        $cityArticles->assertSee('Bhavnagar Indigo Dye Craft');
        $cityArticles->assertSee('Gaurishankar Lake Walks');

        // Clicking Explore All Icons opens /bhavnagar/icons with category sections & top category tabs
        $cityIcons = $this->get('/bhavnagar/icons')->assertStatus(200);
        $cityIcons->assertSee('rm-filter-pill', false);
        $cityIcons->assertSee('Raghav Mehta');
        $cityIcons->assertSee('Kavita Shah');
    }

    public function test_admin_rbac_guards_category_menu_scoping_and_editor_workflows(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);
        $surat = City::create(['name' => 'Surat', 'slug' => 'surat', 'state' => 'Gujarat', 'is_active' => true]);

        // 1. Admin shell has single CITY Icons logo (no duplicate CITYICONS Super Control text)
        $dash = $this->actingAs($superAdmin)->get('/admin')->assertStatus(200);
        $dash->assertSee('admin-brand__img', false);
        $dash->assertDontSee('Super Control');
        $dash->assertDontSee('Add Clean City');

        // 2. Category toggle-menu blocked on city-scoped categories, allowed on Global
        $cityCat = Category::create(['name' => 'Mumbai Film', 'slug' => 'mumbai-film', 'type' => 'article', 'city_id' => $mumbai->id, 'is_active' => true]);
        $this->actingAs($superAdmin)->post("/admin/categories/{$cityCat->id}/toggle-menu")->assertRedirect();
        $this->assertFalse($cityCat->fresh()->show_in_menu);

        // 3. City-locked custom role has National permissions stripped & cannot access National admin routes
        $this->actingAs($superAdmin)->post('/admin/roles', [
            'name' => 'Mumbai Desk Reviewer',
            'all_cities' => '0',
            'city_ids' => [$mumbai->id],
            'permissions' => ['dashboard.view', 'articles.view', 'articles.create', 'articles.edit', 'cities.manage', 'roles.manage', 'users.manage'],
        ])->assertRedirect();

        $cityRole = \App\Models\Role::where('name', 'Mumbai Desk Reviewer')->firstOrFail();
        $this->assertNotContains('cities.manage', $cityRole->permissions);
        $this->assertNotContains('roles.manage', $cityRole->permissions);
        $this->assertNotContains('users.manage', $cityRole->permissions);

        $mumbaiWriter = User::factory()->create([
            'role' => $cityRole->slug,
            'role_id' => $cityRole->id,
            'city_scope' => 'inherit',
        ]);

        // Restricted user blocked from /admin/cities, /admin/roles, /admin/users
        $this->actingAs($mumbaiWriter)->get('/admin/cities')->assertStatus(403);
        $this->actingAs($mumbaiWriter)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($mumbaiWriter)->get('/admin/users')->assertStatus(403);

        // Contributor without articles.publish sees Draft-only UI and cannot unpublish a live story
        $createRes = $this->actingAs($mumbaiWriter)->get('/admin/articles/create')->assertStatus(200);
        $createRes->assertDontSee('Notify Subscribers on Publish');
        $createRes->assertSee('Save Draft');

        $liveArticle = Article::create([
            'title' => 'Mumbai Heritage Walk',
            'slug' => 'mumbai-heritage-walk',
            'city_id' => $mumbai->id,
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->actingAs($mumbaiWriter)->put("/admin/articles/{$liveArticle->id}", [
            'title' => 'Mumbai Heritage Walk Revised',
            'city_id' => $mumbai->id,
            'type' => 'article',
            'section' => 'general',
            'status' => 'draft',
        ])->assertRedirect();

        $this->assertSame('published', $liveArticle->fresh()->status);

        // 4. Tag clearing works via tags_present=1 when all tags are unchecked
        $tagA = \App\Models\Tag::create(['name' => 'Marine Drive', 'slug' => 'marine-drive', 'city_id' => $mumbai->id]);
        $liveArticle->tags()->sync([$tagA->id]);
        $this->assertCount(1, $liveArticle->tags()->get());

        $this->actingAs($superAdmin)->put("/admin/articles/{$liveArticle->id}", [
            'title' => 'Mumbai Heritage Walk Revised',
            'city_id' => $mumbai->id,
            'type' => 'article',
            'section' => 'general',
            'status' => 'published',
            'tags_present' => '1',
        ])->assertRedirect();

        $this->assertCount(0, $liveArticle->fresh()->tags);
    }

    public function test_admin_removes_city_sections_nav_and_city_auto_hides_empty_sections(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $surat = City::create(['name' => 'Surat', 'slug' => 'surat', 'state' => 'Gujarat', 'is_active' => true]);

        // Admin sidebar & dashboard no longer show City Sections links
        $dash = $this->actingAs($superAdmin)->get('/admin')->assertStatus(200);
        $dash->assertDontSee('City Sections &amp; Nav', false);
        $dash->assertDontSee(route('admin.city-sections.index'), false);

        // City with only 1 published Rising profile shows Rising & The List, while hiding empty Featured Icons, Stories, Magazine, In City
        Person::create([
            'name' => 'Aarav Patel',
            'slug' => 'aarav-patel',
            'city_id' => $surat->id,
            'type' => 'rising',
            'status' => 'published',
        ]);

        $cityPage = $this->get('/surat')->assertStatus(200);
        $cityPage->assertSee('id="sec-rising"', false);
        $cityPage->assertSee('id="sec-the-list"', false);
        $cityPage->assertSee('Aarav Patel');
        $cityPage->assertDontSee('id="sec-featured-icons"', false);
        $cityPage->assertDontSee('id="sec-stories"', false);
        $cityPage->assertDontSee('id="sec-magazine"', false);
        $cityPage->assertDontSee('id="sec-in-city"', false);
        $cityPage->assertDontSee('ci-city-empty-card', false);
    }

    public function test_dynamic_editable_nomination_form_fields_and_custom_response_storage(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        \App\Models\NominationFormField::ensureDefaults();

        // Add custom dropdown field via Admin Field Builder
        $this->actingAs($superAdmin)->post('/admin/nomination-fields', [
            'label' => 'Recognition Tier',
            'type' => 'select',
            'section_title' => '1. Nominee Information',
            'options_text' => 'National Honour, Civic Award',
            'width' => 'half',
            'is_required' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.nomination-fields.index'));

        $customField = \App\Models\NominationFormField::where('field_key', 'recognition_tier')->firstOrFail();

        // Public /nominate page displays dynamic field
        $this->get('/nominate')
            ->assertStatus(200)
            ->assertSee('Recognition Tier')
            ->assertSee('National Honour');

        // Submit nomination including the newly added dynamic field
        $this->post('/nominate', [
            'nominee_name' => 'Meera Desai',
            'profession' => 'Textile Historian',
            'city_connection' => 'Ahmedabad',
            'category' => 'Heritage',
            'about_nominee' => 'Documented 400 weaving ateliers.',
            'achievements' => 'National Design Fellowship.',
            'why_documented' => 'Pioneering craft preservation.',
            'recognition_tier' => 'National Honour',
            'nominator_name' => 'Karan Shah',
            'email' => 'karan@example.com',
            'phone' => '+919999999999',
            'confirm_accurate' => '1',
            'confirm_permission' => '1',
            'confirm_editorial' => '1',
            'confirm_privacy' => '1',
        ])->assertRedirect();

        $nomination = \App\Models\Nomination::where('nominee_name', 'Meera Desai')->firstOrFail();
        $this->assertNotEmpty($nomination->custom_answers);
        $this->assertSame('National Honour', $nomination->custom_answers[0]['value'] ?? null);

        // Admin nomination review page renders custom answer
        $this->actingAs($superAdmin)->get("/admin/nominations/{$nomination->id}")
            ->assertStatus(200)
            ->assertSee('Recognition Tier')
            ->assertSee('National Honour');

        // Admin hides optional achievements field and confirms /nominate hides it
        $achField = \App\Models\NominationFormField::where('field_key', 'achievements')->firstOrFail();
        $this->actingAs($superAdmin)->post("/admin/nomination-fields/{$achField->id}/toggle")->assertRedirect();
        $this->get('/nominate')->assertDontSee('name="achievements"', false);
        $this->assertFalse($achField->fresh()->is_active);
        $this->assertSame('select', $customField->type);
    }

    public function test_advertise_with_us_without_reach_and_editable_about_contact_pages(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);

        // 1. Advertise page renders Forbes-style fields without any Audience Reach / stats section
        $adv = $this->get('/advertise')->assertStatus(200);
        $adv->assertSee('Partner With CityIcons India');
        $adv->assertSee('name="first_name"', false);
        $adv->assertSee('name="company"', false);
        $adv->assertSee('name="job_title"', false);
        $adv->assertSee('name="topic"', false);
        $adv->assertDontSee('Global Reach');
        $adv->assertDontSee('Monthly Visits');

        // National homepage & city edition show Nominate & Advertise With Us links in Drawer and Footer (including Nominate with Us button)
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Nominate with Us')
            ->assertSee(url('/nominate'), false)
            ->assertSee(url('/advertise'), false);

        $this->get('/mumbai')
            ->assertStatus(200)
            ->assertSee('Nominate with Us')
            ->assertSee(url('/mumbai/nominate'), false)
            ->assertSee(url('/mumbai/advertise'), false);

        // Submit Advertising inquiry (including newsletter opt-in)
        $this->post('/advertise', [
            'first_name' => 'Rohan',
            'last_name' => 'Kapoor',
            'email' => 'rohan@brandstudio.in',
            'company' => 'Kapoor Heritage',
            'job_title' => 'Brand Director',
            'country_or_city' => 'Mumbai, India',
            'topic' => 'Brand Storytelling & Studio',
            'message' => 'Interested in Mumbai Edition magazine placement.',
            'privacy_consent' => '1',
            'opt_in_updates' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('subscribers', ['email' => 'rohan@brandstudio.in', 'source' => 'advertise']);

        // 2. Admin edits About, Contact & Advertise copy via Settings
        $this->actingAs($superAdmin)->post('/admin/settings', [
            'site_name' => 'CITYICONS',
            'header_subscribe_label' => 'Subscribe',
            'nav_theme_tone' => 'black',
            'nav_accent_color' => '#B51622',
            'footer_subscribe_label' => 'Subscribe',
            'footer_advertise_label' => 'Advertise with Us',
            'about_page_title' => 'About CityIcons Editorial',
            'about_page_dek' => 'Verified civic journalism across India.',
            'about_mission_body' => 'Custom editorial manifesto line one.',
            'contact_page_title' => 'Reach the CityIcons Desk',
            'contact_response_notice' => 'Editors review notes Monday to Friday.',
            'advertise_hero_title' => 'Partner With India Editions',
        ])->assertRedirect();

        Cache::flush();

        $this->get('/about')
            ->assertStatus(200)
            ->assertSee('About CityIcons Editorial')
            ->assertSee('Custom editorial manifesto line one.')
            ->assertSee('Plus+Jakarta+Sans', false)
            ->assertSee('family=Lora', false)
            ->assertDontSee('Bodoni+Moda', false)
            ->assertDontSee('Cormorant+Garamond', false)
            ->assertDontSee('Caveat', false)
            ->assertSee('var(--font-main)', false)
            ->assertSee('var(--font-quote)', false);

        $this->get('/contact')
            ->assertStatus(200)
            ->assertSee('Reach the CityIcons Desk')
            ->assertSee('Editors review notes Monday to Friday.')
            ->assertSee('name="message"', false)
            ->assertSee('var(--font-main)', false);

        $this->get('/advertise')
            ->assertStatus(200)
            ->assertSee('Partner With India Editions')
            ->assertSee('var(--font-main)', false)
            ->assertSee('var(--font-quote)', false);

        // 3. Submit Contact inquiry & verify both inquiries in Admin Inbox
        $this->post('/contact', [
            'first_name' => 'Ananya',
            'last_name' => 'Sen',
            'email' => 'ananya@example.com',
            'topic' => 'Editorial Pitch & Story Submission',
            'message' => 'Architectural conservation feature pitch.',
            'privacy_consent' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', ['type' => 'advertise', 'email' => 'rohan@brandstudio.in']);
        $this->assertDatabaseHas('inquiries', ['type' => 'contact', 'email' => 'ananya@example.com']);

        $this->actingAs($superAdmin)->get('/admin/inquiries')
            ->assertStatus(200)
            ->assertSee('Kapoor Heritage')
            ->assertSee('Ananya Sen');
    }

    public function test_admin_can_customize_wikipedia_style_profile_factsheet_per_person_and_rich_about_contact(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);

        // 1. Admin creates Person A with Architecture-specific custom factsheet rows
        $this->actingAs($superAdmin)->post('/admin/people', [
            'name' => 'Vikramaditya Rao',
            'type' => 'icon',
            'profession' => 'Principal Architect',
            'city_id' => $mumbai->id,
            'status' => 'published',
            'factsheet_submitted' => '1',
            'factsheet_labels' => ['Born', 'Alma Mater', 'Notable Works'],
            'factsheet_values' => ['1968, Pune', 'Sir J.J. College of Architecture', 'Marine Drive Civic Pavilion'],
        ])->assertRedirect(route('admin.people.index'));

        $architect = Person::where('name', 'Vikramaditya Rao')->firstOrFail();
        $this->assertCount(3, $architect->factsheet);

        // Public profile renders custom Wikipedia infobox rows instead of hardcoded defaults
        $this->get('/person/' . $architect->slug)
            ->assertStatus(200)
            ->assertSee('Profile Factsheet')
            ->assertSee('Alma Mater')
            ->assertSee('Sir J.J. College of Architecture')
            ->assertSee('Marine Drive Civic Pavilion')
            ->assertDontSee('photo-1534528741775', false);

        // Admin updates factsheet rows with custom Craft fields
        $this->actingAs($superAdmin)->put('/admin/people/' . $architect->id, [
            'name' => 'Vikramaditya Rao',
            'type' => 'icon',
            'profession' => 'Principal Architect',
            'city_id' => $mumbai->id,
            'status' => 'published',
            'factsheet_submitted' => '1',
            'factsheet_labels' => ['Practice', 'Official Portfolio'],
            'factsheet_values' => ['Rao & Associates', 'https://raostudio.example.com'],
        ])->assertRedirect(route('admin.people.index'));

        $this->get('/person/' . $architect->slug)
            ->assertStatus(200)
            ->assertSee('Practice')
            ->assertSee('Rao &amp; Associates', false)
            ->assertSee('https://raostudio.example.com', false)
            ->assertDontSee('Alma Mater');

        // 2. Enriched /about renders Pillars, Process & Active Cities while /contact renders cohesive unboxed form
        $this->actingAs($superAdmin)->post('/admin/settings', [
            'site_name' => 'CITYICONS',
            'header_subscribe_label' => 'Subscribe',
            'nav_theme_tone' => 'black',
            'nav_accent_color' => '#B51622',
            'footer_subscribe_label' => 'Subscribe',
            'footer_advertise_label' => 'Advertise with Us',
            'about_pillars_heading' => 'Editorial Pillars Overview',
            'about_pillar_1_title' => 'Primary Verification',
            'about_process_heading' => 'Editorial Workflow',
        ])->assertRedirect();

        Cache::flush();

        $this->get('/about')
            ->assertStatus(200)
            ->assertSee('Editorial Pillars Overview')
            ->assertSee('Primary Verification')
            ->assertSee('Editorial Workflow')
            ->assertSee('Active City Editions')
            ->assertSee('Mumbai');

        $this->get('/contact')
            ->assertStatus(200)
            ->assertSee('Direct Correspondence')
            ->assertDontSee('editorial-light-card', false);
    }

    public function test_vogue_style_ad_banners_rotate_in_multiple_landing_slots_and_redirect_to_advertise(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true, 'show_on_home' => true]);
        $cat = Category::create(['name' => 'Culture', 'slug' => 'culture', 'type' => 'article', 'is_active' => true]);

        foreach (['Story One', 'Story Two', 'Story Three', 'Story Four'] as $idx => $title) {
            Article::create([
                'title' => $title,
                'slug' => 'story-' . ($idx + 1),
                'city_id' => $mumbai->id,
                'category_id' => $cat->id,
                'status' => 'published',
                'published_at' => now()->subMinutes($idx + 1),
            ]);
        }

        // Admin creates 2 active Advertisement Banners via /admin/ad-banners
        $this->actingAs($superAdmin)->post('/admin/ad-banners', [
            'brand_name' => 'ATELIER PATOLA',
            'caption' => 'Heritage Weaves Showcase',
            'cta_label' => 'Explore Campaign',
            'target_url' => '/advertise',
            'placement' => 'all',
            'is_active' => '1',
        ])->assertRedirect(route('admin.ad-banners.index'));

        $this->actingAs($superAdmin)->post('/admin/ad-banners', [
            'brand_name' => 'BOMBAY HOUSE',
            'caption' => 'Architectural Design Studio',
            'cta_label' => 'Partner With Us',
            'target_url' => '/advertise',
            'placement' => 'home',
            'is_active' => '1',
        ])->assertRedirect(route('admin.ad-banners.index'));

        $banners = \App\Models\AdBanner::all();
        $this->assertCount(2, $banners);

        // Landing page renders the delayed top ad above Hero + additional rotated ad bands below
        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('ci-ad-band', false);
        $home->assertSee('ci-ad-band--delayed', false);
        $home->assertSee('data-ad-delay="1500"', false);
        $home->assertSee('Advertisement');
        $home->assertSee('ATELIER PATOLA');
        $home->assertSee('BOMBAY HOUSE');

        $html = $home->getContent();
        $this->assertLessThan(strpos($html, 'hero-section-wrap'), strpos($html, 'ci-ad-band--delayed'));

        // Clicking an ad increments clicks_count and redirects to /advertise
        $firstAd = $banners->first();
        $this->get('/ad/' . $firstAd->id)->assertRedirect(url('/advertise'));
        $this->assertSame(1, $firstAd->fresh()->clicks_count);

        // Pausing an ad stops it from displaying
        $this->actingAs($superAdmin)->post("/admin/ad-banners/{$firstAd->id}/toggle")->assertRedirect();
        $this->get('/')->assertDontSee('ATELIER PATOLA');
    }

    public function test_admin_can_upload_media_kit_pdf_and_cover_image_and_advertise_renders_forbes_rows(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $pdf = UploadedFile::fake()->create('cityicons-2026-kit.pdf', 250, 'application/pdf');
        $cover = UploadedFile::fake()->image('kit-cover.jpg', 1040, 620);

        $this->actingAs($superAdmin)->post('/admin/media-kits', [
            'title' => '2026 Flagship Media Kit',
            'description' => 'Explore flagship city portfolios, high-impact franchises, and sponsorships.',
            'button_label' => 'Download Now',
            'sort_order' => 1,
            'is_active' => '1',
            'pdf_file' => $pdf,
            'cover_image_file' => $cover,
        ])->assertRedirect(route('admin.media-kits.index'));

        $kit = \App\Models\MediaKit::firstOrFail();
        $this->assertNotNull($kit->pdf_path);
        $this->assertNotNull($kit->cover_image);

        // Public /advertise displays Forbes-style row with Download Now -> /media-kit/{id}/download
        $page = $this->get('/advertise')->assertStatus(200);
        $page->assertSee('ci-media-kit-row', false);
        $page->assertSee('2026 Flagship Media Kit');
        $page->assertSee('Download Now');
        $page->assertSee('/media-kit/' . $kit->id . '/download', false);
        $page->assertSee($kit->cover_image, false);

        // Clicking Download increments downloads_count and redirects to uploaded PDF URL
        $this->get('/media-kit/' . $kit->id . '/download')
            ->assertRedirect($kit->resolvedDownloadUrl());
        $this->assertSame(1, $kit->fresh()->downloads_count);

        // Admin upload form & index enforce local device uploads (no URL file fields)
        $this->actingAs($superAdmin)->get('/admin/media-kits/create')
            ->assertStatus(200)
            ->assertSee('Choose PDF File from Device')
            ->assertSee('Choose Image File from Device')
            ->assertDontSee('name="pdf_url"', false);

        $this->actingAs($superAdmin)->get('/admin/settings')
            ->assertStatus(200)
            ->assertDontSee('advertise_media_kit_url', false);

        // Admin index renders uploaded Media Kit cleanly and toggle pauses it
        $this->actingAs($superAdmin)->get('/admin/media-kits')
            ->assertStatus(200)
            ->assertSee('2026 Flagship Media Kit')
            ->assertSee('PDF Ready');

        $this->actingAs($superAdmin)->post("/admin/media-kits/{$kit->id}/toggle")->assertRedirect();
        $this->get('/advertise')->assertDontSee('2026 Flagship Media Kit');
    }

    public function test_simplified_admin_menu_categories_multi_category_magazines_and_two_ad_types(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true, 'is_flagship' => true]);

        // 1. Create two Categories with just a Name (no type required) + toggle via Navigation checkmarks
        $this->actingAs($superAdmin)->post('/admin/categories', ['name' => 'Architecture'])->assertRedirect();
        $this->actingAs($superAdmin)->post('/admin/categories', ['name' => 'Craft & Design'])->assertRedirect();
        $arch = Category::where('slug', 'architecture')->firstOrFail();
        $craft = Category::where('slug', 'craft-design')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/navigation/menu-categories', [
            'menu_category_ids' => [$arch->id],
        ])->assertRedirect();
        Cache::flush();

        $homeHtml = $this->get('/')->assertStatus(200);
        $homeHtml->assertSee('/category/architecture', false);
        $homeHtml->assertDontSee('/category/craft-design', false);

        // 2. Article created with multiple categories appears on BOTH Category hubs
        $this->actingAs($superAdmin)->post('/admin/articles', [
            'title' => 'Restoring Stone Pavilions',
            'excerpt' => 'How studios preserve carved facades.',
            'body' => '<p>Detailed feature story.</p>',
            'city_id' => $mumbai->id,
            'category_ids' => [$arch->id, $craft->id],
            'status' => 'published',
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('title', 'Restoring Stone Pavilions')->firstOrFail();
        $this->assertCount(2, $article->categories);
        $this->get('/category/architecture')->assertStatus(200)->assertSee('Restoring Stone Pavilions');
        $this->get('/category/craft-design')->assertStatus(200)->assertSee('Restoring Stone Pavilions');

        // 3. Icon created with Key-Value Factsheet details + multiple categories
        $this->actingAs($superAdmin)->post('/admin/people', [
            'name' => 'Kavita Deshmukh',
            'profession' => 'Conservation Architect',
            'city_id' => $mumbai->id,
            'category_ids' => [$arch->id, $craft->id],
            'status' => 'published',
            'factsheet_submitted' => '1',
            'factsheet_labels' => ['Practice', 'Focus'],
            'factsheet_values' => ['Bombay Studio', 'Heritage'],
        ])->assertRedirect(route('admin.people.index'));

        $this->get('/category/craft-design')->assertStatus(200)->assertSee('Kavita Deshmukh');

        // 4. Magazine created with ONLY Cover Page + PDF (no title/issue/city inputs)
        $coverImg = UploadedFile::fake()->image('issue-cover.jpg', 800, 1100);
        $magPdf = UploadedFile::fake()->create('winter-issue.pdf', 300, 'application/pdf');
        $this->actingAs($superAdmin)->post('/admin/magazine-editions', [
            'cover_image_file' => $coverImg,
            'pdf_file' => $magPdf,
        ])->assertRedirect(route('admin.magazine-editions.index'));

        $edition = \App\Models\MagazineEdition::latest('id')->firstOrFail();
        $this->assertNotNull($edition->cover_image);
        $this->assertNotNull($edition->pdf_path);

        // 5. Ad Banner Type 1: Paid Article -> redirects to /article/{id}; Type 2: Advertise With Us -> redirects to /advertise
        $this->actingAs($superAdmin)->post('/admin/ad-banners', [
            'ad_type' => 'article',
            'article_id' => $article->id,
            'is_active' => '1',
        ])->assertRedirect(route('admin.ad-banners.index'));

        $paidAd = \App\Models\AdBanner::where('ad_type', 'article')->firstOrFail();
        $this->assertSame('Restoring Stone Pavilions', $paidAd->brand_name);
        $this->get('/ad/' . $paidAd->id)->assertRedirect(url('/article/' . $article->id));

        // 6. Tags nav is removed from Admin sidebar
        $this->actingAs($superAdmin)->get('/admin')->assertStatus(200)->assertDontSee(route('admin.tags.index'), false);
    }

    public function test_custom_alert_and_confirm_dialogs_replace_native_popups(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $category = Category::create(['name' => 'Heritage Craft', 'slug' => 'heritage-craft']);

        // Public portal includes custom editorial modal, toast stack, and flash bridge
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('id="ci-public-alert-modal"', false)
            ->assertSee('id="ci-public-toast-stack"', false)
            ->assertSee('id="ci-flash-bridge"', false);

        // Admin views render custom modal + toast stack and use data-confirm instead of native confirm()
        $adminCategoriesHtml = $this->actingAs($superAdmin)->get('/admin/categories')
            ->assertStatus(200)
            ->assertSee('id="ci-alert-modal"', false)
            ->assertSee('id="ci-toast-stack"', false)
            ->assertSee('data-confirm="Delete category ' . $category->name . '?"', false);
        $adminCategoriesHtml->assertDontSee('return confirm(', false);

        foreach (['/admin/articles', '/admin/people', '/admin/magazine-editions', '/admin/ad-banners'] as $adminUrl) {
            $res = $this->actingAs($superAdmin)->get($adminUrl)->assertStatus(200);
            $res->assertSee('id="ci-alert-modal"', false);
            $res->assertDontSee('return confirm(', false);
        }
    }

    public function test_admin_separates_main_site_controls_from_city_edition_workspace(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);

        // 1. Default Login (Main Site Mode): shows Main Site controls, hides City-only modules (Articles, Icons, Magazines)
        $mainDash = $this->actingAs($superAdmin)->get('/admin')->assertStatus(200);
        $mainDash->assertSee('Main Site Administration');
        $mainDash->assertSee('Landing Main Menu');
        $mainDash->assertSee('Categories');
        $mainDash->assertSee('Advertisements');
        $mainDash->assertSee('Contact &amp; Inquiries', false);
        $mainDash->assertSee('Nominations');
        $mainDash->assertSee('About &amp; Site Settings', false);
        $mainDash->assertSee('Open Bhavnagar');
        $mainDash->assertDontSee('Articles &amp; Stories', false);
        $mainDash->assertDontSee('Icons &amp; People', false);
        $mainDash->assertDontSee('Magazine Editions');
        $mainDash->assertDontSee('New Article');

        // 2. Switching to a City shows City-scoped Content & Desk and hides National-only modules
        $this->actingAs($superAdmin)->get('/admin/switch-city/' . $bhavnagar->id)->assertRedirect();

        $cityDash = $this->actingAs($superAdmin)->get('/admin')->assertStatus(200);
        $cityDash->assertSee('Bhavnagar Workspace');
        $cityDash->assertSee('Articles &amp; Stories', false);
        $cityDash->assertSee('Icons &amp; People', false);
        $cityDash->assertSee('Magazine Editions');
        $cityDash->assertSee('New Article');
        $cityDash->assertSee('Back to Main Site');
        $cityDash->assertDontSee('Landing Main Menu');
        $cityDash->assertDontSee('Homepage Builder');
        $cityDash->assertDontSee('Roles &amp; Permissions', false);
        $cityDash->assertDontSee('Team &amp; Users', false);
    }

    public function test_magazine_reader_includes_sound_toggle_and_flipbook_script(): void
    {
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        \App\Models\MagazineEdition::create([
            'city_id' => $bhavnagar->id,
            'issue_number' => 1,
            'title' => 'Bhavnagar Collectors Issue 01',
            'is_active' => true,
        ]);

        $res = $this->get('/bhavnagar')->assertStatus(200);
        $res->assertSee('data-modal-sound', false);
        $res->assertSee('page-flip.mp3', false);
        $res->assertSee('magazine-flipbook.js?v=20261208b', false);
    }
}
