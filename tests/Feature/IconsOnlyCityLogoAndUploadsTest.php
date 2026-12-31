<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IconsOnlyCityLogoAndUploadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_storage_route_serves_uploaded_public_files_and_blocks_traversal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('people/avatar-test.png', 'fake-png-binary');

        $this->get('/storage/people/avatar-test.png')->assertStatus(200);
        $this->get('/storage/nonexistent/file.png')->assertStatus(404);
        $this->get('/storage/..%2f.env')->assertStatus(404);
    }

    public function test_city_logo_upload_saves_serves_and_displays_automatically_on_city_website(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'super_admin']);

        $logo = UploadedFile::fake()->image('mumbai-logo.png', 240, 80);

        $this->actingAs($admin)->post('/admin/cities', [
            'name' => 'Mumbai',
            'state' => 'Maharashtra',
            'tagline' => 'Maximum City',
            'accent_color' => '#B51622',
            'logo_image_file' => $logo,
            'is_active' => '1',
            'show_in_nav' => '1',
        ])->assertRedirect(route('admin.cities.index'));

        $mumbai = City::where('slug', 'mumbai')->firstOrFail();
        $this->assertNotNull($mumbai->logo_image);
        $this->assertStringStartsWith('/storage/cities/logos/', $mumbai->logo_image);

        $rel = ltrim(substr($mumbai->logo_image, strlen('/storage/')), '/');
        Storage::disk('public')->assertExists($rel);
        $this->get($mumbai->logo_image)->assertStatus(200);

        // City homepage header, drawer & footer automatically render the uploaded city logo
        $cityPage = $this->get('/mumbai')->assertStatus(200);
        $cityPage->assertSee($mumbai->logo_image, false);
        $cityPage->assertSee('rm-city-brand-logo__img', false);

        // City Icons subpage also renders the uploaded city logo
        $cityIcons = $this->get('/mumbai/icons')->assertStatus(200);
        $cityIcons->assertSee($mumbai->logo_image, false);

        // Admin can remove the uploaded logo on edit cleanly
        $this->actingAs($admin)->put('/admin/cities/' . $mumbai->id, [
            'name' => 'Mumbai',
            'slug' => 'mumbai',
            'state' => 'Maharashtra',
            'accent_color' => '#B51622',
            'remove_logo_image_file' => '1',
            'is_active' => '1',
            'show_in_nav' => '1',
        ])->assertRedirect(route('admin.cities.index'));

        $this->assertNull($mumbai->fresh()->logo_image);
    }

    public function test_city_page_displays_icon_names_not_taglines_and_shows_more_than_five_icons(): void
    {
        $city = City::create([
            'name' => 'Ahmedabad',
            'slug' => 'ahmedabad',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        foreach (range(1, 7) as $idx) {
            Person::create([
                'name' => "Icon Person Name {$idx}",
                'slug' => "icon-person-name-{$idx}",
                'tagline' => "Distinct Tagline Text {$idx}",
                'profession' => 'Architect',
                'city_id' => $city->id,
                'type' => 'icon',
                'sort_order' => $idx,
                'status' => 'published',
            ]);
        }

        $res = $this->get('/ahmedabad')->assertStatus(200);

        // Every Icon's actual name appears uniformly inside Featured Icons (.rm-grid-cards) without the legacy A month in Icons section
        $content = $res->getContent();
        $featuredStart = strpos($content, 'id="sec-featured-icons"');
        $featuredEnd = strpos($content, '</section>', (int) $featuredStart);
        $this->assertNotFalse($featuredStart);
        $this->assertNotFalse($featuredEnd);
        $res->assertDontSee('id="sec-the-list"', false);

        $featuredHtml = substr($content, $featuredStart, $featuredEnd - $featuredStart);
        $this->assertStringContainsString('rm-grid-cards', $featuredHtml);
        $this->assertStringNotContainsString('rm-tiles-2', $featuredHtml);
        foreach (range(1, 7) as $idx) {
            $this->assertStringContainsString("Icon Person Name {$idx}", $featuredHtml);
        }
        $this->assertStringNotContainsString('Distinct Tagline Text 2', $featuredHtml);
    }

    public function test_uncategorized_icons_and_newly_added_the_list_entries_are_visible_without_rising_clutter(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $city = City::create([
            'name' => 'Bhavnagar',
            'slug' => 'bhavnagar',
            'state' => 'Gujarat',
            'is_active' => true,
        ]);

        $catA = Category::create(['name' => 'Architecture', 'slug' => 'architecture', 'type' => 'person', 'is_active' => true]);
        $catB = Category::create(['name' => 'Design', 'slug' => 'design', 'type' => 'person', 'is_active' => true]);

        Person::create(['name' => 'Cat One Icon', 'slug' => 'cat-one-icon', 'city_id' => $city->id, 'category_id' => $catA->id, 'type' => 'icon', 'status' => 'published', 'year' => 2026, 'month' => 12]);
        Person::create(['name' => 'Cat Two Icon', 'slug' => 'cat-two-icon', 'city_id' => $city->id, 'category_id' => $catB->id, 'type' => 'icon', 'status' => 'published', 'year' => 2026, 'month' => 12]);
        Person::create(['name' => 'Uncategorized New Icon', 'slug' => 'uncategorized-new-icon', 'city_id' => $city->id, 'category_id' => null, 'type' => 'rising', 'status' => 'published']);

        // Uncategorized icon & legacy DB 'rising' person both show cleanly on /icons, /bhavnagar/icons, and /the-list
        $this->get('/icons')->assertStatus(200)->assertSee('Uncategorized New Icon');
        $this->get('/bhavnagar/icons')->assertStatus(200)->assertSee('Uncategorized New Icon');
        $this->get('/the-list')->assertStatus(200)->assertSee('Uncategorized New Icon')->assertSee('Cat One Icon');

        // Homepage has single H1 and zero Weddings default section or Articles
        $home = $this->get('/')->assertStatus(200);
        $this->assertSame(1, preg_match_all('/<h1\b/i', $home->getContent()));
        $home->assertDontSee('Weddings &amp; Celebrations', false);
        $home->assertSee('Cat One Icon');

        // Legacy rising & stories routes permanently redirect to Icons
        $this->get('/rising')->assertStatus(301)->assertRedirect('/icons');
        $this->get('/bhavnagar/rising')->assertStatus(301)->assertRedirect('/bhavnagar/icons');
        $this->get('/stories')->assertStatus(301)->assertRedirect('/icons');
        $this->get('/bhavnagar/stories')->assertStatus(301)->assertRedirect('/bhavnagar/icons');
        $this->get('/bhavnagar/in-bhavnagar')->assertStatus(301)->assertRedirect('/bhavnagar/icons');

        // Admin Icon create defaults Status to Published & removes Rising/Voice dropdown
        $createPage = $this->actingAs($admin)->get('/admin/people/create')->assertStatus(200);
        $createPage->assertDontSee('Rising Star');
        $createPage->assertDontSee('Directory Type');
    }
}
