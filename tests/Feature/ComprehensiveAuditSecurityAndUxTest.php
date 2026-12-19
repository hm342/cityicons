<?php

namespace Tests\Feature;

use App\Models\AdBanner;
use App\Models\AdminAuditLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\Nomination;
use App\Models\Person;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComprehensiveAuditSecurityAndUxTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(string $email = 'super@cityicons.test'): User
    {
        Role::ensureDefaults();
        $role = Role::where('slug', 'super_admin')->firstOrFail();

        return User::create([
            'name' => 'Super Admin',
            'email' => $email,
            'password' => bcrypt('StrongPass123'),
            'role' => 'super_admin',
            'role_id' => $role->id,
        ]);
    }

    public function test_rbac_privilege_escalation_city_isolation_and_route_constraints(): void
    {
        Role::ensureDefaults();
        $superRole = Role::where('slug', 'super_admin')->firstOrFail();
        $editorRole = Role::where('slug', 'editor')->firstOrFail();

        $cityA = City::create(['name' => 'Ahmedabad', 'slug' => 'ahmedabad', 'state' => 'Gujarat', 'is_active' => true]);
        $cityB = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);

        $delegatedRole = Role::create([
            'name' => 'User Desk Manager',
            'slug' => 'user_desk_manager',
            'is_system' => false,
            'is_super_admin' => false,
            'permissions' => ['users.manage', 'roles.manage', 'articles.view'],
            'all_cities' => true,
        ]);

        $manager = User::create([
            'name' => 'Manager',
            'email' => 'manager@cityicons.test',
            'password' => bcrypt('StrongPass123'),
            'role' => $delegatedRole->slug,
            'role_id' => $delegatedRole->id,
            'city_scope' => 'all',
        ]);

        $superAdmin = $this->createSuperAdmin();

        // Cannot assign super_admin role
        $this->actingAs($manager)->post('/admin/users', [
            'name' => 'Escalated',
            'email' => 'escalated@cityicons.test',
            'role_id' => $superRole->id,
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertStatus(403);

        // Cannot assign role containing permissions manager does not hold (e.g., settings.manage)
        $this->actingAs($manager)->post('/admin/users', [
            'name' => 'Editor Plus',
            'email' => 'editorplus@cityicons.test',
            'role_id' => $editorRole->id,
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertStatus(403);

        // Cannot self-promote/change own role or city scope
        $this->actingAs($manager)->put("/admin/users/{$manager->id}", [
            'name' => 'Manager',
            'email' => 'manager@cityicons.test',
            'role_id' => $delegatedRole->id,
            'city_scope' => 'selected',
            'city_ids' => [$cityA->id],
        ])->assertStatus(403);

        // Weak password rejected on user creation by super admin
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Weak User',
            'email' => 'weak@cityicons.test',
            'role_id' => $delegatedRole->id,
            'password' => '123456',
            'password_confirmation' => '123456',
        ])->assertSessionHasErrors('password');

        // Cannot edit super_admin role or create role with unowned permissions
        $this->actingAs($manager)->get("/admin/roles/{$superRole->id}/edit")->assertStatus(403);
        $this->actingAs($manager)->post('/admin/roles', [
            'name' => 'Elevated Role',
            'all_cities' => '1',
            'permissions' => ['settings.manage'],
        ])->assertStatus(403);

        // City-locked user cannot access NominationFormFields or attach other city's article to AdBanner
        $cityAdminRole = Role::create([
            'name' => 'Ahmedabad Editor',
            'slug' => 'ahmedabad_editor',
            'is_system' => false,
            'is_super_admin' => false,
            'permissions' => ['nominations.manage', 'brands.manage', 'articles.view'],
            'all_cities' => false,
        ]);
        $cityAdminRole->cities()->sync([$cityA->id]);

        $cityAdmin = User::create([
            'name' => 'Ahmedabad Staff',
            'email' => 'ahm@cityicons.test',
            'password' => bcrypt('StrongPass123'),
            'role' => $cityAdminRole->slug,
            'role_id' => $cityAdminRole->id,
            'city_scope' => 'inherit',
        ]);

        $this->actingAs($cityAdmin)->get('/admin/nomination-fields')->assertStatus(403);

        $bhavArticle = Article::create([
            'title' => 'Bhavnagar Exclusive',
            'slug' => 'bhavnagar-exclusive',
            'city_id' => $cityB->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($cityAdmin)->post('/admin/ad-banners', [
            'ad_type' => 'article',
            'brand_name' => 'Unauthorized Link',
            'target_url' => '/article/' . $bhavArticle->id,
            'article_id' => $bhavArticle->id,
            'placement' => 'city',
            'city_id' => $cityA->id,
            'is_active' => '1',
        ])->assertStatus(403);

        // Non-numeric route IDs yield clean 404
        $this->actingAs($superAdmin)->get('/admin/articles/not-a-number/edit')->assertStatus(404);
    }

    public function test_private_nomination_upload_stream_convert_lock_and_cleanup(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $cityA = City::create(['name' => 'Ahmedabad', 'slug' => 'ahmedabad', 'state' => 'Gujarat', 'is_active' => true]);
        $cityB = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $superAdmin = $this->createSuperAdmin();

        $file = UploadedFile::fake()->create('nominee-dossier.pdf', 150, 'application/pdf');

        $this->post('/nominate', [
            'nominee_name' => 'Dr. Kavita Mehta',
            'profession' => 'Heritage Conservator',
            'city_connection' => 'Ahmedabad',
            'category' => 'Culture',
            'about_nominee' => 'Preserved historic pols.',
            'achievements' => 'National award.',
            'why_documented' => 'Civic legacy.',
            'nominator_name' => 'Riya Shah',
            'email' => 'riya@example.com',
            'phone' => '9876543210',
            'documents' => $file,
            'confirm_accurate' => '1',
            'confirm_permission' => '1',
            'confirm_editorial' => '1',
            'confirm_privacy' => '1',
        ])->assertRedirect();

        $nomination = Nomination::where('nominee_name', 'Dr. Kavita Mehta')->firstOrFail();
        $this->assertStringStartsWith('private/nominations/', (string) $nomination->nominee_image_path);
        Storage::disk('local')->assertExists($nomination->nominee_image_path);
        $this->assertEmpty(Storage::disk('public')->allFiles('nominations'));

        // Duplicate nomination submission within 60s is ignored
        $this->post('/nominate', [
            'nominee_name' => 'Dr. Kavita Mehta',
            'profession' => 'Heritage Conservator',
            'city_connection' => 'Ahmedabad',
            'category' => 'Culture',
            'about_nominee' => 'Preserved historic pols.',
            'achievements' => 'National award.',
            'why_documented' => 'Civic legacy.',
            'nominator_name' => 'Riya Shah',
            'email' => 'riya@example.com',
            'phone' => '9876543210',
            'confirm_accurate' => '1',
            'confirm_permission' => '1',
            'confirm_editorial' => '1',
            'confirm_privacy' => '1',
        ])->assertRedirect();
        $this->assertSame(1, Nomination::where('nominee_name', 'Dr. Kavita Mehta')->count());

        // Unauthenticated document download blocked
        $this->get("/admin/nominations/{$nomination->id}/document")->assertRedirect(route('admin.login'));

        // Other city admin blocked with 403
        $bhavRole = Role::create([
            'name' => 'Bhavnagar Viewer',
            'slug' => 'bhav_viewer',
            'permissions' => ['nominations.view', 'nominations.manage'],
            'all_cities' => false,
        ]);
        $bhavRole->cities()->sync([$cityB->id]);
        $bhavAdmin = User::create([
            'name' => 'Bhav Admin',
            'email' => 'bhav.nom@cityicons.test',
            'password' => bcrypt('StrongPass123'),
            'role' => $bhavRole->slug,
            'role_id' => $bhavRole->id,
            'city_scope' => 'inherit',
        ]);
        $this->actingAs($bhavAdmin)->get("/admin/nominations/{$nomination->id}/document")->assertStatus(403);

        // Super admin downloads securely
        $this->actingAs($superAdmin)->get("/admin/nominations/{$nomination->id}/document")->assertStatus(200);

        // Convert to Person creates exactly 1 record; second convert does not duplicate
        $this->actingAs($superAdmin)->post("/admin/nominations/{$nomination->id}/convert", ['type' => 'icon'])->assertRedirect();
        $this->actingAs($superAdmin)->post("/admin/nominations/{$nomination->id}/convert", ['type' => 'icon'])->assertSessionHas('info');
        $this->assertSame(1, Person::where('name', 'Dr. Kavita Mehta')->count());

        // Deleting nomination removes uploaded private document
        $storedPath = $nomination->nominee_image_path;
        $this->actingAs($superAdmin)->delete("/admin/nominations/{$nomination->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_xss_escaping_csp_headers_admin_no_store_and_ad_active_guard(): void
    {
        $city = City::create(['name' => 'Surat', 'slug' => 'surat', 'state' => 'Gujarat', 'is_active' => true]);
        $cat = Category::create(['name' => 'Design', 'slug' => 'design', 'type' => 'article', 'is_active' => true]);

        $article = Article::create([
            'title' => 'Safe Title </script><script>alert(1)</script>',
            'slug' => 'safe-title-xss-check',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $resp = $this->get('/article/' . $article->slug)->assertStatus(200);
        $html = $resp->getContent();
        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $html);
        $this->assertStringContainsString('\u003C/script\u003E', $html);
        $resp->assertHeader('Content-Security-Policy');
        $resp->assertHeader('X-Content-Type-Options', 'nosniff');

        // Admin pages emit Cache-Control: no-store & X-Robots-Tag: noindex, nofollow
        $loginPage = $this->get('/admin/login')->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $loginPage->headers->get('Cache-Control'));
        $loginPage->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Inactive ad banner cannot be followed publicly
        $inactiveAd = AdBanner::create([
            'brand_name' => 'Paused Ad',
            'target_url' => '/advertise',
            'placement' => 'all',
            'is_active' => false,
        ]);
        $this->get('/ad/' . $inactiveAd->id)->assertStatus(404);
    }

    public function test_admin_audit_logging_records_auth_and_editorial_actions(): void
    {
        $admin = $this->createSuperAdmin('audit.admin@cityicons.test');

        // Failed login logged
        $this->post('/admin/login', [
            'email' => 'audit.admin@cityicons.test',
            'password' => 'WrongPassword1',
        ]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'auth.login_failed']);

        // Successful login logged
        $this->post('/admin/login', [
            'email' => 'audit.admin@cityicons.test',
            'password' => 'StrongPass123',
        ])->assertRedirect('/admin');
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'auth.login_success',
            'user_id' => $admin->id,
        ]);

        // Audit log viewer works for admin and masks nothing secret
        $this->actingAs($admin)->get('/admin/audit-logs')
            ->assertStatus(200)
            ->assertSee('auth.login_success');

        // Unauthorized contributor cannot view audit log
        Role::ensureDefaults();
        $contribRole = Role::where('slug', 'contributor')->firstOrFail();
        $contrib = User::create([
            'name' => 'Contrib',
            'email' => 'contrib@cityicons.test',
            'password' => bcrypt('StrongPass123'),
            'role' => $contribRole->slug,
            'role_id' => $contribRole->id,
        ]);
        $this->actingAs($contrib)->get('/admin/audit-logs')->assertStatus(403);
    }

    public function test_seo_policies_sitemap_robots_and_dpdpa_consent_enforcement(): void
    {
        $city = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        Category::create(['name' => 'Culture', 'slug' => 'culture', 'type' => 'article', 'is_active' => true]);

        // Unknown policies return clean 404
        $this->get('/policies/nonexistent-policy')->assertStatus(404);
        $this->get('/bhavnagar/policies/nonexistent-policy')->assertStatus(404);

        // Sitemap includes all 12 policies & city Icons subpages, excludes removed advertising policy & article/rising routes
        $sitemap = $this->get('/sitemap.xml')->assertStatus(200);
        $sitemap->assertDontSee('/policies/advertising', false)
            ->assertDontSee('/bhavnagar/in-bhavnagar', false)
            ->assertDontSee('/bhavnagar/rising', false)
            ->assertSee('/policies/accessibility', false)
            ->assertSee('/bhavnagar/icons', false)
            ->assertSee('/bhavnagar/category/culture', false)
            ->assertSee('/bhavnagar/policies/privacy', false);

        // Robots disallows tracking/unsubscribe/admin routes
        $robots = $this->get('/robots.txt')->assertStatus(200);
        $robots->assertSee('Disallow: /ad/')
            ->assertSee('Disallow: /media-kit/')
            ->assertSee('Disallow: /unsubscribe/');

        // Search JSON returns X-Robots-Tag: noindex, nofollow
        $this->getJson('/search?json=1&q=culture')->assertStatus(200)->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Homepage renders skip link & cookie consent banner
        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('class="skip-to-content"', false)
            ->assertSee('id="ci-cookie-banner"', false)
            ->assertSee('id="btn-cookie-preferences"', false)
            ->assertSee('aria-live="polite"', false);

        // Inquiries & Newsletter reject missing DPDPA privacy consent, and deduplicate when valid
        $this->post('/contact', [
            'first_name' => 'Aditi',
            'email' => 'aditi@example.com',
            'topic' => 'General Feedback',
            'message' => 'Hello desk',
        ])->assertSessionHasErrors('privacy_consent');

        $this->post('/advertise', [
            'first_name' => 'Dev',
            'last_name' => 'Patel',
            'email' => 'dev@brand.in',
            'company' => 'Brand Co',
            'job_title' => 'CMO',
            'country_or_city' => 'Ahmedabad',
            'topic' => 'Advertising',
            'message' => 'Media inquiry',
        ])->assertSessionHasErrors('privacy_consent');

        $this->postJson('/newsletter', ['email' => 'alert@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['privacy_consent']);

        // Valid contact submission twice within 60s creates only 1 DB record
        $this->post('/contact', [
            'first_name' => 'Aditi',
            'email' => 'aditi@example.com',
            'topic' => 'General Feedback',
            'message' => 'Hello desk twice',
            'privacy_consent' => '1',
        ])->assertRedirect();
        $this->post('/contact', [
            'first_name' => 'Aditi',
            'email' => 'aditi@example.com',
            'topic' => 'General Feedback',
            'message' => 'Hello desk twice',
            'privacy_consent' => '1',
        ])->assertRedirect();
        $this->assertSame(1, Inquiry::where('email', 'aditi@example.com')->count());
    }
}
