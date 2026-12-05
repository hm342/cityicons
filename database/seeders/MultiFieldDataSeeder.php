<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\MagazineEdition;
use App\Models\Nomination;
use App\Models\Person;
use App\Models\Role;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MultiFieldDataSeeder extends Seeder
{
    public function run(): void
    {
        $cities = City::all()->keyBy('slug');
        $cats = Category::whereNull('city_id')->pluck('id', 'name')->all();
        $tags = Tag::pluck('id', 'name')->all();

        // ── 1. Team Users & Custom City-Scoped Roles ─────────────────────
        Role::ensureDefaults();
        $editorRole = Role::where('slug', 'editor')->first();
        $contributorRole = Role::where('slug', 'contributor')->first();

        $mumbaiDeskRole = Role::updateOrCreate(
            ['slug' => 'mumbai_desk'],
            [
                'name' => 'Mumbai Desk Lead',
                'description' => 'Full editorial control strictly isolated to Mumbai Icons.',
                'is_system' => false,
                'is_super_admin' => false,
                'all_cities' => false,
                'permissions' => [
                    'articles.view', 'articles.create', 'articles.edit', 'articles.publish',
                    'people.view', 'people.create', 'people.edit', 'people.publish',
                    'nominations.view', 'nominations.manage',
                    'categories.view', 'tags.view', 'brands.view', 'magazine.view', 'subscribers.view',
                    'city_sections.manage',
                ],
            ]
        );
        if (isset($cities['mumbai'])) {
            $mumbaiDeskRole->cities()->sync([$cities['mumbai']->id]);
        }

        if ($editorRole) {
            User::updateOrCreate(
                ['email' => 'editor@cityicons.in'],
                [
                    'name' => 'Priya Mehta (Chief Editor)',
                    'password' => Hash::make('password123'),
                    'role' => $editorRole->slug,
                    'role_id' => $editorRole->id,
                    'city_scope' => 'all',
                ]
            );
        }

        if ($contributorRole && isset($cities['bhavnagar'])) {
            $bhavContrib = User::updateOrCreate(
                ['email' => 'contributor.bhavnagar@cityicons.in'],
                [
                    'name' => 'Devansh Jadeja',
                    'password' => Hash::make('password123'),
                    'role' => $contributorRole->slug,
                    'role_id' => $contributorRole->id,
                    'city_scope' => 'selected',
                ]
            );
            $bhavContrib->cities()->sync([$cities['bhavnagar']->id]);
        }

        User::updateOrCreate(
            ['email' => 'desk.mumbai@cityicons.in'],
            [
                'name' => 'Zara Ahmed (Mumbai Desk)',
                'password' => Hash::make('password123'),
                'role' => $mumbaiDeskRole->slug,
                'role_id' => $mumbaiDeskRole->id,
                'city_scope' => 'inherit',
            ]
        );

        // ── 2. City-Exclusive Categories & Tags ──────────────────────────
        if (isset($cities['bhavnagar'])) {
            Category::updateOrCreate(
                ['slug' => 'saurashtra-heritage'],
                [
                    'name' => 'Saurashtra Heritage',
                    'type' => 'article',
                    'color' => '#c0613b',
                    'description' => 'Royal archives, maritime history, and craft legacies of the Bhavnagar coast.',
                    'city_id' => $cities['bhavnagar']->id,
                    'is_active' => true,
                    'sort_order' => 20,
                ]
            );
            Tag::firstOrCreate(['slug' => 'takhteshwar'], ['name' => 'Takhteshwar', 'city_id' => $cities['bhavnagar']->id]);
        }

        if (isset($cities['mumbai'])) {
            Category::updateOrCreate(
                ['slug' => 'marine-drive-culture'],
                [
                    'name' => 'Marine Drive Culture',
                    'type' => 'article',
                    'color' => '#8b1a1a',
                    'description' => 'Art Deco landmarks, theatre districts, and coastal architecture in Mumbai.',
                    'city_id' => $cities['mumbai']->id,
                    'is_active' => true,
                    'sort_order' => 21,
                ]
            );
            Tag::firstOrCreate(['slug' => 'colaba-arts'], ['name' => 'Colaba Arts', 'city_id' => $cities['mumbai']->id]);
        }

        // ── 3. Rich Articles Across Every City, Type, Section & Weddings ─
        $richArticles = [
            // Weddings & Celebrations (populates Homepage Weddings grid)
            [
                'title' => 'Velvet, Patola & Heirlooms: The Revival of Bespoke Gujarati Bridal Craft',
                'excerpt' => 'How artisan looms in Patan and Surat are shaping contemporary heirloom trousseaus for modern Indian weddings.',
                'category' => 'Weddings',
                'city' => null,
                'type' => 'story',
                'section' => 'general',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1583939003579-730e3918a45a?w=1200&q=85',
                'author_name' => 'Ananya Kapoor',
                'author_bio' => 'Senior Fashion & Ceremonial Traditions Editor.',
                'read_time' => '6 min read',
                'tags' => ['Weddings', 'Bridal Makeup', 'Handloom'],
            ],
            [
                'title' => 'Palace Courtyards of Udaipur & Jaipur: Heritage Venues Leading Destination Ceremonies',
                'excerpt' => 'Restored sandstone havelis blend acoustic classical recitals with sustainable zero-waste hospitality.',
                'category' => 'Weddings',
                'city' => 'jaipur',
                'type' => 'story',
                'section' => 'general',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1519741497674-611481863552?w=1200&q=85',
                'author_name' => 'Riya Nair',
                'author_bio' => 'Architecture & Cultural Documentation Writer.',
                'read_time' => '7 min read',
                'tags' => ['Weddings', 'Royal', 'Heritage'],
            ],
            [
                'title' => 'Heirloom Jadau & Temple Gold: Conversations With Master Jewellers of Johari Bazaar',
                'excerpt' => 'Fifth-generation meenakari and kundan workshops keeping centuries-old handsetting techniques alive.',
                'category' => 'Weddings',
                'city' => 'jaipur',
                'type' => 'article',
                'section' => 'icons',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1515934751635-c81c6bc9a2d8?w=1200&q=85',
                'author_name' => 'Meera Pillai',
                'author_bio' => 'Craft & Jewellery Correspondent.',
                'read_time' => '5 min read',
                'tags' => ['Weddings', 'Jewellery', 'Craft'],
            ],
            [
                'title' => 'Coastal Mandaps & Botanical Floristry: Minimalist Aesthetics Across Alibaug & Mumbai',
                'excerpt' => 'Studio florists replace synthetic decor with native palms, jasmine garlands, and terracotta vessels.',
                'category' => 'Weddings',
                'city' => 'mumbai',
                'type' => 'article',
                'section' => 'rising',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?w=1200&q=85',
                'author_name' => 'Zara Ahmed',
                'author_bio' => 'Mumbai Lifestyle & Visual Culture Editor.',
                'read_time' => '4 min read',
                'tags' => ['Weddings', 'Mumbai', 'Designers'],
            ],
            // Multi-City Coverage (Mumbai, Surat, Ahmedabad, Rajkot, Vadodara, Delhi, Bengaluru, Jaipur, Kolkata, Bhavnagar)
            [
                'title' => 'Art Deco Along the Arabian Sea: Preserving Mumbai’s Marine Drive Skyline',
                'excerpt' => 'Civic historians and resident architects map the pastel facades and streamlined balconies of South Bombay.',
                'category' => 'Places',
                'city' => 'mumbai',
                'type' => 'in-city',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1567157577867-05ccb1388e66?w=1400&q=85',
                'author_name' => 'Zara Ahmed',
                'author_bio' => 'Mumbai Lifestyle & Visual Culture Editor.',
                'read_time' => '7 min read',
                'tags' => ['Mumbai', 'Architecture', 'Heritage'],
            ],
            [
                'title' => 'Kala Ghoda Studio Walks: Independent Printmakers and Young Curators',
                'excerpt' => 'Inside four quiet upper-floor ateliers redefining Mumbai’s independent publishing and printmaking culture.',
                'category' => 'Culture',
                'city' => 'mumbai',
                'type' => 'story',
                'section' => 'rising',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=1200&q=85',
                'author_name' => 'Kabir Sen',
                'author_bio' => 'Arts & Independent Print Critic.',
                'read_time' => '6 min read',
                'tags' => ['Mumbai', 'Art', 'Culture'],
            ],
            [
                'title' => 'Textile Futures of Surat: Where Zari Craft Meets Technical Precision',
                'excerpt' => 'Inside Surat’s historic weavers’ quarters and next-generation jacquard mills exporting across three continents.',
                'category' => 'Fashion',
                'city' => 'surat',
                'type' => 'story',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?w=1400&q=85',
                'author_name' => 'Priya Mehta',
                'author_bio' => 'Chief Textile & Craft Editor.',
                'read_time' => '7 min read',
                'tags' => ['Fashion', 'Craft', 'Business'],
            ],
            [
                'title' => 'Tapi Riverfront Mornings: Street Surti Locho, Architecture & Community Life',
                'excerpt' => 'A Sunday dispatch from Dumas Road and Old Surat’s timber-carved merchant facades.',
                'category' => 'Food',
                'city' => 'surat',
                'type' => 'in-city',
                'section' => 'general',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1567337710282-00832b415979?w=1200&q=85',
                'author_name' => 'Rohan Nanavati',
                'author_bio' => 'Gujarat Gastronomy & Urbanism Contributor.',
                'read_time' => '5 min read',
                'tags' => ['Food', 'Local', 'Heritage'],
            ],
            [
                'title' => 'Brutalism & Brick: Tracing Louis Kahn and Balkrishna Doshi in Ahmedabad',
                'excerpt' => 'How post-independence modernist masters turned Ahmedabad into an open-air laboratory of tropical architecture.',
                'category' => 'Places',
                'city' => 'ahmedabad',
                'type' => 'story',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1598511757337-fe2cafc31ba0?w=1400&q=85',
                'author_name' => 'Riya Nair',
                'author_bio' => 'Architecture & Cultural Documentation Writer.',
                'read_time' => '8 min read',
                'tags' => ['Architecture', 'Heritage', 'Culture'],
            ],
            [
                'title' => 'Manek Chowk After Midnight: Culinary Heritage & Civic Rituals in Walled Ahmedabad',
                'excerpt' => 'As jewellery shutters roll down at twilight, copper cauldrons and buttered pav take over the 600-year-old square.',
                'category' => 'Food',
                'city' => 'ahmedabad',
                'type' => 'in-city',
                'section' => 'general',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1200&q=85',
                'author_name' => 'Nidhi Patel',
                'author_bio' => 'Ahmedabad Cultural Chronicler.',
                'read_time' => '5 min read',
                'tags' => ['Food', 'Local', 'Culture'],
            ],
            [
                'title' => 'Engineering Precision & Silver Filigree: Inside Rajkot’s Artisan Workshops',
                'excerpt' => 'From CNC machine clusters to delicate silver casting, craftsmanship anchors Rajkot’s industrial identity.',
                'category' => 'Events',
                'city' => 'rajkot',
                'type' => 'article',
                'section' => 'icons',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=1200&q=85',
                'author_name' => 'Harshvardhan Jadeja',
                'author_bio' => 'Saurashtra Enterprise Reporter.',
                'read_time' => '6 min read',
                'tags' => ['Business', 'Craft', 'Jewellery'],
            ],
            [
                'title' => 'Laxmi Vilas Precinct & Fine Arts Faculty: Vadodara’s Living Studio Culture',
                'excerpt' => 'Why generations of Indian painters and sculptors trace their visual vocabulary to Baroda’s studios.',
                'category' => 'Culture',
                'city' => 'vadodara',
                'type' => 'story',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?w=1200&q=85',
                'author_name' => 'Meera Pillai',
                'author_bio' => 'Craft & Visual Arts Correspondent.',
                'read_time' => '7 min read',
                'tags' => ['Art', 'Culture', 'Heritage'],
            ],
            [
                'title' => 'Lutyens Bookshops & Mehrauli Craft Studios: Delhi’s Literary Renaissance',
                'excerpt' => 'Independent publishers, archival bookbinders, and sunlit courtyards hosting evening salons across New Delhi.',
                'category' => 'Culture',
                'city' => 'delhi',
                'type' => 'story',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1587474260584-136574528ed5?w=1400&q=85',
                'author_name' => 'Siddharth Varma',
                'author_bio' => 'North India Arts & Literature Editor.',
                'read_time' => '6 min read',
                'tags' => ['Delhi', 'Literature', 'Culture'],
            ],
            [
                'title' => 'Cubbon Park Sundays, Roasteries & Climate Hardware in Bengaluru',
                'excerpt' => 'Inside Bengaluru’s Indiranagar design studios and artisanal coffee labs shaping urban work culture.',
                'category' => 'Food',
                'city' => 'bengaluru',
                'type' => 'in-city',
                'section' => 'rising',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1596176530529-78163a4f7af2?w=1400&q=85',
                'author_name' => 'Kavya Rao',
                'author_bio' => 'South India Technology & Design Writer.',
                'read_time' => '5 min read',
                'tags' => ['Coffee', 'Startups', 'Tech'],
            ],
            [
                'title' => 'Block Prints of Bagru: Natural Indigo & Earth Pigments in Contemporary Jaipur',
                'excerpt' => 'Young design studios partner with hereditary Chhipa families to bring organic dye houses to global markets.',
                'category' => 'Fashion',
                'city' => 'jaipur',
                'type' => 'story',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1599661046289-e31897846e41?w=1400&q=85',
                'author_name' => 'Ananya Kapoor',
                'author_bio' => 'Senior Fashion & Craft Editor.',
                'read_time' => '7 min read',
                'tags' => ['Handloom', 'Craft', 'Royal'],
            ],
            [
                'title' => 'College Street Boi Para & Terracotta Courtyards: Kolkata’s Unhurried Rhythm',
                'excerpt' => 'Rare first-edition dealers, North Calcutta mansions, and iconic coffeehouse debates documented in monochrome.',
                'category' => 'Culture',
                'city' => 'kolkata',
                'type' => 'in-city',
                'section' => 'icons',
                'is_featured' => true,
                'cover_image' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=1400&q=85',
                'author_name' => 'Kabir Sen',
                'author_bio' => 'Arts & Literature Critic.',
                'read_time' => '8 min read',
                'tags' => ['CityOfJoy', 'Literature', 'Heritage'],
            ],
            [
                'title' => 'Bhavnagar Dispatches: Evening Music Circles & Civic Book Clubs at Victoria Park',
                'excerpt' => 'Where nature conservation meets acoustic classical nights under ancient banyan canopies.',
                'category' => 'Events',
                'city' => 'bhavnagar',
                'type' => 'in-city',
                'section' => 'general',
                'is_featured' => false,
                'cover_image' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=1200&q=85',
                'author_name' => 'Alok Sharma',
                'author_bio' => 'Bhavnagar Cultural Desk Lead.',
                'read_time' => '4 min read',
                'tags' => ['Events', 'Culture', 'Local'],
            ],
        ];

        foreach ($richArticles as $idx => $a) {
            $slug = Str::slug($a['title']);
            $cityId = ($a['city'] && isset($cities[$a['city']])) ? $cities[$a['city']]->id : null;
            $catId = $cats[$a['category']] ?? null;

            $article = Article::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $a['title'],
                    'excerpt' => $a['excerpt'],
                    'body' => '<p>' . e($a['excerpt']) . '</p><p>CityIcons field correspondents interviewed craft masters, civic historians, and founders across ' . e($a['city'] ? ucfirst($a['city']) : 'India') . ' to verify every detail in this dispatch.</p><p>Editorial recognition across CityIcons remains strictly independent, verifiable, and free of commercial influence.</p>',
                    'author_name' => $a['author_name'],
                    'author_bio' => $a['author_bio'],
                    'author_avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=300&q=80',
                    'category_id' => $catId,
                    'city_id' => $cityId,
                    'cover_image' => $a['cover_image'],
                    'gallery_images' => [$a['cover_image'], 'https://images.unsplash.com/photo-1541961017774-22349e4a1262?w=900&q=80'],
                    'type' => $a['type'],
                    'section' => $a['section'],
                    'status' => 'published',
                    'is_cover' => false,
                    'is_featured' => $a['is_featured'],
                    'read_time' => $a['read_time'],
                    'meta_title' => $a['title'] . ' · CITYICONS',
                    'meta_description' => $a['excerpt'],
                    'published_at' => now()->subDays($idx + 1),
                ]
            );

            $attachIds = collect($a['tags'] ?? [])
                ->map(fn (string $t) => $tags[$t] ?? null)
                ->filter()
                ->values()
                ->all();
            if (!empty($attachIds)) {
                $article->tags()->sync($attachIds);
            }
        }

        // ── 4. Rich People Profiles Across All Cities, Tiers & Months ────
        $richPeople = [
            ['name' => 'Manish Gohil', 'type' => 'icon', 'city' => 'bhavnagar', 'category' => 'Culture', 'profession' => 'Heritage Conservationist', 'org' => 'Gohilwad Archive Collective', 'tagline' => 'Safeguarding 19th-century stone architecture and princely manuscripts in Saurashtra.', 'img' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@manishgohil_heritage'],
            ['name' => 'Dr. Sneha Joshi', 'type' => 'rising', 'city' => 'bhavnagar', 'category' => 'Social Impact', 'profession' => 'Marine Coastal Biologist', 'org' => 'Gulf Ecology Lab', 'tagline' => 'Leading mangrove restoration and coastal biodiversity mapping near Ghogha.', 'img' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=800&q=80', 'year' => 2026, 'month' => 10, 'edition' => 2, 'ig' => '@sneha.coastlab'],
            ['name' => 'Rhea Merchant', 'type' => 'icon', 'city' => 'mumbai', 'category' => 'Architecture', 'profession' => 'Principal Conservation Architect', 'org' => 'Colaba Studio Architects', 'tagline' => 'Restoring Mumbai’s heritage Art Deco precincts with adaptive civic reuse.', 'img' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@rheamerchantstudio'],
            ['name' => 'Arjun Deshmukh', 'type' => 'rising', 'city' => 'mumbai', 'category' => 'Tech & Startups', 'profession' => 'Urban Mobility Founder', 'org' => 'MetroPulse Labs', 'tagline' => 'Building clean micro-transit logistics for dense metropolitan corridors.', 'img' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@arjundeshmukh.in'],
            ['name' => 'Mira Zaveri', 'type' => 'voice', 'city' => 'mumbai', 'category' => 'Art', 'profession' => 'Independent Print Publisher', 'org' => 'Fort Editions', 'tagline' => 'Publishing bilingual photography monographs documenting South Bombay artisans.', 'img' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=800&q=80', 'year' => 2026, 'month' => 10, 'edition' => 2, 'ig' => '@mirazaveri.books'],
            ['name' => 'Kiranbhai Modi', 'type' => 'icon', 'city' => 'surat', 'category' => 'Business', 'profession' => 'Master Jacquard Weaver', 'org' => 'Tapi Zari Collective', 'tagline' => 'Modernizing 300-year-old Surat metallic zari brocade techniques for global couture.', 'img' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@tapizariguild'],
            ['name' => 'Anjali Chokshi', 'type' => 'rising', 'city' => 'surat', 'category' => 'Fashion', 'profession' => 'Circular Textile Designer', 'org' => 'ReLoom Surat', 'tagline' => 'Converting pre-consumer silk mill offcuts into architectural home textiles.', 'img' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@reloomsurat'],
            ['name' => 'Vikram Sarabhai Jr.', 'type' => 'icon', 'city' => 'ahmedabad', 'category' => 'Architecture', 'profession' => 'Urban Spatial Planner', 'org' => 'Sabarmati Design Forum', 'tagline' => 'Advancing passive-cooling brick architecture across Walled Ahmedabad pols.', 'img' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@sabarmatidesign'],
            ['name' => 'Meenakshi Dave', 'type' => 'rising', 'city' => 'ahmedabad', 'category' => 'Art', 'profession' => 'Ceramicist & Sculptor', 'org' => 'Terracotta Guild', 'tagline' => 'Reviving river-clay architectural tiles across Gujarat.', 'img' => 'https://images.unsplash.com/photo-1554151228-14d9def656e4?w=800&q=80', 'year' => 2026, 'month' => 10, 'edition' => 1, 'ig' => '@meenakshiceramics'],
            ['name' => 'Yashwant Jadeja', 'type' => 'icon', 'city' => 'rajkot', 'category' => 'Business', 'profession' => 'Precision Tooling Pioneer', 'org' => 'Saurashtra MicroTech', 'tagline' => 'Training three generations of rural machinists in precision aerospace components.', 'img' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@yashwantjadeja'],
            ['name' => 'Prof. Nandita Ray', 'type' => 'icon', 'city' => 'vadodara', 'category' => 'Art', 'profession' => 'Art Historian & Curator', 'org' => 'Baroda Modern Archive', 'tagline' => 'Cataloguing five decades of modernist Baroda paintings and sculpture.', 'img' => 'https://images.unsplash.com/photo-1567532939604-b6b5b0db2604?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@barodaarchive'],
            ['name' => 'Raghavendra Singh', 'type' => 'icon', 'city' => 'delhi', 'category' => 'Culture', 'profession' => 'Archival Bookbinder & Publisher', 'org' => 'Indraprastha Press', 'tagline' => 'Preserving South Asian architectural drawings in limited letterpress editions.', 'img' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@indraprasthapress'],
            ['name' => 'Diya Krishnan', 'type' => 'rising', 'city' => 'bengaluru', 'category' => 'Tech & Startups', 'profession' => 'Clean Energy Systems Engineer', 'org' => 'GridLeaf India', 'tagline' => 'Deploying solar-battery microgrids for artisan clusters across Karnataka.', 'img' => 'https://images.unsplash.com/photo-1589156280159-27698a70f29e?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@diyakrishnan_tech'],
            ['name' => 'Devika Rathore', 'type' => 'icon', 'city' => 'jaipur', 'category' => 'Fashion', 'profession' => 'Natural Dye Master', 'org' => 'Bagru Earth Collective', 'tagline' => 'Documenting 24 botanical dye recipes and zero-effluent block printing.', 'img' => 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@bagruearth'],
            ['name' => 'Satyajit Mukherjee', 'type' => 'voice', 'city' => 'kolkata', 'category' => 'Culture', 'profession' => 'Documentary Filmmaker', 'org' => 'Calcutta Visual Archive', 'tagline' => 'Capturing disappearing hand-painted cinema hoardings and North Kolkata courtyards.', 'img' => 'https://images.unsplash.com/photo-1504257432389-52343af06ae3?w=800&q=80', 'year' => 2026, 'month' => 11, 'edition' => 1, 'ig' => '@calcuttavisual'],
        ];

        foreach ($richPeople as $idx => $p) {
            $slug = Str::slug($p['name']);
            $cityId = $cities[$p['city']]->id ?? null;
            $catId = $cats[$p['category']] ?? ($cats['People'] ?? null);

            $person = Person::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $p['name'],
                    'type' => $p['type'],
                    'tagline' => $p['tagline'],
                    'bio' => '<p>' . e($p['tagline']) . '</p><p>Recognized in CityIcons for verifiable community impact, sustained craft mastery, and civic stewardship within ' . e(ucfirst($p['city'])) . '.</p>',
                    'profession' => $p['profession'],
                    'organization' => $p['org'],
                    'portrait_image' => $p['img'],
                    'cover_image' => $p['img'],
                    'gallery_images' => [$p['img']],
                    'city_id' => $cityId,
                    'category_id' => $catId,
                    'year' => $p['year'],
                    'month' => $p['month'],
                    'edition_number' => $p['edition'],
                    'social_instagram' => $p['ig'],
                    'social_linkedin' => 'https://linkedin.com/in/' . $slug,
                    'website' => 'https://cityicons.in/person/' . $slug,
                    'is_featured' => true,
                    'status' => 'published',
                    'sort_order' => $idx + 1,
                ]
            );

            $personTags = array_values(array_filter([
                $tags['Changemakers'] ?? null,
                $tags['India'] ?? null,
            ]));
            if (!empty($personTags)) {
                $person->tags()->sync($personTags);
            }
        }

        // ── 5. Brand Partners Across Multiple Cities ─────────────────────
        $brandsData = [
            ['city' => 'bhavnagar', 'name' => 'Nilambag Heritage Crafts', 'url' => 'https://cityicons.in/bhavnagar', 'desc' => 'Supporting archival photography and Gujarati craft documentation across Bhavnagar.', 'disclosure' => 'Paid Partnership · Issue 01 Heritage Patron', 'logo' => 'https://images.unsplash.com/photo-1598511757337-fe2cafc31ba0?w=400&q=80'],
            ['city' => 'mumbai', 'name' => 'Colaba Design Collective', 'url' => 'https://cityicons.in/mumbai', 'desc' => 'Collaborative showcase of independent South Bombay architectural studios and furniture makers.', 'disclosure' => 'Commercial Partner · Mumbai Design Desk', 'logo' => 'https://images.unsplash.com/photo-1567157577867-05ccb1388e66?w=400&q=80'],
            ['city' => 'ahmedabad', 'name' => 'Sabarmati Atelier', 'url' => 'https://cityicons.in/ahmedabad', 'desc' => 'Showcasing modernist ceramics, architectural textiles, and sustainable home objects from Gujarat.', 'disclosure' => 'Sponsored Brand Feature', 'logo' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=400&q=80'],
            ['city' => 'surat', 'name' => 'Surat Silk & Zari House', 'url' => 'https://cityicons.in/surat', 'desc' => 'Fifth-generation bridal brocade house partnering on artisan welfare storytelling.', 'disclosure' => 'Commercial Collaboration · Paid Content', 'logo' => 'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?w=400&q=80'],
            ['city' => 'jaipur', 'name' => 'Amer Courtyard Hospitality', 'url' => 'https://cityicons.in/jaipur', 'desc' => 'Heritage sandstone boutique residences supporting Jaipur cultural salons.', 'disclosure' => 'Paid Partnership · Jaipur Edition', 'logo' => 'https://images.unsplash.com/photo-1599661046289-e31897846e41?w=400&q=80'],
        ];

        foreach ($brandsData as $idx => $b) {
            $cityId = $cities[$b['city']]->id ?? null;
            Brand::updateOrCreate(
                ['slug' => Str::slug($b['name'])],
                [
                    'city_id' => $cityId,
                    'name' => $b['name'],
                    'logo_image' => $b['logo'],
                    'website_url' => $b['url'],
                    'description' => $b['desc'],
                    'disclosure_text' => $b['disclosure'],
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => $idx + 1,
                ]
            );
        }

        // ── 6. Magazine Editions Across Cities (With Multi-Page PDFs) ──
        $editions = [
            ['city' => 'bhavnagar', 'issue' => 1, 'pdf' => '/samples/magazine/bhavnagar-issue-1.pdf', 'title' => 'Bhavnagar Issue 01 — The Heritage & Coastline Volume', 'cover' => '/samples/magazine/bhavnagar-issue-1-cover.jpg', 'date' => '2026-11-01', 'desc' => 'Inaugural flagship print and digital monograph profiling maritime engineers, Bandhani weavers, and architectural custodians.'],
            ['city' => 'bhavnagar', 'issue' => 2, 'pdf' => '/samples/magazine/bhavnagar-issue-2.pdf', 'title' => 'Bhavnagar Issue 02 — Makers & Future Entrepreneurs', 'cover' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=1000&q=85', 'date' => '2026-12-01', 'desc' => 'Second archival edition spotlighting next-generation Agritech, ecology, and civic storytelling leaders.'],
            ['city' => 'mumbai', 'issue' => 1, 'pdf' => '/samples/magazine/mumbai-issue-1.pdf', 'title' => 'Mumbai Issue 01 — Art Deco & Studio Culture', 'cover' => 'https://images.unsplash.com/photo-1529253355930-ddbe423a2ac7?w=1000&q=85', 'date' => '2026-11-15', 'desc' => 'Documenting architects, printmakers, and civic pioneers reshaping South Mumbai neighborhoods.'],
            ['city' => 'ahmedabad', 'issue' => 1, 'pdf' => '/samples/magazine/ahmedabad-issue-1.pdf', 'title' => 'Ahmedabad Issue 01 — Brick, Pols & Modernism', 'cover' => 'https://images.unsplash.com/photo-1598511757337-fe2cafc31ba0?w=1000&q=85', 'date' => '2026-11-20', 'desc' => 'Exploring Ahmedabad’s UNESCO heritage cores alongside its global architectural landmarks.'],
            ['city' => 'surat', 'issue' => 1, 'pdf' => '/samples/magazine/surat-issue-1.pdf', 'title' => 'Surat Issue 01 — Looms, Zari & Diamond Craft', 'cover' => 'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?w=1000&q=85', 'date' => '2026-11-25', 'desc' => 'Inside Surat’s historic weaver colonies and sustainability innovators.'],
            ['city' => 'jaipur', 'issue' => 1, 'pdf' => '/samples/magazine/jaipur-issue-1.pdf', 'title' => 'Jaipur Issue 01 — Indigo, Stone & Royal Craft', 'cover' => '/samples/magazine/jaipur-issue-1-cover.jpg', 'date' => '2026-11-28', 'desc' => 'Celebrating Rajasthan’s natural dye artisans, jewellers, and boutique courtyard curators.'],
        ];

        foreach ($editions as $ed) {
            $cityId = $cities[$ed['city']]->id ?? null;
            if (!$cityId) {
                continue;
            }
            MagazineEdition::updateOrCreate(
                ['city_id' => $cityId, 'issue_number' => $ed['issue']],
                [
                    'title' => $ed['title'],
                    'cover_image' => $ed['cover'],
                    'pdf_path' => $ed['pdf'],
                    'page_count' => 6,
                    'description' => $ed['desc'],
                    'published_date' => $ed['date'],
                    'is_active' => true,
                ]
            );
        }

        // ── 7. Nominations Across All Statuses ───────────────────────────
        $nominationsData = [
            [
                'nominee_name' => 'Dr. Rajeshwari Kulkarni',
                'nominee_city' => 'Mumbai',
                'nominee_profession' => 'Marine Biodiversity Educator',
                'category' => 'Social Impact',
                'nominee_description' => 'Founded weekend intertidal walks educating over 8,000 students along Worli and Haji Ali reefs.',
                'nominator_name' => 'Aditi Deshpande',
                'nominator_email' => 'aditi.d@example.org',
                'nominator_phone' => '+91 98201 11223',
                'relationship_to_nominee' => 'Community Volunteer',
                'status' => 'pending',
                'admin_notes' => 'Scheduled for Mumbai editorial desk verification.',
            ],
            [
                'nominee_name' => 'Harshad Patel',
                'nominee_city' => 'Bhavnagar',
                'nominee_profession' => 'Solar Water Desalination Engineer',
                'category' => 'Tech & Startups',
                'nominee_description' => 'Built low-cost solar clean water kiosks serving 14 coastal villages near Bhavnagar.',
                'nominator_name' => 'Krunal Dave',
                'nominator_email' => 'krunal.dave@example.org',
                'nominator_phone' => '+91 98981 44556',
                'relationship_to_nominee' => 'Project Collaborator',
                'status' => 'reviewed',
                'admin_notes' => 'Documentation verified; interviewing village panchayat partners next week.',
            ],
            [
                'nominee_name' => 'Farida Merchant',
                'nominee_city' => 'Ahmedabad',
                'nominee_profession' => 'Heritage Textile Conservator',
                'category' => 'Culture',
                'nominee_description' => 'Dedicated 25 years to restoring antique Patola and Rogan textiles across Gujarat museum collections.',
                'nominator_name' => 'Sonal Shah',
                'nominator_email' => 'sonal.shah@example.org',
                'nominator_phone' => '+91 99090 77889',
                'relationship_to_nominee' => 'Curator Peer',
                'status' => 'approved',
                'admin_notes' => 'Approved by editorial board for Issue 02 Icons selection.',
            ],
            [
                'nominee_name' => 'Pranav Joshi',
                'nominee_city' => 'Surat',
                'nominee_profession' => 'Acoustic Hindustani Flautist',
                'category' => 'Art',
                'nominee_description' => 'Reviving sunrise baithaks in public parks across Surat and Navsari.',
                'nominator_name' => 'Meera Vyas',
                'nominator_email' => 'meera.vyas@example.org',
                'nominator_phone' => '+91 97123 33445',
                'relationship_to_nominee' => 'Arts Patron',
                'status' => 'pending',
                'admin_notes' => null,
            ],
            [
                'nominee_name' => 'Commercial Promo Submission Sample',
                'nominee_city' => 'Delhi',
                'nominee_profession' => 'Luxury Brand Agency',
                'category' => 'Business',
                'nominee_description' => 'Promotional campaign inquiry submitted via nomination form instead of commercial desk.',
                'nominator_name' => 'Marketing Team',
                'nominator_email' => 'promo@example.org',
                'nominator_phone' => null,
                'relationship_to_nominee' => 'PR Agency',
                'status' => 'rejected',
                'admin_notes' => 'Declined under strict non-commercial editorial independence policy; redirected to advertise@cityicons.in.',
            ],
        ];

        foreach ($nominationsData as $n) {
            $slug = Str::slug($n['nominee_name']);
            Nomination::updateOrCreate(
                ['nominee_name' => $n['nominee_name'], 'nominator_email' => $n['nominator_email']],
                [
                    'nominee_city' => $n['nominee_city'],
                    'nominee_profession' => $n['nominee_profession'],
                    'nominee_category_id' => $cats[$n['category']] ?? null,
                    'nominee_description' => $n['nominee_description'],
                    'nominee_social_instagram' => '@' . str_replace('-', '_', $slug),
                    'nominee_social_linkedin' => 'https://linkedin.com/in/' . $slug,
                    'nominee_website' => 'https://cityicons.in/nominate',
                    'nominator_name' => $n['nominator_name'],
                    'nominator_phone' => $n['nominator_phone'],
                    'relationship_to_nominee' => $n['relationship_to_nominee'],
                    'status' => $n['status'],
                    'admin_notes' => $n['admin_notes'],
                    'consent_accuracy' => true,
                    'consent_sharing' => true,
                    'consent_editorial' => true,
                    'consent_no_payment' => true,
                    'consent_terms' => true,
                    'submitted_at' => now()->subDays(rand(1, 10)),
                ]
            );
        }

        // ── 8. Newsletter Subscribers Across Cities & Sources ───────────
        $subscribersData = [
            ['email' => 'reader.india@example.com', 'name' => 'Aarav Kulkarni', 'city' => null, 'source' => 'homepage', 'active' => true],
            ['email' => 'reader.bhavnagar@example.com', 'name' => 'Hinal Pandya', 'city' => 'bhavnagar', 'source' => 'footer', 'active' => true],
            ['email' => 'reader.mumbai@example.com', 'name' => 'Rohan Shetty', 'city' => 'mumbai', 'source' => 'article', 'active' => true],
            ['email' => 'reader.ahmedabad@example.com', 'name' => 'Krina Parikh', 'city' => 'ahmedabad', 'source' => 'homepage', 'active' => true],
            ['email' => 'reader.surat@example.com', 'name' => 'Nikhil Desai', 'city' => 'surat', 'source' => 'nominate', 'active' => true],
            ['email' => 'reader.delhi@example.com', 'name' => 'Tanya Sethi', 'city' => 'delhi', 'source' => 'other', 'active' => true],
            ['email' => 'archived.reader@example.com', 'name' => 'Former Subscriber', 'city' => 'bhavnagar', 'source' => 'footer', 'active' => false],
        ];

        foreach ($subscribersData as $s) {
            Subscriber::updateOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'city_id' => $s['city'] ? ($cities[$s['city']]->id ?? null) : null,
                    'source' => $s['source'],
                    'is_active' => $s['active'],
                    'unsubscribe_token' => hash('sha256', $s['email']),
                    'subscribed_at' => now()->subDays(rand(2, 20)),
                    'unsubscribed_at' => $s['active'] ? null : now()->subDay(),
                ]
            );
        }

        // ── 9. Dynamic Custom Pages ──────────────────────────────────────
        $customPages = [
            [
                'title' => 'Heritage & Craft Archive',
                'slug' => 'heritage-archive',
                'subtitle' => 'Long-form reporting on India’s living handloom traditions, historic architecture, and craft guilds.',
                'scope' => 'national',
                'city_id' => null,
                'content_type' => 'articles_category',
                'category_id' => $cats['Culture'] ?? null,
                'target_city_ids' => null,
                'person_type' => null,
                'hero_image' => 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=1400&q=80',
                'body' => '<p>Curated essays and field research from craft centers across Gujarat, Rajasthan, West Bengal, and Maharashtra.</p>',
                'items_limit' => 12,
            ],
            [
                'title' => 'Changemakers Spotlight',
                'slug' => 'changemakers-spotlight',
                'subtitle' => 'Documenting verified civic leaders, pioneers, and rising innovators shaping India’s cities.',
                'scope' => 'all',
                'city_id' => null,
                'content_type' => 'people_directory',
                'category_id' => null,
                'target_city_ids' => null,
                'person_type' => 'all',
                'hero_image' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?w=1400&q=80',
                'body' => '<p>Independent directory profiles selected solely on demonstrable contribution and community trust.</p>',
                'items_limit' => 12,
            ],
        ];

        if (isset($cities['bhavnagar'])) {
            $customPages[] = [
                'title' => 'Bhavnagar Coastal & Architecture Guide',
                'slug' => 'bhavnagar-guide',
                'subtitle' => 'A curated reader itinerary from Nilambag Palace and Barton Library to Velavadar Blackbuck grasslands.',
                'scope' => 'city',
                'city_id' => $cities['bhavnagar']->id,
                'content_type' => 'articles_city',
                'category_id' => null,
                'target_city_ids' => [$cities['bhavnagar']->id],
                'person_type' => null,
                'hero_image' => '/samples/magazine/bhavnagar-issue-1-cover.jpg',
                'body' => '<p>Verified landmarks, food streets, and cultural institutions documented by our Bhavnagar bureau.</p>',
                'items_limit' => 12,
            ];
        }

        foreach ($customPages as $cp) {
            CustomPage::updateOrCreate(
                ['slug' => $cp['slug']],
                array_merge($cp, ['is_active' => true])
            );
        }
    }
}
