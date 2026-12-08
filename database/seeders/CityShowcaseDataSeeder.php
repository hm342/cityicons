<?php

namespace Database\Seeders;

use App\Models\AdBanner;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\MagazineEdition;
use App\Models\MediaKit;
use App\Models\Nomination;
use App\Models\Person;
use App\Models\Subscriber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CityShowcaseDataSeeder extends Seeder
{
    public function run(): void
    {
        $photos = [
            'clocktower' => '/images/curated/heritage-clocktower.jpg',
            'courtyard'  => '/images/curated/palace-courtyard.jpg',
            'archway'    => '/images/curated/brick-archway.jpg',
            'handloom'   => '/images/curated/zari-handloom.jpg',
            'lantern'    => '/images/curated/brass-lantern.jpg',
            'portrait'   => '/images/curated/editorial-portrait.jpg',
            'book'       => '/images/curated/open-book-spread.jpg',
        ];
        $pdfPath = '/docs/cityicons-edition.pdf';

        DB::transaction(function () use ($photos, $pdfPath): void {
            // Ensure core cities exist
            $bhavnagar = City::firstOrCreate(
                ['slug' => 'bhavnagar'],
                ['name' => 'Bhavnagar', 'state' => 'Gujarat', 'tagline' => 'Where Grace Meets Legacy', 'accent_color' => '#B51622', 'is_active' => true, 'show_in_nav' => true, 'show_on_home' => true, 'home_layout' => 'grid', 'is_flagship' => true, 'sort_order' => 1]
            );
            $ahmedabad = City::firstOrCreate(
                ['slug' => 'ahmedabad'],
                ['name' => 'Ahmedabad', 'state' => 'Gujarat', 'tagline' => 'Architecture, Craft & Living Pols', 'accent_color' => '#B51622', 'is_active' => true, 'show_in_nav' => true, 'show_on_home' => true, 'home_layout' => 'grid', 'is_flagship' => false, 'sort_order' => 4]
            );

            $bhavnagar->update(['hero_image' => $photos['courtyard'], 'show_on_home' => true, 'show_in_nav' => true]);
            $ahmedabad->update(['hero_image' => $photos['archway'], 'show_on_home' => true, 'show_in_nav' => true]);

            // Ensure categories exist
            $catSlugs = [
                'living-culture' => 'Living Culture',
                'fashion' => 'Fashion',
                'beauty' => 'Beauty',
                'architecture' => 'Architecture',
                'design-architecture' => 'Design & Architecture',
                'culture' => 'Culture',
                'weddings' => 'Weddings',
                'food' => 'Food',
                'art' => 'Art',
                'places' => 'Places',
                'business' => 'Business',
                'events' => 'Events',
            ];
            $catMap = [];
            foreach ($catSlugs as $slug => $name) {
                $cat = Category::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'type' => 'article',
                        'is_active' => true,
                        'show_in_menu' => in_array($slug, ['living-culture', 'fashion', 'beauty'], true),
                    ]
                );
                $catMap[$slug] = $cat->id;
            }
            $catId = fn (string $slug): int => $catMap[$slug] ?? reset($catMap);

            // Normalize any existing /storage/curated or legacy storage PDFs to git-tracked /images/curated + /docs/
            $photoList = array_values($photos);
            foreach (City::orderBy('id')->get()->values() as $idx => $c) {
                if (!$c->hero_image || str_contains((string) $c->hero_image, 'unsplash.com') || str_contains((string) $c->hero_image, '/storage/')) {
                    $c->update(['hero_image' => $photoList[$idx % count($photoList)]]);
                }
            }
            foreach (MediaKit::orderBy('id')->get()->values() as $idx => $kit) {
                $kit->update([
                    'cover_image' => $idx === 0 ? $photos['clocktower'] : $photoList[$idx % count($photoList)],
                    'pdf_path' => $pdfPath,
                ]);
            }
            foreach (MagazineEdition::orderBy('id')->get()->values() as $idx => $mag) {
                $mag->update([
                    'cover_image' => $idx === 0 ? $photos['book'] : $photoList[$idx % count($photoList)],
                    'pdf_path' => $pdfPath,
                ]);
            }

            // Helper to seed complete editorial stack for a target city
            $seedCityContent = function (City $city, array $cfg) use ($catId, $pdfPath): void {
                $seededArticles = [];

                // A. Articles (7 rich stories covering hero, editorial, in-city, and category hubs)
                foreach ($cfg['articles'] as $i => $a) {
                    $catIds = array_map($catId, $a['cats']);
                    $slug = Str::slug($city->slug . '-' . $a['title']);
                    $article = Article::updateOrCreate(
                        ['slug' => $slug],
                        [
                            'title' => $a['title'],
                            'excerpt' => $a['excerpt'],
                            'body' => '<p>' . e($a['excerpt']) . '</p><p>In ' . e($city->name) . ', studios, craftsmen, and civic stewards continue to anchor architectural memory and contemporary craft. From quiet limestone courtyards to independent ateliers, CityIcons documents stories shaped with patience.</p><blockquote><p>"A city stays memorable through the care of the people who build inside it."</p></blockquote><p>Our ' . e($city->name) . ' desk interviewed practitioners, historians, and families contributing across neighbourhoods.</p>',
                            'author_name' => $a['author'],
                            'city_id' => $city->id,
                            'category_id' => $catIds[0],
                            'cover_image' => $a['image'],
                            'type' => $a['type'],
                            'section' => 'general',
                            'status' => 'published',
                            'is_cover' => (bool) ($a['cover'] ?? false),
                            'is_featured' => (bool) ($a['featured'] ?? false),
                            'read_time' => (4 + ($i % 5)) . ' min read',
                            'published_at' => now()->subHours(($i + 1) * 6),
                        ]
                    );
                    $article->categories()->sync($catIds);
                    $seededArticles[] = $article;
                }

                // B. Icons & Rising People (5 Icons + 5 Rising for staggered mosaic on city page)
                foreach ($cfg['people'] as $i => $p) {
                    $catIds = array_map($catId, $p['cats']);
                    $slug = Str::slug($city->slug . '-' . $p['name']);
                    $person = Person::updateOrCreate(
                        ['slug' => $slug],
                        [
                            'name' => $p['name'],
                            'type' => $p['type'],
                            'profession' => $p['profession'],
                            'tagline' => $p['tagline'],
                            'bio' => '<p>' . e($p['name']) . ' is a respected ' . e($p['profession']) . ' in ' . e($city->name) . ', celebrated for ' . e($p['known']) . '.</p>',
                            'city_id' => $city->id,
                            'category_id' => $catIds[0],
                            'cover_image' => $p['image'],
                            'portrait_image' => $p['image'],
                            'factsheet' => [
                                ['label' => 'Profession', 'value' => $p['profession']],
                                ['label' => 'City', 'value' => $city->name],
                                ['label' => 'Known For', 'value' => $p['known']],
                                ['label' => 'Recognition', 'value' => $p['award']],
                            ],
                            'status' => 'published',
                            'is_featured' => true,
                            'year' => 2026,
                            'edition_number' => $i + 1,
                            'sort_order' => $i + 1,
                        ]
                    );
                    $person->categories()->sync($catIds);
                }

                // C. Magazine Editions (3 editions per city for full 3-book shelf rack)
                foreach ($cfg['magazines'] as $i => $m) {
                    MagazineEdition::updateOrCreate(
                        ['city_id' => $city->id, 'issue_number' => $m['issue']],
                        [
                            'category_id' => $catId($m['cat']),
                            'title' => $m['title'],
                            'cover_image' => $m['cover'],
                            'pdf_path' => $pdfPath,
                            'page_count' => 24 + ($i * 4),
                            'description' => $m['desc'],
                            'published_date' => now()->subMonths($i)->format('Y-m-d'),
                            'is_active' => true,
                        ]
                    );
                }

                // D. City Advertisements (2 Paid Article + 1 Advertise With Us)
                foreach ($cfg['ads'] as $i => $ad) {
                    $linkedArticle = ($ad['ad_type'] === 'article' && isset($seededArticles[$i])) ? $seededArticles[$i] : null;
                    AdBanner::updateOrCreate(
                        ['city_id' => $city->id, 'brand_name' => $ad['brand']],
                        [
                            'ad_type' => $ad['ad_type'],
                            'article_id' => $linkedArticle?->id,
                            'caption' => $ad['caption'],
                            'cta_label' => $ad['ad_type'] === 'article' ? 'Read Story' : 'Advertise With Us',
                            'image_one' => $ad['img1'],
                            'image_two' => $ad['img2'],
                            'target_url' => $linkedArticle ? ('/article/' . $linkedArticle->id) : ('/' . $city->slug . '/advertise'),
                            'placement' => 'all',
                            'is_active' => true,
                        ]
                    );
                }

                // E. City Media Kits
                foreach ($cfg['kits'] as $i => $k) {
                    MediaKit::updateOrCreate(
                        ['city_id' => $city->id, 'title' => $k['title']],
                        [
                            'description' => $k['desc'],
                            'button_label' => 'Download Now',
                            'cover_image' => $k['cover'],
                            'pdf_path' => $pdfPath,
                            'sort_order' => 10 + $i,
                            'is_active' => true,
                        ]
                    );
                }

                // F. City Nominations, Inquiries & Subscribers
                foreach ($cfg['nominations'] as $n) {
                    Nomination::firstOrCreate(
                        ['nominee_name' => $n['name'], 'nominee_city' => $city->name],
                        [
                            'nominee_profession' => $n['profession'],
                            'nominee_category_id' => $catId($n['cat']),
                            'nominee_description' => 'Nominated for sustained craft, mentorship, and public impact across ' . $city->name . '.',
                            'nominator_name' => $n['nominator'],
                            'nominator_email' => $n['email'],
                            'nominator_phone' => '+91 98250 11223',
                            'relationship_to_nominee' => 'Community Member',
                            'status' => $n['status'],
                            'consent_accuracy' => true,
                            'consent_sharing' => true,
                            'consent_editorial' => true,
                            'consent_no_payment' => true,
                            'consent_terms' => true,
                            'submitted_at' => now()->subDays(2),
                        ]
                    );
                }

                foreach ($cfg['inquiries'] as $inq) {
                    Inquiry::firstOrCreate(
                        ['email' => $inq['email'], 'city_id' => $city->id],
                        [
                            'type' => $inq['type'],
                            'first_name' => $inq['first'],
                            'last_name' => $inq['last'],
                            'company' => $inq['company'],
                            'job_title' => $inq['type'] === 'advertise' ? 'Marketing Lead' : 'Contributor',
                            'country_or_city' => $city->name,
                            'topic' => $inq['topic'],
                            'message' => $inq['message'],
                            'opt_in_updates' => true,
                            'status' => $inq['status'],
                        ]
                    );
                }

                foreach ($cfg['subscribers'] as $sub) {
                    Subscriber::firstOrCreate(
                        ['email' => $sub['email']],
                        [
                            'city_id' => $city->id,
                            'name' => $sub['name'],
                            'source' => 'city-page',
                            'is_active' => true,
                            'unsubscribe_token' => Str::random(40),
                            'subscribed_at' => now()->subDays(3),
                        ]
                    );
                }
            };

            // 1. BHAVNAGAR SHOWCASE DATA
            $seedCityContent($bhavnagar, [
                'articles' => [
                    ['title' => 'Clocktowers & Carved Courtyards of Old Bhavnagar', 'excerpt' => 'Walking through Barton Library lane and limestone verandahs shaped over two centuries.', 'cats' => ['living-culture', 'architecture'], 'type' => 'article', 'cover' => true, 'featured' => true, 'author' => 'Ananya Parekh', 'image' => $photos['clocktower']],
                    ['title' => 'Nilambagh’s Stone Colonnades in Winter Morning Light', 'excerpt' => 'Quiet architectural conversations between arched sandstone verandas and landscaped palace gardens.', 'cats' => ['architecture', 'places', 'living-culture'], 'type' => 'article', 'featured' => true, 'author' => 'Harshvardhan Gohil', 'image' => $photos['courtyard']],
                    ['title' => 'Brass Craft & Heritage Lanterns of Darbargadh', 'excerpt' => 'How Saurashtra metalworkers hand-pierce geometric brass lamps for residences and boutique hotels.', 'cats' => ['art', 'design-architecture'], 'type' => 'story', 'featured' => true, 'author' => 'Kiran Vyas', 'image' => $photos['lantern']],
                    ['title' => 'Patola & Handloom Silk Chronicles in Saurashtra Weddings', 'excerpt' => 'Families in Bhavnagar preserve antique double-ikat weaves alongside contemporary bridal styling.', 'cats' => ['fashion', 'weddings'], 'type' => 'story', 'author' => 'Meera Bhatt', 'image' => $photos['handloom']],
                    ['title' => 'Brick Courtyards & Quiet Libraries of Vidyanagar', 'excerpt' => 'Modern Gujarati architecture balancing passive cooling arches with tactile terracotta brickwork.', 'cats' => ['design-architecture', 'places'], 'type' => 'in-city', 'author' => 'Devansh Trivedi', 'image' => $photos['archway']],
                    ['title' => 'Evening Poetry Readings & Tea Rooms Near Takhteshwar', 'excerpt' => 'A weekly circle of poets, printmakers, and classical musicians gathering beneath Takhteshwar Hill.', 'cats' => ['culture', 'events', 'living-culture'], 'type' => 'in-city', 'author' => 'Nandini Mehta', 'image' => $photos['book']],
                    ['title' => 'Botanical Hair Oils & Slow Beauty Rituals of Bhavnagar', 'excerpt' => 'Small-batch herbalists reviving sesame, hibiscus, and coastal botanicals in ceramic jars.', 'cats' => ['beauty', 'living-culture'], 'type' => 'the-list', 'author' => 'Rhea Jadeja', 'image' => $photos['portrait']],
                ],
                'people' => [
                    ['name' => 'Rajkumari Nandini Gohil', 'type' => 'icon', 'profession' => 'Heritage Conservator', 'tagline' => 'Preserving palace archives, murals, and Saurashtra decorative arts.', 'cats' => ['living-culture', 'culture'], 'known' => 'Palace Archive Restoration', 'award' => 'Saurashtra Heritage Honour', 'image' => $photos['portrait']],
                    ['name' => 'Architect Jaydev Parekh', 'type' => 'icon', 'profession' => 'Principal Conservation Architect', 'tagline' => 'Restoring historic limestone townhomes with natural lime plaster.', 'cats' => ['architecture', 'design-architecture'], 'known' => 'Lime Plaster Civic Conservation', 'award' => 'Gujarat Architecture Medal', 'image' => $photos['courtyard']],
                    ['name' => 'Ustad Idris Khan', 'type' => 'icon', 'profession' => 'Classical Music Patron', 'tagline' => 'Mentoring three generations of acoustic sitar and sarangi learners.', 'cats' => ['culture', 'events'], 'known' => 'Darbargadh Chamber Evenings', 'award' => 'State Sangeet Citation', 'image' => $photos['clocktower']],
                    ['name' => 'Dr. Vasudha Oza', 'type' => 'icon', 'profession' => 'Historian & Archivist', 'tagline' => 'Digitizing 19th-century Gujarati manuscripts and coastal maritime records.', 'cats' => ['culture', 'living-culture'], 'known' => 'Barton Manuscript Catalogue', 'award' => 'Archival Excellence Fellowship', 'image' => $photos['book']],
                    ['name' => 'Maheshbhai Kansara', 'type' => 'icon', 'profession' => 'Master Brass Artisan', 'tagline' => 'Crafting hand-hammered architectural brass lamps and vessels.', 'cats' => ['art', 'design-architecture'], 'known' => 'Chased Brass Lanterns', 'award' => 'Master Artisan Citation', 'image' => $photos['lantern']],
                    ['name' => 'Priyal Doshi', 'type' => 'rising', 'profession' => 'Botanical Skincare Founder', 'tagline' => 'Cold-pressed skincare formulations inspired by Saurashtra flora.', 'cats' => ['beauty', 'business'], 'known' => 'Slow Botanical Formulations', 'award' => 'Rising Founder 2026', 'image' => $photos['portrait']],
                    ['name' => 'Karanvir Jadeja', 'type' => 'rising', 'profession' => 'Terracotta Space Designer', 'tagline' => 'Building shaded community pavilions from kiln-fired local brick.', 'cats' => ['architecture', 'art'], 'known' => 'Vaulted Brick Pavilions', 'award' => 'Young Spatial Award', 'image' => $photos['archway']],
                    ['name' => 'Sanika Mehta', 'type' => 'rising', 'profession' => 'Handloom Bridal Stylist', 'tagline' => 'Pairing antique Tangaliya weaves with minimalist contemporary tailoring.', 'cats' => ['fashion', 'weddings'], 'known' => 'Tangaliya Bridal Revival', 'award' => 'Craft Futures Honouree', 'image' => $photos['handloom']],
                    ['name' => 'Pratik Vaghela', 'type' => 'rising', 'profession' => 'Independent Documentary Filmmaker', 'tagline' => 'Filming slow portraits of Gujarat’s disappearing shipwrights and weavers.', 'cats' => ['culture', 'art'], 'known' => 'Coastal Craft Cinema', 'award' => 'Indie Doc Selection', 'image' => $photos['clocktower']],
                    ['name' => 'Nidhi Shah', 'type' => 'rising', 'profession' => 'Neighborhood Book Cafe Curator', 'tagline' => 'Hosting weekly Gujarati literature clubs and independent zine fairs.', 'cats' => ['food', 'living-culture'], 'known' => 'Reading Salons & Zines', 'award' => 'Civic Community Spark', 'image' => $photos['book']],
                ],
                'magazines' => [
                    ['issue' => 101, 'title' => 'Bhavnagar Collectors Issue 01', 'cat' => 'living-culture', 'cover' => $photos['book'], 'desc' => 'The inaugural print chronicle of Bhavnagar architecture, brass craft, and coastal heritage.'],
                    ['issue' => 102, 'title' => 'Bhavnagar Living Heritage Special', 'cat' => 'architecture', 'cover' => $photos['courtyard'], 'desc' => 'Special monsoon edition documenting historic havelis, palace libraries, and stone colonnades.'],
                    ['issue' => 103, 'title' => 'Bhavnagar Craft & Weddings Folio', 'cat' => 'fashion', 'cover' => $photos['handloom'], 'desc' => 'Celebratory winter print volume showcasing Tangaliya looms, brassware, and courtyard weddings.'],
                ],
                'ads' => [
                    ['ad_type' => 'article', 'brand' => 'Sponsored: Old Bhavnagar Heritage Walk', 'caption' => 'Explore curated weekend architectural trails across Barton Library & Nilambagh.', 'img1' => $photos['clocktower'], 'img2' => $photos['courtyard']],
                    ['ad_type' => 'article', 'brand' => 'Sponsored: Darbargadh Artisan Showcase', 'caption' => 'Meet third-generation brass and textile ateliers preserving Saurashtra craft.', 'img1' => $photos['lantern'], 'img2' => $photos['handloom']],
                    ['ad_type' => 'advertise', 'brand' => 'Partner With Bhavnagar Icons 2026', 'caption' => 'Feature your heritage hospitality, atelier, or residential landmark in Bhavnagar Print.', 'img1' => $photos['archway'], 'img2' => $photos['book']],
                ],
                'kits' => [
                    ['title' => '2026 Bhavnagar Print & Hospitality Media Kit', 'desc' => 'Audience reach, boutique property sponsorships, and quarterly print specifications for Bhavnagar.', 'cover' => $photos['courtyard']],
                    ['title' => '2026 Saurashtra Luxury Weddings Rate Card', 'desc' => 'Bespoke editorial integrations for royal venues, jewellers, and bridal ateliers in Bhavnagar.', 'cover' => $photos['handloom']],
                ],
                'nominations' => [
                    ['name' => 'Jhanvi Parmar', 'profession' => 'Tangaliya Loom Archivist', 'cat' => 'fashion', 'nominator' => 'Rohan Trivedi', 'email' => 'rohan.bhv@example.in', 'status' => 'pending'],
                    ['name' => 'Dr. Siddharth Kothari', 'profession' => 'Public Health Historian', 'cat' => 'living-culture', 'nominator' => 'Meera Pandya', 'email' => 'meera.bhv@example.in', 'status' => 'reviewed'],
                    ['name' => 'Bhavik Chudasama', 'profession' => 'Brick Vault Artisan', 'cat' => 'architecture', 'nominator' => 'Dev Parekh', 'email' => 'dev.bhv@example.in', 'status' => 'approved'],
                ],
                'inquiries' => [
                    ['type' => 'advertise', 'first' => 'Vikram', 'last' => 'Gohil', 'email' => 'partners@nilambagh-bhv.example.in', 'company' => 'Nilambagh Heritage Stay', 'topic' => 'Bhavnagar Issue 02 Spread', 'message' => 'Requesting full-page print placement rates and winter editorial calendar for Bhavnagar.', 'status' => 'new'],
                    ['type' => 'contact', 'first' => 'Aarti', 'last' => 'Desai', 'email' => 'aarti.bhv@example.in', 'company' => null, 'topic' => 'Barton Library Feature Lead', 'message' => 'Sharing archival photographs of Bhavnagar civic landmarks from 1954.', 'status' => 'in_review'],
                    ['type' => 'advertise', 'first' => 'Kunal', 'last' => 'Mehta', 'email' => 'studio@kansa-bhv.example.in', 'company' => 'Kansa Craft Atelier', 'topic' => 'Bhavnagar Media Kit Inquiry', 'message' => 'Interested in sponsored studio profile in the Craft & Architecture section.', 'status' => 'replied'],
                ],
                'subscribers' => [
                    ['name' => 'Bhavna Trivedi', 'email' => 'bhavna.trivedi@example.in'],
                    ['name' => 'Yashraj Gohil', 'email' => 'yashraj.gohil@example.in'],
                    ['name' => 'Krupa Pandya', 'email' => 'krupa.pandya@example.in'],
                ],
            ]);

            // 2. AHMEDABAD SHOWCASE DATA
            $seedCityContent($ahmedabad, [
                'articles' => [
                    ['title' => 'Brick Vaults & Shaded Courtyards Along the Sabarmati', 'excerpt' => 'Contemporary Ahmedabad architects turn expose brick and quiet water channels into meditative public studios.', 'cats' => ['architecture', 'design-architecture'], 'type' => 'article', 'cover' => true, 'featured' => true, 'author' => 'Devansh Trivedi', 'image' => $photos['archway']],
                    ['title' => 'Inside Ahmedabad’s 300-Year-Old Carved Pol Townhouses', 'excerpt' => 'Timber facades, bird-feeder chabutros, and multi-generational courtyard stewardship in the Walled City.', 'cats' => ['living-culture', 'places'], 'type' => 'article', 'featured' => true, 'author' => 'Pallavi Vakil', 'image' => $photos['clocktower']],
                    ['title' => 'Patola & Mata ni Pachhedi Guilds Preserving Sacred Pigments', 'excerpt' => 'Artisan workshops across Ahmedabad blend alum-mordanted cottons with architectural textile installations.', 'cats' => ['fashion', 'art', 'living-culture'], 'type' => 'story', 'featured' => true, 'author' => 'Suhani Lalbhai', 'image' => $photos['handloom']],
                    ['title' => 'Independent Art Publishing & Print Rooms in Navrangpura', 'excerpt' => 'Monograph binders, risograph zines, and quiet reading rooms shaping Ahmedabad’s visual culture.', 'cats' => ['culture', 'art'], 'type' => 'story', 'author' => 'Rishabh Patel', 'image' => $photos['book']],
                    ['title' => 'Candlelit Pol Courtyards for Intimate Winter Weddings', 'excerpt' => 'Bridal families choose restored heritage residences, hand-beaten brass lamps, and classical shehnai ensembles.', 'cats' => ['weddings', 'fashion'], 'type' => 'in-city', 'author' => 'Diya Choksi', 'image' => $photos['lantern']],
                    ['title' => 'Ayurvedic Rose & Vetiver Apothecary Studios of Satellite', 'excerpt' => 'Small-batch skincare ateliers formulating gentle desert-climate botanicals in amber glass.', 'cats' => ['beauty', 'living-culture'], 'type' => 'in-city', 'author' => 'Naina Amin', 'image' => $photos['portrait']],
                    ['title' => 'Heritage Gardens & Morning Heritage Tea Houses Across Sindhu Bhavan', 'excerpt' => 'Architectural sanctuaries where terracotta planters and slow regional kitchens welcome dawn visitors.', 'cats' => ['food', 'places'], 'type' => 'the-list', 'author' => 'Aarav Gandhi', 'image' => $photos['courtyard']],
                ],
                'people' => [
                    ['name' => 'Architect Bimal Vastu', 'type' => 'icon', 'profession' => 'Brick & Climate Architect', 'tagline' => 'Designing passive-cooled institutions rooted in Sabarmati brick traditions.', 'cats' => ['architecture', 'design-architecture'], 'known' => 'Exposed Brick Pavilions', 'award' => 'National Spatial Laureate', 'image' => $photos['archway']],
                    ['name' => 'Gira Sarabhai Curator Trust', 'type' => 'icon', 'profession' => 'Textile Museum Director', 'tagline' => 'Stewarding rare Patola weaves and historical dye recipes in Ahmedabad.', 'cats' => ['fashion', 'culture'], 'known' => 'Weavers Textile Archive', 'award' => 'Museum Stewardship Citation', 'image' => $photos['handloom']],
                    ['name' => 'Dr. Sneha Zaveri', 'type' => 'icon', 'profession' => 'Walled City Conservationist', 'tagline' => 'Leading Pol restoration grants and UNESCO heritage documentation walks.', 'cats' => ['living-culture', 'architecture'], 'known' => 'Pol Heritage Restoration', 'award' => 'Civic Conservation Medal', 'image' => $photos['clocktower']],
                    ['name' => 'Maitreyi Dave', 'type' => 'icon', 'profession' => 'Ceramicist & Sculptor', 'tagline' => 'Throwing stoneware architectural vessels inspired by stepwell geometries.', 'cats' => ['art', 'design-architecture'], 'known' => 'Stepwell Stoneware Series', 'award' => 'National Craft Biennale', 'image' => $photos['courtyard']],
                    ['name' => 'Farooq Kagzi', 'type' => 'icon', 'profession' => 'Handmade Paper & Bookbinder', 'tagline' => 'Continuing five centuries of cotton-rag papermaking beside Sabarmati.', 'cats' => ['culture', 'art'], 'known' => 'Kagzi Cotton Rag Mills', 'award' => 'Living Craft Honour', 'image' => $photos['book']],
                    ['name' => 'Kavya Desai', 'type' => 'rising', 'profession' => 'Botanical Perfumer & Formulator', 'tagline' => 'Distilling vetiver, mogra, and neem oils for quiet desert skincare.', 'cats' => ['beauty', 'business'], 'known' => 'Vana Botanical Studio', 'award' => 'Clean Beauty Honouree', 'image' => $photos['portrait']],
                    ['name' => 'Arjun Hutheesing', 'type' => 'rising', 'profession' => 'Contemporary Brassware Designer', 'tagline' => 'Reimagining traditional diyas and table lanterns with architectural restraint.', 'cats' => ['design-architecture', 'art'], 'known' => 'Pol Lantern Atelier', 'award' => 'Design Next Award', 'image' => $photos['lantern']],
                    ['name' => 'Niharika Parikh', 'type' => 'rising', 'profession' => 'Handloom Couture Founder', 'tagline' => 'Translating Bandhani and Kalamkari motifs into tailored resort silhouettes.', 'cats' => ['fashion', 'weddings'], 'known' => 'Loom & Pol Studio', 'award' => 'Emerging Designer 2026', 'image' => $photos['handloom']],
                    ['name' => 'Rohan Nanavati', 'type' => 'rising', 'profession' => 'Architectural Photographer', 'tagline' => 'Documenting modernist concrete icons and Pol shadows in medium format.', 'cats' => ['architecture', 'art'], 'known' => 'Modernist Ahmedabad Monograph', 'award' => 'Photo Book Shortlist', 'image' => $photos['archway']],
                    ['name' => 'Zarna Patel', 'type' => 'rising', 'profession' => 'Farm-to-Courtyard Chef', 'tagline' => 'Celebrating seasonal Kathiawadi & Charotar heirloom grains in an old bungalow.', 'cats' => ['food', 'living-culture'], 'known' => 'Slow Gujarati Tasting Room', 'award' => 'Culinary Preservation Prize', 'image' => $photos['courtyard']],
                ],
                'magazines' => [
                    ['issue' => 201, 'title' => 'Ahmedabad Print Issue 01', 'cat' => 'architecture', 'cover' => $photos['archway'], 'desc' => 'A collectors issue exploring brick modernism, Pol houses, and Sabarmati studios.'],
                    ['issue' => 202, 'title' => 'Ahmedabad Textile & Design Folio', 'cat' => 'fashion', 'cover' => $photos['handloom'], 'desc' => 'Documenting Patola ateliers, Kalamkari families, and contemporary design houses.'],
                    ['issue' => 203, 'title' => 'Ahmedabad Heritage Courtyards', 'cat' => 'living-culture', 'cover' => $photos['clocktower'], 'desc' => 'Winter monograph celebrating Walled City craftspeople, libraries, and culinary rooms.'],
                ],
                'ads' => [
                    ['ad_type' => 'article', 'brand' => 'Sponsored: Sabarmati Brick Studios', 'caption' => 'Step inside five architectural pavilions shaping contemporary Ahmedabad.', 'img1' => $photos['archway'], 'img2' => $photos['book']],
                    ['ad_type' => 'article', 'brand' => 'Sponsored: Ahmedabad Pol Bridal Guild', 'caption' => 'Handwoven Patola heirlooms curated inside restored heritage courtyards.', 'img1' => $photos['handloom'], 'img2' => $photos['lantern']],
                    ['ad_type' => 'advertise', 'brand' => 'Partner With Ahmedabad Icons 2026', 'caption' => 'Showcase architectural developments, galleries, and luxury brands across Ahmedabad.', 'img1' => $photos['clocktower'], 'img2' => $photos['courtyard']],
                ],
                'kits' => [
                    ['title' => '2026 Ahmedabad Architecture & Culture Media Kit', 'desc' => 'Readership insights, gallery partner tiers, and print specs for Ahmedabad Icons.', 'cover' => $photos['archway']],
                    ['title' => '2026 Ahmedabad Luxury & Design Partnerships', 'desc' => 'Bespoke campaign formats for design districts, galleries, and boutique residences.', 'cover' => $photos['clocktower']],
                ],
                'nominations' => [
                    ['name' => 'Purvi Jhaveri', 'profession' => 'Stepwell Water Archivist', 'cat' => 'architecture', 'nominator' => 'Hitesh Amin', 'email' => 'hitesh.amd@example.in', 'status' => 'pending'],
                    ['name' => 'Chirag Kagzi', 'profession' => 'Natural Dye Artisan', 'cat' => 'fashion', 'nominator' => 'Suhani Shah', 'email' => 'suhani.amd@example.in', 'status' => 'approved'],
                    ['name' => 'Dr. Kalindi Bhatt', 'profession' => 'Urban Forestry Lead', 'cat' => 'living-culture', 'nominator' => 'Nikhil Dave', 'email' => 'nikhil.amd@example.in', 'status' => 'converted'],
                ],
                'inquiries' => [
                    ['type' => 'advertise', 'first' => 'Sanjay', 'last' => 'Lalbhai', 'email' => 'brand@polatelier-amd.example.in', 'company' => 'Pol Atelier Ahmedabad', 'topic' => 'Ahmedabad Print Campaign Q2', 'message' => 'Looking to reserve two-photo editorial banner placements and print monograph spread.', 'status' => 'new'],
                    ['type' => 'contact', 'first' => 'Mehek', 'last' => 'Parikh', 'email' => 'mehek.amd@example.in', 'company' => null, 'topic' => 'Ahmedabad Pol Tour Submission', 'message' => 'Would love to connect our conservation research group with the Ahmedabad editorial desk.', 'status' => 'new'],
                    ['type' => 'advertise', 'first' => 'Rohan', 'last' => 'Vakil', 'email' => 'marketing@sabarmati-design.example.in', 'company' => 'Sabarmati Design Studio', 'topic' => 'Download Media Kit Request', 'message' => 'Interested in Ahmedabad Architecture Folio sponsorship opportunities.', 'status' => 'replied'],
                ],
                'subscribers' => [
                    ['name' => 'Manasi Amin', 'email' => 'manasi.amin@example.in'],
                    ['name' => 'Deven Shah', 'email' => 'deven.shah@example.in'],
                    ['name' => 'Foram Desai', 'email' => 'foram.desai@example.in'],
                ],
            ]);
        });

        Cache::flush();
    }
}
