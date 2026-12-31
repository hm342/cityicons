<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SubscriberController;
use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\MagazineEdition;
use App\Models\Nomination;
use App\Models\NominationFormField;
use App\Models\Role;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditSecurityAndDynamicTaxonomyTest extends TestCase
{
    use RefreshDatabase;

    private function tinyPngUpload(string $name = 'sample.png'): UploadedFile
    {
        $rawPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($name, $rawPng);
    }

    public function test_city_scoped_admin_cannot_access_global_audit_logs_and_unrestricted_can(): void
    {
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $role = Role::create([
            'name' => 'City Ops',
            'slug' => 'city-ops',
            'permissions' => ['users.manage', 'roles.manage'],
            'city_scope' => 'selected',
        ]);
        $role->cities()->attach($bhavnagar->id);

        $cityAdmin = User::factory()->create([
            'role' => 'custom',
            'role_id' => $role->id,
            'city_scope' => 'selected',
        ]);
        $cityAdmin->cities()->attach($bhavnagar->id);

        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        AdminAuditLog::create([
            'user_id' => $superAdmin->id,
            'city_id' => null,
            'action' => 'settings.updated',
            'resource_type' => 'setting',
            'resource_id' => 'global',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($cityAdmin)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($superAdmin)->get('/admin/audit-logs')->assertStatus(200)->assertSee('settings.updated');
    }

    public function test_storage_route_blocks_svg_html_php_traversal_and_enforces_security_headers(): void
    {
        Storage::fake('public');

        $rawPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
        );
        Storage::disk('public')->put('cities/sample.png', $rawPng);
        Storage::disk('public')->put('magazine/issue.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        Storage::disk('public')->put('ads/xss.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>');
        Storage::disk('public')->put('ads/evil.html', '<script>alert(1)</script>');
        Storage::disk('public')->put('ads/shell.php', '<?php echo 1; ?>');

        $pngRes = $this->get('/storage/cities/sample.png');
        $pngRes->assertStatus(200);
        $pngRes->assertHeader('X-Content-Type-Options', 'nosniff');

        $pdfRes = $this->get('/storage/magazine/issue.pdf');
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $pdfRes->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'");

        $this->get('/storage/ads/xss.svg')->assertStatus(404);
        $this->get('/storage/ads/evil.html')->assertStatus(404);
        $this->get('/storage/ads/shell.php')->assertStatus(404);
        $this->get('/storage/..%2F..%2F.env')->assertStatus(404);
    }

    public function test_malicious_svg_uploads_are_rejected_and_safe_url_blocks_backslash_redirect(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $svgPayload = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>';
        $fakeSvg = UploadedFile::fake()->createWithContent('malicious.svg', $svgPayload);

        $this->actingAs($superAdmin)->post('/admin/cities', [
            'name' => 'Surat',
            'state' => 'Gujarat',
            'accent_color' => '#B51622',
            'is_active' => '1',
            'logo_image_file' => $fakeSvg,
        ])->assertSessionHasErrors('logo_image_file');

        $this->assertNull(City::where('slug', 'surat')->first());

        $this->post('/nominate', [
            'nominee_name' => 'Riya Patel',
            'profession' => 'Architect',
            'city_connection' => 'Ahmedabad',
            'about_nominee' => 'Designed sustainable timber pavilions.',
            'achievements' => 'Winner of national civic design prize.',
            'why_documented' => 'Influenced regional architecture.',
            'nominator_name' => 'Dev Shah',
            'email' => 'dev@example.com',
            'phone' => '+919999999999',
            'documents' => UploadedFile::fake()->createWithContent('payload.svg', $svgPayload),
            'confirm_accurate' => '1',
            'confirm_permission' => '1',
            'confirm_editorial' => '1',
            'confirm_privacy' => '1',
        ])->assertSessionHasErrors('documents');

        $this->assertNull(HtmlSanitizer::safeUrl('/\\evil.com'));
        $this->assertNull(HtmlSanitizer::safeUrl('//evil.com'));
        $this->assertNull(HtmlSanitizer::safeUrl('javascript:alert(1)'));
        $this->assertSame('/icons', HtmlSanitizer::safeUrl('/icons'));
        $this->assertSame('https://cityicons.in', HtmlSanitizer::safeUrl('https://cityicons.in'));
    }

    public function test_subscriber_csv_export_neutralizes_formula_injection(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        Subscriber::create([
            'email' => 'formula@example.com',
            'name' => '=CMD|"/C calc"!A0',
            'source' => 'newsletter',
            'is_active' => true,
            'unsubscribe_token' => str_repeat('a', 48),
            'subscribed_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->get('/admin/subscribers/export');
        $response->assertStatus(200);
        $csvContent = $response->streamedContent();

        $this->assertStringContainsString("'=CMD|\"\"/C calc\"\"!A0", $csvContent);
    }

    public function test_cross_city_category_scoping_and_nomination_word_boundary_authorization(): void
    {
        $mumbai = City::create(['name' => 'Mumbai', 'slug' => 'mumbai', 'state' => 'Maharashtra', 'is_active' => true]);
        $bhavnagar = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $nagar = City::create(['name' => 'Nagar', 'slug' => 'nagar', 'state' => 'Maharashtra', 'is_active' => true]);

        $bhavnagarOnlyCategory = Category::create([
            'name' => 'Saurashtra Heritage',
            'slug' => 'saurashtra-heritage',
            'type' => 'person',
            'city_id' => $bhavnagar->id,
            'is_active' => true,
        ]);

        $mumbaiRole = Role::create([
            'name' => 'Mumbai Manager',
            'slug' => 'mumbai-manager',
            'permissions' => ['pages.manage', 'magazine.manage', 'nominations.view', 'nominations.manage'],
            'city_scope' => 'selected',
        ]);
        $mumbaiRole->cities()->attach($mumbai->id);

        $nagarRole = Role::create([
            'name' => 'Nagar Manager',
            'slug' => 'nagar-manager',
            'permissions' => ['nominations.view'],
            'city_scope' => 'selected',
        ]);
        $nagarRole->cities()->attach($nagar->id);

        $mumbaiAdmin = User::factory()->create(['role' => 'custom', 'role_id' => $mumbaiRole->id, 'city_scope' => 'selected']);
        $mumbaiAdmin->cities()->attach($mumbai->id);

        $nagarAdmin = User::factory()->create(['role' => 'custom', 'role_id' => $nagarRole->id, 'city_scope' => 'selected']);
        $nagarAdmin->cities()->attach($nagar->id);

        // City-exclusive Bhavnagar category cannot be bound by Mumbai admin on CustomPage or MagazineEdition
        $this->actingAs($mumbaiAdmin)->post('/admin/pages', [
            'title' => 'Mumbai Showcase',
            'scope' => 'city',
            'city_id' => $mumbai->id,
            'content_type' => 'people_directory',
            'category_id' => $bhavnagarOnlyCategory->id,
            'is_active' => '1',
        ])->assertStatus(403);

        $this->actingAs($mumbaiAdmin)->post('/admin/magazine-editions', [
            'city_id' => $mumbai->id,
            'category_id' => $bhavnagarOnlyCategory->id,
            'title' => 'Mumbai Issue 1',
            'is_active' => '1',
        ])->assertStatus(403);

        // City-restricted section without explicit city_id is auto-scoped to Mumbai, never national/null
        $page = CustomPage::create([
            'title' => 'Mumbai Crafts',
            'slug' => 'mumbai-crafts',
            'scope' => 'city',
            'city_id' => $mumbai->id,
            'target_city_ids' => [$mumbai->id],
            'content_type' => 'people_directory',
            'is_active' => true,
        ]);

        $this->actingAs($mumbaiAdmin)->post("/admin/pages/{$page->id}/sections", [
            'section_type' => 'people_directory',
            'title' => 'Directory Block',
            'layout' => '4col',
            'sort_by' => 'latest',
            'items_limit' => 8,
            'background_tone' => 'ink',
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($mumbai->id, $page->sections()->firstOrFail()->city_id);

        // Public category page isolation: Bhavnagar-only category returns 404 on Mumbai and National
        $this->get('/bhavnagar/category/saurashtra-heritage')->assertStatus(200);
        $this->get('/mumbai/category/saurashtra-heritage')->assertStatus(404);
        $this->get('/category/saurashtra-heritage')->assertStatus(404);

        // Word-boundary check: Nagar admin must NOT access a Bhavnagar nomination even though "nagar" is a substring of "bhavnagar"
        $bhavnagarNom = Nomination::create([
            'nominee_name' => 'Aarav Gohil',
            'nominee_city' => 'Bhavnagar',
            'nominator_name' => 'Kiran',
            'nominator_email' => 'kiran@example.com',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($nagarAdmin)->get("/admin/nominations/{$bhavnagarNom->id}")->assertStatus(403);
    }

    public function test_categories_on_public_nomination_form_are_100_percent_admin_driven_and_logo_updates_clean_old_files(): void
    {
        Storage::fake('public');

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        NominationFormField::ensureDefaults();

        $categoryField = NominationFormField::where('field_key', 'category')->firstOrFail();
        $this->assertSame([], $categoryField->options);

        // Admin dynamically creates a new category
        $this->actingAs($superAdmin)->post('/admin/categories', [
            'name' => 'Marine Heritage',
            'type' => 'person',
            'is_active' => '1',
        ])->assertRedirect();

        // /nominate shows Admin-created category and NOT stale hardcoded fallback 'Philanthropy' or 'Sports'
        $this->get('/nominate')
            ->assertStatus(200)
            ->assertSee('Marine Heritage')
            ->assertDontSee('Philanthropy')
            ->assertDontSee('<option value="Sports">', false);

        // Updating a city logo removes the previously uploaded logo file cleanly
        $this->actingAs($superAdmin)->post('/admin/cities', [
            'name' => 'Vadodara',
            'state' => 'Gujarat',
            'accent_color' => '#B51622',
            'is_active' => '1',
            'logo_image_file' => $this->tinyPngUpload('v1.png'),
        ])->assertRedirect();

        $city = City::where('slug', 'vadodara')->firstOrFail();
        $firstRelative = str_replace('/storage/', '', (string) $city->logo_image);
        Storage::disk('public')->assertExists($firstRelative);

        $this->actingAs($superAdmin)->put("/admin/cities/{$city->id}", [
            'name' => 'Vadodara',
            'state' => 'Gujarat',
            'accent_color' => '#B51622',
            'is_active' => '1',
            'logo_image_file' => $this->tinyPngUpload('v2.png'),
        ])->assertRedirect();

        $secondRelative = str_replace('/storage/', '', (string) $city->fresh()->logo_image);
        Storage::disk('public')->assertMissing($firstRelative);
        Storage::disk('public')->assertExists($secondRelative);
    }

    public function test_admin_user_seeder_and_empty_db_renders_zero_phantom_categories_cities_or_sample_kits(): void
    {
        $this->seed(\Database\Seeders\AdminUserSeeder::class);

        $admin = User::where('email', 'admin@cityicons.in')->firstOrFail();
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue($admin->canAccessAdmin());

        $this->post('/admin/login', [
            'email' => 'admin@cityicons.in',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        // With 0 cities, 0 categories, 0 nav items, 0 settings, public views must render zero phantom items
        $home = $this->get('/')->assertStatus(200);
        $home->assertDontSee('Living Culture');
        $home->assertDontSee('>Fashion<', false);
        $home->assertDontSee('>Beauty<', false);
        $home->assertDontSee('Explore Cities');
        $home->assertDontSee('instagram.com/cityicons.in', false);

        $adv = $this->get('/advertise')->assertStatus(200);
        $adv->assertDontSee('2026 CityIcons Media Kit');
        $adv->assertDontSee('all-india-kit-cover.jpg', false);
    }

    public function test_uploaded_padded_black_city_logo_is_trimmed_scaled_to_128px_height_and_converted_white(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        // Create a 300x300 PNG with large transparent padding around a small 120x40 black center box
        $im = imagecreatetruecolor(300, 300);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $clear = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $clear);
        $black = imagecolorallocatealpha($im, 20, 20, 20, 0);
        imagefilledrectangle($im, 90, 130, 209, 169, $black);
        ob_start();
        imagepng($im);
        $rawPng = ob_get_clean();
        imagedestroy($im);

        $upload = UploadedFile::fake()->createWithContent('padded-black-logo.png', $rawPng);

        $this->actingAs($superAdmin)->post('/admin/cities', [
            'name' => 'Rajkot',
            'state' => 'Gujarat',
            'accent_color' => '#B51622',
            'is_active' => '1',
            'logo_image_file' => $upload,
        ])->assertRedirect();

        $city = City::where('slug', 'rajkot')->firstOrFail();
        $rel = str_replace('/storage/', '', (string) $city->logo_image);
        Storage::disk('public')->assertExists($rel);

        $processed = imagecreatefromstring(Storage::disk('public')->get($rel));
        $this->assertNotFalse($processed);
        // Trimmed + scaled height matches canonical 128px old logo height (116px artwork + 6px border top/bottom)
        $this->assertSame(128, imagesy($processed));
        // Corners remain transparent while center artwork pixel was converted to pure white
        $cornerRgba = imagecolorat($processed, 0, 0);
        $this->assertSame(127, ($cornerRgba >> 24) & 0x7F);
        $centerRgba = imagecolorat($processed, intdiv(imagesx($processed), 2), intdiv(imagesy($processed), 2));
        $this->assertSame(0, ($centerRgba >> 24) & 0x7F);
        $this->assertSame(255, ($centerRgba >> 16) & 0xFF);
        $this->assertSame(255, ($centerRgba >> 8) & 0xFF);
        $this->assertSame(255, $centerRgba & 0xFF);
        imagedestroy($processed);
    }

    public function test_hero_sections_exclude_subscribe_button_while_keeping_explore_cta(): void
    {
        City::create(['name' => 'Rajkot', 'slug' => 'rajkot', 'state' => 'Gujarat', 'is_active' => true]);

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('data-subscribe-source="landing-hero"', false);

        $this->get('/rajkot')
            ->assertStatus(200)
            ->assertDontSee('data-subscribe-source="homepage"', false)
            ->assertSee('Explore Icons');
    }

    public function test_main_page_hero_renders_published_icons_and_switches_across_refreshes(): void
    {
        $city = City::create(['name' => 'Bhavnagar', 'slug' => 'bhavnagar', 'state' => 'Gujarat', 'is_active' => true]);
        $cat = Category::create(['name' => 'Architecture', 'slug' => 'architecture', 'type' => 'person', 'is_active' => true]);

        $names = ['Rohan Mehta', 'Kavita Shah', 'Devansh Trivedi', 'Meera Desai', 'Arjun Patel'];
        foreach ($names as $i => $name) {
            \App\Models\Person::create([
                'name' => $name,
                'slug' => \Illuminate\Support\Str::slug($name),
                'profession' => 'Architect ' . ($i + 1),
                'tagline' => 'Tagline ' . ($i + 1),
                'city_id' => $city->id,
                'category_id' => $cat->id,
                'portrait_image' => '/storage/people/test-' . ($i + 1) . '.jpg',
                'hero_image' => '/storage/people/heroes/test-' . ($i + 1) . '.jpg',
                'show_in_hero' => true,
                'status' => 'published',
                'type' => 'icon',
            ]);
        }

        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('data-hero-spotlight', false);
        $home->assertDontSee('hero-big-banner--fallback', false);
        $home->assertSee('View Icon Profile');

        // Confirm refreshing the homepage varies the first featured hero icon across requests
        $firstHeroNames = [];
        for ($n = 0; $n < 12; $n++) {
            $html = $this->get('/')->getContent();
            if (preg_match('/<h1 class="hero-big-banner__hed">(.*?)<\/h1>/s', $html, $m)) {
                $firstHeroNames[] = trim($m[1]);
            }
        }
        $this->assertGreaterThanOrEqual(2, count(array_unique($firstHeroNames)));
    }
}
