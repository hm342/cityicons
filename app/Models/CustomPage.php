<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class CustomPage extends Model
{
    use HasFactory;

    public const CONTENT_TYPES = [
        'custom_html' => 'Custom Editorial Content Only (Rich Text)',
        'articles_category' => 'Category Stories Feed',
        'articles_city' => 'Selected City(s) Stories Feed',
        'people_directory' => 'People Directory (Icons / Rising)',
        'mixed_blocks' => 'Custom Editorial Intro + Filtered Stories',
    ];

    public const SCOPES = [
        'national' => 'Landing Portal (National)',
        'city' => 'City Edition Page',
        'all' => 'All Pages (National & Cities)',
    ];

    protected $fillable = [
        'title',
        'slug',
        'subtitle',
        'scope',
        'city_id',
        'content_type',
        'category_id',
        'target_city_ids',
        'person_type',
        'hero_image',
        'body',
        'items_limit',
        'layout',
        'sort_by',
        'meta_title',
        'meta_description',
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
            'is_active' => 'boolean',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function getSafeBodyAttribute(): string
    {
        return HtmlSanitizer::clean($this->body);
    }

    public function resolveUrl(?City $city = null): string
    {
        if ($city) {
            return url('/' . $city->slug . '/p/' . $this->slug);
        }

        if ($this->scope === 'city' && $this->city) {
            return url('/' . $this->city->slug . '/p/' . $this->slug);
        }

        return url('/p/' . $this->slug);
    }

    /**
     * Fetch data items matching this page's dynamic query definition while enforcing strict city isolation.
     *
     * @return array{articles: Collection<int, Article>, people: Collection<int, Person>}
     */
    public function fetchItems(?City $currentCity = null): array
    {
        $limit = max(1, min(48, (int) ($this->items_limit ?: 12)));
        $articles = collect();
        $people = collect();

        $forcedCityId = $currentCity?->id ?? $this->city_id;
        $sortBy = $this->sort_by ?: 'latest';

        if (in_array($this->content_type, ['articles_category', 'articles_city', 'mixed_blocks'], true)) {
            $query = Article::with(['category', 'city', 'tags'])->published();

            if ($forcedCityId) {
                $query->where('city_id', $forcedCityId);
            } elseif (!empty($this->target_city_ids)) {
                $query->whereIn('city_id', array_map('intval', $this->target_city_ids));
            }

            if ($this->category_id) {
                $query->where('category_id', $this->category_id);
            }

            match ($sortBy) {
                'oldest' => $query->orderBy('published_at', 'asc')->orderBy('id', 'asc'),
                'featured' => $query->orderByDesc('is_featured')->orderByDesc('is_cover')->orderByDesc('published_at')->orderByDesc('id'),
                'alphabetical' => $query->orderBy('title', 'asc'),
                default => $query->orderByDesc('published_at')->orderByDesc('id'),
            };

            $articles = $query->take($limit)->get();
        }

        if ($this->content_type === 'people_directory') {
            $query = Person::with(['category', 'city', 'tags'])->published();

            if ($forcedCityId) {
                $query->where('city_id', $forcedCityId);
            } elseif (!empty($this->target_city_ids)) {
                $query->whereIn('city_id', array_map('intval', $this->target_city_ids));
            }

            if ($this->category_id) {
                $query->where('category_id', $this->category_id);
            }

            if (in_array($this->person_type, ['icon', 'rising', 'voice'], true)) {
                $query->where('type', $this->person_type);
            }

            match ($sortBy) {
                'oldest' => $query->orderBy('id', 'asc'),
                'featured' => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest(),
                'alphabetical' => $query->orderBy('name', 'asc'),
                'latest' => $query->latest(),
                default => $query->orderBy('sort_order')->latest(),
            };

            $people = $query->take($limit)->get();
        }

        return [
            'articles' => $articles,
            'people' => $people,
        ];
    }
}
