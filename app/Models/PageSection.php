<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use App\Support\PageSections;
use App\Support\SectionQueryResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class PageSection extends Model
{
    use HasFactory;

    public const SECTION_TYPES = [
        'hero_banner' => 'Hero / Cover Banner',
        'articles_grid' => 'Articles / Category Stories Feed',
        'city_news_strip' => 'Latest City Dispatch Carousel',
        'city_showcases' => 'City Editions Showcase Blocks',
        'people_directory' => 'People Directory (Icons / Rising)',
        'magazine_shelf' => '3D Magazine Bookshelf',
        'brands_grid' => 'Featured Brands Showcase',
        'editorial_html' => 'Rich Editorial Content / Banner',
    ];

    public const LAYOUT_OPTIONS = [
        '4col' => '4-Column Editorial Grid',
        'sticky_lead' => 'Sticky Featured Lead + Story List',
        'cinema' => 'Full-Width Cinema Banner + 3-Col Grid',
        'list' => 'Horizontal Editorial Rows',
        'shelf' => '3D Magazine Bookshelf Rack',
        'split' => 'Split Editorial Feature + Visual',
        'centered' => 'Centered Manifesto / Prose Band',
        'carousel' => 'Horizontal Scroll Carousel',
    ];

    public const SORT_OPTIONS = [
        'latest' => 'Newest First (Latest Published)',
        'oldest' => 'Oldest First',
        'featured' => 'Featured First, Then Latest',
        'sort_order' => 'Manual Sort Order',
        'alphabetical' => 'Alphabetical (A–Z)',
    ];

    public const BACKGROUND_TONES = [
        'default' => 'Seamless Page Canvas (Default)',
        'paper' => 'Warm Ivory Paper Band (#F7F6F3)',
        'ink' => 'Editorial Dark Band (#141418)',
    ];

    protected $fillable = [
        'page_id',
        'section_key',
        'section_type',
        'title',
        'subtitle',
        'layout',
        'category_id',
        'city_id',
        'target_city_ids',
        'article_id',
        'article_type',
        'person_type',
        'sort_by',
        'items_limit',
        'background_tone',
        'cta_label',
        'cta_url',
        'image_path',
        'body',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_city_ids' => 'array',
            'items_limit' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CustomPage::class, 'page_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function getSafeBodyAttribute(): string
    {
        return HtmlSanitizer::clean($this->body);
    }

    public function scopeHomepage($query)
    {
        return $query->whereNull('page_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Resolve dynamic database items for this section.
     *
     * @return array<string, mixed>
     */
    public function resolveData(?array $context = []): array
    {
        return SectionQueryResolver::resolve($this, $context);
    }

    /**
     * Seed default homepage sections once when page_sections (page_id IS NULL) has zero rows.
     * Respects any legacy Setting('landing_sections') customization seamlessly.
     */
    public static function ensureHomepageDefaults(): void
    {
        if (!Schema::hasTable('page_sections')) {
            return;
        }

        if (self::whereNull('page_id')->exists()) {
            return;
        }

        $legacy = PageSections::resolveLandingSections();
        $weddingCat = Category::where('slug', 'weddings')->whereNull('city_id')->first()
            ?? Category::where('slug', 'weddings')->first();

        foreach ($legacy as $idx => $sec) {
            $key = $sec['key'] ?? 'custom';
            $catId = null;
            if (!empty($sec['category_slug'])) {
                $cat = Category::where('slug', $sec['category_slug'])->first();
                $catId = $cat?->id;
            } elseif ($key === 'weddings') {
                $catId = $weddingCat?->id;
            }

            $typeMap = [
                'hero_cover' => 'hero_banner',
                'city_news_strip' => 'city_news_strip',
                'city_showcases' => 'city_showcases',
                'weddings' => 'articles_grid',
            ];

            self::create([
                'page_id' => null,
                'section_key' => $key,
                'section_type' => $typeMap[$key] ?? 'articles_grid',
                'title' => $sec['title'] ?? 'Editorial Section',
                'layout' => $key === 'city_news_strip' ? 'carousel' : '4col',
                'category_id' => $catId,
                'sort_by' => 'latest',
                'items_limit' => $key === 'city_news_strip' ? 8 : 4,
                'sort_order' => (int) ($sec['order'] ?? ($idx + 1)),
                'is_active' => (bool) ($sec['enabled'] ?? true),
            ]);
        }
    }
}
