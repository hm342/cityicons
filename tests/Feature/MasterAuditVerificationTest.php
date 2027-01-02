<?php

namespace Tests\Feature;

use App\Models\AdBanner;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\MagazineEdition;
use App\Models\Nomination;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use App\Services\StoryNotificationService;
use App\Support\UploadedFileCleaner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterAuditVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::ensureDefaults();
        $role = Role::where('is_super_admin', true)->firstOrFail();

        return User::create([
            'name' => 'Audit Super Admin',
            'email' => 'audit.super@cityicons.test',
            'password' => bcrypt('StrongPass123!'),
            'role' => 'super_admin',
            'role_id' => $role->id,
            'city_scope' => 'all',
        ]);
    }

    public function test_article_notification_respects_explicit_notify_subscribers_flag(): void
    {
        Mail::fake();
        $admin = $this->createSuperAdmin();
        Setting::set('notify_subscribers_on_publish', '1', 'general');

        $city = City::create(['name' => 'Surat', 'slug' => 'surat', 'state' => 'Gujarat', 'is_active' => true]);
        $cat = Category::create(['name' => 'Heritage', 'slug' => 'heritage', 'type' => 'article', 'is_active' => true]);
        Subscriber::create([
            'email' => 'reader@example.com',
            'city_id' => $city->id,
            'source' => 'advertise',
            'is_active' => true,
            'subscribed_at' => now(),
        ]);

        // Publishing WITHOUT notify_subscribers checked must NOT notify subscribers
        $this->actingAs($admin)->post('/admin/articles', [
            'title' => 'Quiet Release Story',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'status' => 'published',
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('title', 'Quiet Release Story')->firstOrFail();
        $this->assertNull($article->notified_at);
        Mail::assertNothingQueued();
        Mail::assertNothingSent();

        // Explicit opt-in triggers notification once
        $service = app(StoryNotificationService::class);
        $this->assertSame(0, $service->notifyForArticle($article, true, false));
        $this->assertNull($article->fresh()->notified_at);

        $sent = $service->notifyForArticle($article->fresh(), true, true);
        $this->assertSame(1, $sent);
        $this->assertNotNull($article->fresh()->notified_at);
    }

    public function test_uploaded_file_cleaner_containment_and_soft_deletes_preserve_files_and_pivots(): void
    {
        Storage::fake('public');
        $admin = $this->createSuperAdmin();
        $city = City::create(['name' => 'Vadodara', 'slug' => 'vadodara', 'state' => 'Gujarat', 'is_active' => true]);
        $cat = Category::create(['name' => 'Art', 'slug' => 'art', 'type' => 'article', 'city_id' => $city->id, 'is_active' => true]);

        // Path traversal / null-byte paths are rejected cleanly
        UploadedFileCleaner::deleteStoredPath('../.env', '/storage/..\\artisan', "private/test\0.pdf");
        $this->assertFileExists(base_path('artisan'));

        $adFile = UploadedFile::fake()->image('ad.jpg', 800, 450);
        $adStored = '/storage/' . $adFile->store('ads', 'public');
        $ad = AdBanner::create([
            'city_id' => $city->id,
            'ad_type' => 'advertise',
            'brand_name' => 'Heritage Sponsor',
            'image_one' => $adStored,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->delete("/admin/ad-banners/{$ad->id}")->assertRedirect();
        $this->assertSoftDeleted('ad_banners', ['id' => $ad->id]);
        Storage::disk('public')->assertExists(ltrim(substr($adStored, 8), '/'));

        $brandStored = '/storage/' . UploadedFile::fake()->image('brand.png', 400, 200)->store('brands', 'public');
        $brand = Brand::create([
            'city_id' => $city->id,
            'name' => 'Baroda Studio',
            'slug' => 'baroda-studio',
            'logo_image' => $brandStored,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->delete("/admin/brands/{$brand->id}")->assertRedirect();
        $this->assertSoftDeleted('brands', ['id' => $brand->id]);
        Storage::disk('public')->assertExists(ltrim(substr($brandStored, 8), '/'));

        $magPdf = '/storage/' . UploadedFile::fake()->create('issue.pdf', 120, 'application/pdf')->store('magazine/pdfs', 'public');
        $mag = MagazineEdition::create([
            'city_id' => $city->id,
            'title' => 'Vol 1',
            'issue_number' => 1,
            'pdf_path' => $magPdf,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->delete("/admin/magazine-editions/{$mag->id}")->assertRedirect();
        $this->assertSoftDeleted('magazine_editions', ['id' => $mag->id]);
        Storage::disk('public')->assertExists(ltrim(substr($magPdf, 8), '/'));

        // Updating MagazineEdition to national clears city_id cleanly
        $mag2 = MagazineEdition::create([
            'city_id' => $city->id,
            'title' => 'Vol 2',
            'issue_number' => 2,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->put("/admin/magazine-editions/{$mag2->id}", [
            'city_id' => '',
            'title' => 'Vol 2 National',
            'issue_number' => 2,
            'is_active' => '1',
        ])->assertRedirect(route('admin.magazine-editions.index'));
        $this->assertNull($mag2->fresh()->city_id);

        // Soft-deleting a Tag preserves article/person pivot associations
        $tag = Tag::create(['name' => 'Architecture', 'slug' => 'architecture', 'city_id' => $city->id]);
        $art = Article::create(['title' => 'Stone Vault', 'slug' => 'stone-vault', 'category_id' => $cat->id, 'city_id' => $city->id, 'type' => 'article', 'status' => 'published', 'published_at' => now()]);
        $art->tags()->sync([$tag->id]);

        $this->actingAs($admin)->delete("/admin/tags/{$tag->id}")->assertRedirect();
        $this->assertSoftDeleted('tags', ['id' => $tag->id]);
        $this->assertDatabaseHas('article_tag', ['article_id' => $art->id, 'tag_id' => $tag->id]);
    }

    public function test_user_fail_closed_roles_session_revocation_on_city_change_and_email_normalization(): void
    {
        Role::ensureDefaults();
        $superAdmin = $this->createSuperAdmin();
        $limitedRole = Role::create([
            'name' => 'City Reviewer',
            'slug' => 'city_reviewer',
            'permissions' => ['dashboard.view', 'people.view'],
            'all_cities' => false,
            'is_super_admin' => false,
        ]);
        $city1 = City::create(['name' => 'Rajkot', 'slug' => 'rajkot', 'state' => 'Gujarat', 'is_active' => true]);
        $city2 = City::create(['name' => 'Bhuj', 'slug' => 'bhuj', 'state' => 'Gujarat', 'is_active' => true]);

        // Even if legacy role column says 'super_admin', resolvedRole() must win
        $user = User::create([
            'name' => 'Mixed Case User',
            'email' => 'reviewer@cityicons.test',
            'password' => bcrypt('StrongPass123!'),
            'role' => 'super_admin',
            'role_id' => $limitedRole->id,
            'city_scope' => 'selected',
            'remember_token' => 'initial-token-123',
        ]);
        $user->cities()->sync([$city1->id]);

        $this->assertFalse($user->fresh()->isSuperAdmin());
        $this->assertFalse($user->fresh()->hasAllCitiesAccess());

        // Changing city_ids must rotate remember_token and delete active sessions
        DB::table('sessions')->insert([
            'id' => 'sess-test-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PestTest',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($superAdmin)->put("/admin/users/{$user->id}", [
            'name' => 'Mixed Case User',
            'email' => '  REVIEWER@CityIcons.Test  ',
            'role_id' => $limitedRole->id,
            'city_scope' => 'selected',
            'city_ids' => [$city2->id],
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('reviewer@cityicons.test', $user->fresh()->email);
        $this->assertNotSame('initial-token-123', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-test-123']);

        // Case-insensitive duplicate email fails validation cleanly on create
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Dup User',
            'email' => 'Reviewer@CityIcons.TEST',
            'role_id' => $limitedRole->id,
            'city_scope' => 'selected',
            'city_ids' => [$city2->id],
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertSessionHasErrors('email');

        // Unrecognized role string with null/missing role_id fails closed
        $limitedUser = User::create([
            'name' => 'Unknown Role User',
            'email' => 'unknown.role@cityicons.test',
            'password' => bcrypt('StrongPass123!'),
            'role' => 'city_reviewer',
            'role_id' => null,
            'city_scope' => 'inherit',
        ]);
        $this->assertFalse($limitedUser->hasAllCitiesAccess());
        $this->assertFalse($limitedUser->isSuperAdmin());
    }

    public function test_settings_logo_remove_mismatch_and_nomination_consent_accuracy(): void
    {
        $admin = $this->createSuperAdmin();
        Setting::set('site_logo_light', '/storage/branding/old-light.png', 'general');
        Setting::set('site_logo_dark', '/storage/branding/old-dark.png', 'general');

        $this->actingAs($admin)->post('/admin/settings', [
            'site_name' => 'CITYICONS',
            'header_subscribe_label' => 'Subscribe',
            'nav_theme_tone' => 'black',
            'nav_accent_color' => '#b51622',
            'footer_subscribe_label' => 'Subscribe',
            'footer_advertise_label' => 'Advertise',
            'remove_site_logo_light_file' => '1',
            'remove_site_logo_dark' => '1',
            'active_tab' => 'brand',
        ])->assertRedirect(route('admin.settings.index', ['tab' => 'brand']));

        $this->assertSame('', Setting::get('site_logo_light'));
        $this->assertSame('', Setting::get('site_logo_dark'));

        // Nomination show renders real false consent status instead of fake green checkmarks
        $nom = Nomination::create([
            'nominee_name' => 'Asha Desai',
            'nominee_city' => 'Ahmedabad',
            'nominator_name' => 'Kiran',
            'nominator_email' => 'kiran@example.com',
            'consent_accuracy' => true,
            'consent_sharing' => false,
            'consent_editorial' => true,
            'consent_no_payment' => false,
            'consent_terms' => true,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get("/admin/nominations/{$nom->id}")
            ->assertStatus(200)
            ->assertSee('(Not recorded)');
    }

    public function test_seo_headers_heading_demotion_city_scope_and_search_links(): void
    {
        $city = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $cat = Category::create(['name' => 'Sculpture', 'slug' => 'sculpture', 'type' => 'person', 'city_id' => $city->id, 'is_active' => true]);
        $person = Person::create([
            'name' => 'Devansh Mehta',
            'slug' => 'devansh-mehta',
            'city_id' => $city->id,
            'category_id' => $cat->id,
            'profession' => 'Sculptor',
            'bio' => '<h1>Early Sculptural Studies</h1><p>Extensive terracotta work.</p>',
            'status' => 'published',
        ]);
        $article = Article::create([
            'title' => 'Clay & Form',
            'slug' => 'clay-and-form',
            'city_id' => $city->id,
            'status' => 'published',
            'published_at' => now(),
        ]);
        AdBanner::create([
            'city_id' => $city->id,
            'ad_type' => 'advertise',
            'brand_name' => 'Bhavnagar Craft House',
            'placement' => 'city',
            'is_active' => true,
        ]);

        // File-cache two-request roundtrip (cache miss + cache hit) must never produce __PHP_Incomplete_Class
        config(['cache.default' => 'file']);
        \Illuminate\Support\Facades\Cache::store('file')->flush();
        $this->get('/')->assertStatus(200);
        $this->get('/')->assertStatus(200);
        $this->get('/bhavnagar')->assertStatus(200);
        \Illuminate\Support\Facades\Cache::store('file')->flush();

        // Robots & 404 noindex & filter noindex
        $this->get('/robots.txt')->assertStatus(200);
        $this->get('/nonexistent-audit-path-404')
            ->assertStatus(404)
            ->assertSee('content="noindex, nofollow"', false);
        $this->get('/magazine?category=sculpture')
            ->assertStatus(200)
            ->assertSee('content="noindex, follow"', false);
        $this->get('/the-list?year=2025')
            ->assertStatus(200)
            ->assertSee('content="noindex, follow"', false);

        // Policy copy removes duplicated CityIcons
        $this->get('/policies/terms')
            ->assertStatus(200)
            ->assertDontSee('"CityIcons", "CityIcons"');

        // Profile bio H1 demoted to H2; non-digit ID slug returns 404
        $this->get('/person/devansh-mehta')
            ->assertStatus(200)
            ->assertSee('<h2>Early Sculptural Studies</h2>', false)
            ->assertDontSee('<h1>Early Sculptural Studies</h1>', false);
        $this->get('/person/1e5')->assertStatus(404);
        $this->get('/article/1e5')->assertStatus(404);

        // Article JSON-LD includes publisher logo
        $this->get('/article/clay-and-form')
            ->assertStatus(200)
            ->assertSee('"NewsArticle"', false)
            ->assertSee('"logo"', false);

        // Dark ad banner on city page & city-scoped search category links
        $this->get('/bhavnagar')
            ->assertStatus(200)
            ->assertSee('ci-ad-band--dark', false);
        $this->get('/search?q=Sculpture&city=bhavnagar')
            ->assertStatus(200)
            ->assertSee('/bhavnagar/category/sculpture', false);

        // City filter on /search without published people renders city-prefixed Explore by Category links
        $emptyCity = City::create(['name' => 'Jamnagar', 'slug' => 'jamnagar', 'state' => 'Gujarat', 'is_active' => true]);
        Category::create(['name' => 'Brassware', 'slug' => 'brassware', 'type' => 'person', 'city_id' => $emptyCity->id, 'is_active' => true]);
        $this->get('/search?city=jamnagar')
            ->assertStatus(200)
            ->assertSee('/jamnagar/category/brassware', false);

        // City-scoped CustomPage even without city_id returns 404 on /p/{slug}
        CustomPage::create([
            'title' => 'Orphan City Page',
            'slug' => 'orphan-city-page',
            'scope' => 'city',
            'city_id' => null,
            'content_type' => 'custom_html',
            'is_active' => true,
        ]);
        $this->get('/p/orphan-city-page')->assertStatus(404);

        // SectionQueryResolver respects person_type
        Person::create([
            'name' => 'Rising Talent Name',
            'slug' => 'rising-talent-name',
            'city_id' => $city->id,
            'type' => 'rising',
            'status' => 'published',
        ]);
        $section = new PageSection([
            'section_type' => 'people_directory',
            'person_type' => 'icon',
            'items_limit' => 10,
            'city_id' => $city->id,
        ]);
        $resolved = $section->resolveData(['cities' => collect([$city])]);
        $names = collect($resolved['items'])->pluck('name')->all();
        $this->assertContains('Devansh Mehta', $names);
        $this->assertNotContains('Rising Talent Name', $names);
    }

    public function test_city_manifesto_card_category_footer_actions_and_person_sponsored_toggle(): void
    {
        $admin = $this->createSuperAdmin();
        $city = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $cat = Category::create(['name' => 'Social Impact', 'slug' => 'social-impact', 'type' => 'person', 'city_id' => $city->id, 'is_active' => true]);

        // Create published icon via Admin with is_sponsored = 0 first
        $this->actingAs($admin)->post('/admin/people', [
            'name' => 'Mehul Vadodaria',
            'city_id' => $city->id,
            'category_id' => $cat->id,
            'profession' => 'Actor & Model',
            'status' => 'published',
            'is_sponsored' => '0',
        ])->assertRedirect(route('admin.people.index'));

        $person = Person::where('name', 'Mehul Vadodaria')->firstOrFail();
        $this->assertFalse((bool) $person->is_sponsored);

        // Create a second published icon in the same city so "More Documented Icons" renders
        Person::create([
            'name' => 'Sheldon Jackson',
            'slug' => 'sheldon-jackson',
            'city_id' => $city->id,
            'category_id' => $cat->id,
            'profession' => 'Cricketer',
            'status' => 'published',
        ]);

        // City page must NOT render manifesto section or category inside portrait cards,
        // and footer Contact actions must NOT contain Advertise / Nominate CTA buttons
        $cityRes = $this->get('/bhavnagar')->assertStatus(200);
        $cityRes->assertDontSee('#sec-manifesto', false);
        $cityRes->assertDontSee('A city is shaped by its people.');
        $cityRes->assertDontSee('data-rotator-category', false);
        $cityRes->assertDontSee('ci-footer-btn--outline', false);
        $cityRes->assertSee('data-open-subscribe', false);

        // Person details page omits signature quote blockquote, independence notice, nomination box, Sponsored tag when off,
        // and omits category labels on "More Documented Icons" image cards
        $personRes = $this->get('/person/' . $person->slug)->assertStatus(200);
        $personRes->assertSee('More Documented Icons');
        $personRes->assertSee('Sheldon Jackson');
        $personRes->assertDontSee('<span class="cat-italic">', false);
        $personRes->assertDontSee('<blockquote', false);
        $personRes->assertDontSee('Documented Record ·', false);
        $personRes->assertDontSee('Editorial Independence Notice');
        $personRes->assertDontSee('Know an Icon Worth Documenting?');
        $personRes->assertDontSee('data-sponsored-tag', false);

        // Toggle Sponsored Tag ON via Admin update
        $this->actingAs($admin)->put("/admin/people/{$person->id}", [
            'name' => 'Mehul Vadodaria',
            'city_id' => $city->id,
            'category_id' => $cat->id,
            'profession' => 'Actor & Model',
            'status' => 'published',
            'is_sponsored' => '1',
        ])->assertRedirect(route('admin.people.index'));

        $this->assertTrue((bool) $person->fresh()->is_sponsored);

        $sponsoredRes = $this->get('/person/' . $person->slug)->assertStatus(200);
        $sponsoredRes->assertSee('data-sponsored-tag', false);
        $sponsoredRes->assertSee('Sponsored');
    }

    public function test_admin_policy_control_edit_sanitization_reset_and_rbac(): void
    {
        $admin = $this->createSuperAdmin();

        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        // Unauthenticated requests redirect to admin login
        $this->get('/admin/policies')->assertRedirect('/admin/login');
        $this->put('/admin/policies/editorial', [
            'title' => 'Hijack',
            'content' => '<p>Hack</p>',
        ])->assertRedirect('/admin/login');

        // User without settings.manage receives 403 Forbidden
        $limitedRole = Role::create([
            'name' => 'Limited Reviewer',
            'slug' => 'limited_reviewer',
            'permissions' => ['people.view'],
            'is_super_admin' => false,
        ]);
        $limitedUser = User::create([
            'name' => 'Limited User',
            'email' => 'limited@cityicons.test',
            'password' => bcrypt('StrongPass123!'),
            'role' => 'editor',
            'role_id' => $limitedRole->id,
            'city_scope' => 'all',
        ]);

        $this->actingAs($limitedUser)->get('/admin/policies')->assertStatus(403);
        $this->actingAs($limitedUser)->get('/admin/policies/editorial/edit')->assertStatus(403);
        $this->actingAs($limitedUser)->put('/admin/policies/editorial', [
            'title' => 'Denied',
            'content' => '<p>No access</p>',
        ])->assertStatus(403);
        $this->actingAs($limitedUser)->post('/admin/policies/editorial/reset')->assertStatus(403);

        // City-scoped user WITH settings.manage permission is still blocked from global policy controls
        $cityScopedRole = Role::create([
            'name' => 'City Settings Manager',
            'slug' => 'city_settings_mgr',
            'permissions' => ['settings.manage'],
            'all_cities' => false,
            'is_super_admin' => false,
        ]);
        $cityScopedUser = User::create([
            'name' => 'City Manager',
            'email' => 'citymgr@cityicons.test',
            'password' => bcrypt('StrongPass123!'),
            'role' => 'editor',
            'role_id' => $cityScopedRole->id,
            'city_scope' => 'selected',
        ]);
        $cityScopedUser->cities()->attach($city->id);
        $this->actingAs($cityScopedUser)->get('/admin/policies')->assertStatus(403);

        // Super Admin in Main Site scope sees Policy Control in sidebar and all 12 policies on index + edit
        $this->actingAs($admin)->get('/admin/switch-city/all');
        $indexRes = $this->actingAs($admin)->get('/admin/policies')->assertStatus(200);
        $indexRes->assertSee('Policy Control');
        $indexRes->assertSee('Editorial Policy');
        $indexRes->assertSee('Accessibility Statement');

        $this->actingAs($admin)->get('/admin/policies/editorial/edit')->assertStatus(200)
            ->assertSee('Edit Policy: Editorial Policy');
        $this->actingAs($admin)->get('/admin/policies/non-existent-policy/edit')->assertStatus(404);

        // Empty rich-text HTML is rejected cleanly
        $this->actingAs($admin)->put('/admin/policies/editorial', [
            'title' => 'Empty Body Test',
            'content' => '<p><br></p>',
        ])->assertSessionHasErrors('content');

        // Valid update stores sanitized HTML, demotes h1 -> h2, strips scripts, reflects across National + City URLs
        $this->actingAs($admin)->put('/admin/policies/editorial', [
            'title' => 'Updated Editorial Standards',
            'content' => '<h1>Section Title</h1><p>Independent verification for Bhavnagar Icons.</p><script>alert(1)</script>',
        ])->assertRedirect(route('admin.policies.edit', 'editorial'));

        $this->assertSame('Updated Editorial Standards', Setting::get('policy_title_editorial'));
        $savedBody = (string) Setting::get('policy_content_editorial');
        $this->assertStringNotContainsString('<script>', $savedBody);
        $this->assertStringContainsString('<h2>Section Title</h2>', $savedBody);

        $nationalPolicyRes = $this->get('/policies/editorial')->assertStatus(200);
        $nationalPolicyRes->assertSee('Updated Editorial Standards');
        $nationalPolicyRes->assertSee('Independent verification for CityIcons.');
        $nationalPolicyRes->assertDontSee('<script>alert(1)</script>', false);

        $cityPolicyRes = $this->get('/bhavnagar/policies/editorial')->assertStatus(200);
        $cityPolicyRes->assertSee('Updated Editorial Standards');
        $cityPolicyRes->assertSee('Independent verification for Bhavnagar Icons.');

        // Reset restores default policy copy and deletes Setting overrides
        $this->actingAs($admin)->post('/admin/policies/editorial/reset')
            ->assertRedirect(route('admin.policies.edit', 'editorial'));

        $this->assertNull(Setting::get('policy_title_editorial'));
        $this->assertNull(Setting::get('policy_content_editorial'));

        $restoredRes = $this->get('/policies/editorial')->assertStatus(200);
        $restoredRes->assertSee('Editorial Policy');
        $restoredRes->assertDontSee('Updated Editorial Standards');
    }

    public function test_all_twelve_policies_update_and_reset_work_end_to_end(): void
    {
        $admin = $this->createSuperAdmin();
        City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        $policies = \App\Support\EditorialLinks::policies();
        $this->assertCount(12, $policies);

        foreach ($policies as $slug => $defaultTitle) {
            // Edit form loads cleanly
            $this->actingAs($admin)->get("/admin/policies/{$slug}/edit")
                ->assertStatus(200)
                ->assertSee("Edit Policy: {$defaultTitle}");

            $newTitle = "Custom {$defaultTitle} Verified";
            $newParagraph = "Verified policy paragraph for {$slug} on Bhavnagar Icons.";

            // Update policy via Admin PUT
            $this->actingAs($admin)->put("/admin/policies/{$slug}", [
                'title' => $newTitle,
                'content' => "<p>{$newParagraph}</p>",
            ])->assertRedirect(route('admin.policies.edit', $slug));

            // Index shows "Custom Edited"
            $this->actingAs($admin)->get('/admin/policies')
                ->assertStatus(200)
                ->assertSee($newTitle);

            // Live National + City pages both reflect updated title & body immediately
            $this->get("/policies/{$slug}")
                ->assertStatus(200)
                ->assertSee($newTitle)
                ->assertSee("Verified policy paragraph for {$slug} on CityIcons.");

            $this->get("/bhavnagar/policies/{$slug}")
                ->assertStatus(200)
                ->assertSee($newTitle)
                ->assertSee($newParagraph);

            // Reset restores default copy cleanly
            $this->actingAs($admin)->post("/admin/policies/{$slug}/reset")
                ->assertRedirect(route('admin.policies.edit', $slug));

            $this->get("/policies/{$slug}")
                ->assertStatus(200)
                ->assertSee($defaultTitle)
                ->assertDontSee($newTitle);
        }
    }
}
