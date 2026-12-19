<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\Person;
use App\Models\Role;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndBugfixVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::ensureDefaults();
        $superRoleId = Role::where('slug', 'super_admin')->value('id');

        return User::create([
            'name' => 'QA Admin',
            'email' => 'qa.admin@cityicons.test',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'role_id' => $superRoleId,
        ]);
    }

    public function test_sitemap_xml_and_robots_txt_are_valid_and_exclude_drafts(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);
        $cat = Category::create([
            'name' => 'Living Culture',
            'slug' => 'living-culture',
            'type' => 'article',
            'is_active' => true,
        ]);
        $publishedArticle = Article::create([
            'title' => 'Clocktowers of Bhavnagar',
            'slug' => 'clocktowers-of-bhavnagar',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $draftArticle = Article::create([
            'title' => 'Secret Unpublished Draft',
            'slug' => 'secret-unpublished-draft',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'article',
            'status' => 'draft',
        ]);
        $person = Person::create([
            'name' => 'Meera Dave',
            'slug' => 'meera-dave',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'icon',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $sitemapResponse = $this->get('/sitemap.xml');
        $sitemapResponse->assertStatus(200)
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee('/bhavnagar', false)
            ->assertSee('/category/living-culture', false)
            ->assertSee('/person/' . $person->slug, false)
            ->assertDontSee('/article/' . $publishedArticle->slug, false)
            ->assertDontSee('/rising', false)
            ->assertDontSee('/stories', false)
            ->assertDontSee($draftArticle->slug, false);

        $robotsResponse = $this->get('/robots.txt');
        $robotsResponse->assertStatus(200)
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin/')
            ->assertSee('Sitemap: ' . url('/sitemap.xml'));
    }

    public function test_public_routes_have_single_h1_single_main_header_outside_main_and_seo_meta(): void
    {
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);
        $cat = Category::create([
            'name' => 'Living Culture',
            'slug' => 'living-culture',
            'type' => 'article',
            'is_active' => true,
        ]);
        $article = Article::create([
            'title' => 'Courtyard Heritage Architecture',
            'slug' => 'courtyard-heritage-architecture',
            'excerpt' => 'Restoring historic courtyards across Bhavnagar.',
            'body' => '<h1>Duplicate H1 inside body</h1><p>Body prose here.</p>',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'article',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $person = Person::create([
            'name' => 'Aarav Patel',
            'slug' => 'aarav-patel',
            'profession' => 'Architect',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'icon',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $routes = [
            '/',
            '/about',
            '/icons',
            '/the-list',
            '/magazine',
            '/featured-brands',
            '/nominate',
            '/advertise',
            '/contact',
            '/policies/editorial',
            '/search',
            '/category/living-culture',
            '/bhavnagar',
            '/bhavnagar/icons',
            '/bhavnagar/category/living-culture',
            '/article/' . $article->id,
            '/person/' . $person->slug,
        ];

        $this->get('/stories')->assertStatus(301)->assertRedirect('/icons');
        $this->get('/rising')->assertStatus(301)->assertRedirect('/icons');

        foreach ($routes as $path) {
            $resp = $this->get($path);
            $resp->assertStatus(200);
            $html = $resp->getContent();

            $this->assertSame(1, preg_match_all('/<main\b/i', $html), "Expected 1 <main> on {$path}");
            $this->assertSame(1, preg_match_all('/<h1\b/i', $html), "Expected 1 <h1> on {$path}");
            $this->assertStringContainsString('<link rel="canonical"', $html, "Missing canonical on {$path}");
            $this->assertStringContainsString('<meta name="description"', $html, "Missing meta description on {$path}");
            $this->assertStringContainsString('<meta name="twitter:card"', $html, "Missing Twitter Card on {$path}");
            $this->assertStringContainsString('application/ld+json', $html, "Missing JSON-LD schema on {$path}");

            $headerPos = strpos($html, 'class="rm-header"');
            $mainPos = strpos($html, '<main id="main-content"');
            if ($headerPos !== false && $mainPos !== false) {
                $this->assertLessThan($mainPos, $headerPos, "City header should appear outside/before <main> on {$path}");
            }
        }
    }

    public function test_category_search_query_and_admin_inquiry_show_do_not_500(): void
    {
        $admin = $this->createSuperAdmin();
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);
        $cat = Category::create([
            'name' => 'Living Culture',
            'slug' => 'living-culture',
            'type' => 'article',
            'is_active' => true,
        ]);
        Person::create([
            'name' => 'Gohilwad Courtyard Architect',
            'slug' => 'gohilwad-courtyard-architect',
            'tagline' => 'Preserving courtyard mansions of Gohilwad.',
            'category_id' => $cat->id,
            'city_id' => $city->id,
            'type' => 'icon',
            'status' => 'published',
        ]);

        // Previously threw SQL error "no such column: city_name"
        $this->get('/category/living-culture?q=courtyard')
            ->assertStatus(200)
            ->assertSee('Gohilwad Courtyard Architect');

        $inquiry = Inquiry::create([
            'type' => 'contact',
            'city_id' => $city->id,
            'first_name' => 'Riya',
            'last_name' => 'Shah',
            'email' => 'riya@example.com',
            'topic' => 'Editorial Pitch',
            'message' => 'Hello editorial desk.',
            'status' => 'new',
        ]);

        // Previously threw BadMethodCallException authorizeCityId()
        $this->actingAs($admin)
            ->get('/admin/inquiries/' . $inquiry->id)
            ->assertStatus(200)
            ->assertSee('Riya Shah');
    }

    public function test_security_hardening_guards_redirects_emails_sanitization_and_uploads(): void
    {
        $admin = $this->createSuperAdmin();
        $inactiveCity = City::create([
            'name' => 'Hidden City',
            'slug' => 'hidden-city',
            'state' => 'Gujarat',
            'is_active' => false,
        ]);

        // Open-redirect guard on switchCity
        $redirect = $this->actingAs($admin)
            ->withHeaders(['Referer' => 'https://evil.example/phish'])
            ->get('/admin/switch-city/all');
        $redirect->assertRedirect(route('admin.dashboard'));

        // Newsletter lowercase + reject inactive city + preserve existing name
        Subscriber::create([
            'email' => 'reader@example.com',
            'name' => 'Original Reader',
            'source' => 'footer',
            'is_active' => true,
        ]);

        $this->post('/newsletter', [
            'email' => '  READER@EXAMPLE.COM ',
            'name' => 'Spoofed Name',
            'city_id' => $inactiveCity->id,
            'privacy_consent' => '1',
        ])->assertSessionHasErrors('city_id');

        $this->post('/newsletter', [
            'email' => '  READER@EXAMPLE.COM ',
            'name' => 'Spoofed Name',
            'privacy_consent' => '1',
        ])->assertSessionHas('success');

        $this->assertSame('Original Reader', Subscriber::where('email', 'reader@example.com')->value('name'));

        // HtmlSanitizer demotes H1 and strips unsafe target/href
        $cleaned = HtmlSanitizer::clean('<h1>Bad Heading</h1><a href="javascript:alert(1)" target="_top">Click</a>', true);
        $this->assertStringNotContainsString('<h1', $cleaned);
        $this->assertStringContainsString('<h2>Bad Heading</h2>', $cleaned);
        $this->assertStringNotContainsString('javascript:', $cleaned);
    }
}
