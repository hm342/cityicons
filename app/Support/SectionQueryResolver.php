<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Brand;
use App\Models\City;
use App\Models\MagazineEdition;
use App\Models\PageSection;
use App\Models\Person;
use Illuminate\Support\Collection;

class SectionQueryResolver
{
    /**
     * Resolve dynamic database items and action links for any configurable PageSection.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function resolve(PageSection $section, array $context = []): array
    {
        $limit = max(1, min(48, (int) ($section->items_limit ?: 6)));
        $cityIds = self::resolveCityIds($section);
        $sortBy = $section->sort_by ?: 'latest';

        return match ($section->section_type) {
            'hero_banner' => self::resolveHero($section),
            'city_news_strip' => self::resolveNewsStrip($section, $limit, $cityIds, $context),
            'city_showcases' => self::resolveCityShowcases($context),
            'people_directory' => self::resolvePeople($section, $limit, $cityIds, $sortBy),
            'magazine_shelf' => self::resolveMagazines($section, $limit, $cityIds, $sortBy),
            'brands_grid' => self::resolveBrands($section, $limit, $cityIds, $sortBy),
            'editorial_html' => [
                'body' => $section->safe_body,
                'cta_label' => $section->cta_label,
                'cta_url' => self::resolveSafeLink($section->cta_url),
            ],
            default => self::resolveArticles($section, $limit, $cityIds, $sortBy),
        };
    }

    /**
     * @return array<int, int>
     */
    private static function resolveCityIds(PageSection $section): array
    {
        if ($section->city_id) {
            return [(int) $section->city_id];
        }

        if (!empty($section->target_city_ids) && is_array($section->target_city_ids)) {
            return array_values(array_filter(array_map('intval', $section->target_city_ids)));
        }

        return [];
    }

    private static function resolveSafeLink(?string $url): ?string
    {
        $safe = HtmlSanitizer::safeUrl($url);
        if (!$safe) {
            return null;
        }

        if (str_starts_with($safe, '#') || str_starts_with($safe, 'http://') || str_starts_with($safe, 'https://') || str_starts_with($safe, 'mailto:')) {
            return $safe;
        }

        return url('/' . ltrim($safe, '/'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function resolveHero(PageSection $section): array
    {
        $article = null;
        if ($section->article_id) {
            $article = Article::with(['category', 'city'])->published()->find($section->article_id);
        }

        if (!$article && ($section->category_id || $section->city_id || !empty($section->target_city_ids))) {
            $q = Article::with(['category', 'city'])->published();
            $cityIds = self::resolveCityIds($section);
            if (!empty($cityIds)) {
                $q->whereIn('city_id', $cityIds);
            }
            if ($section->category_id) {
                $q->where('category_id', $section->category_id);
            }
            $article = $q->orderByDesc('is_cover')->orderByDesc('is_featured')->latest()->first();
        }

        if (!$article) {
            $article = Article::with(['category', 'city'])->published()->cover()->first()
                ?? Article::with(['category', 'city'])->published()->featured()->latest()->first()
                ?? Article::with(['category', 'city'])->published()->latest()->first();
        }

        return [
            'coverArticle' => $article,
            'cta_label' => $section->cta_label ?: ($article ? 'Read Full Story' : null),
            'cta_url' => self::resolveSafeLink($section->cta_url) ?: ($article ? url('/article/' . $article->id) : null),
        ];
    }

    /**
     * @param array<int, int> $cityIds
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private static function resolveNewsStrip(PageSection $section, int $limit, array $cityIds, array $context): array
    {
        /** @var Collection<int, City> $cities */
        $cities = $context['cities'] ?? City::where('is_active', true)->orderBy('home_sort_order')->orderBy('sort_order')->get();
        $filteredCities = !empty($cityIds) ? $cities->whereIn('id', $cityIds) : $cities;

        $items = collect();
        $filteredIds = $filteredCities->pluck('id')->all();

        if (!empty($filteredIds)) {
            $pool = Article::with(['category', 'city'])
                ->published()
                ->whereIn('city_id', $filteredIds)
                ->when($section->category_id, fn ($q) => $q->where('category_id', $section->category_id))
                ->latest()
                ->take(max($limit * 3, count($filteredIds) * 2))
                ->get();

            $byCity = $pool->groupBy('city_id');
            foreach ($filteredCities as $c) {
                if ($items->count() >= $limit) {
                    break;
                }
                $art = ($byCity->get($c->id) ?? collect())->first();
                if ($art) {
                    $items->push($art);
                }
            }

            if ($items->count() < $limit) {
                $usedIds = $items->pluck('id')->all();
                $items = $items->concat(
                    $pool->reject(fn (Article $a): bool => in_array($a->id, $usedIds, true))
                        ->take($limit - $items->count())
                );
            }
        }

        if ($items->count() < $limit) {
            $extra = Article::with(['category', 'city'])
                ->published()
                ->when($items->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $items->pluck('id')))
                ->when(!empty($cityIds), fn ($q) => $q->whereIn('city_id', $cityIds))
                ->when($section->category_id, fn ($q) => $q->where('category_id', $section->category_id))
                ->latest()
                ->take($limit - $items->count())
                ->get();
            $items = $items->concat($extra);
        }

        return ['items' => $items->values()];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private static function resolveCityShowcases(array $context): array
    {
        return [
            'homeCitySections' => $context['homeCitySections'] ?? collect(),
        ];
    }

    /**
     * @param array<int, int> $cityIds
     * @return array<string, mixed>
     */
    private static function resolveArticles(PageSection $section, int $limit, array $cityIds, string $sortBy): array
    {
        $query = Article::with(['category', 'city', 'tags'])->published();

        if (!empty($cityIds)) {
            $query->whereIn('city_id', $cityIds);
        }

        if ($section->category_id) {
            $query->inCategories([$section->category_id]);
        }

        if (!empty($section->article_type)) {
            $query->where('type', $section->article_type);
        }

        match ($sortBy) {
            'oldest' => $query->orderBy('published_at', 'asc')->orderBy('id', 'asc'),
            'featured' => $query->orderByDesc('is_featured')->orderByDesc('is_cover')->orderByDesc('published_at')->orderByDesc('id'),
            'alphabetical' => $query->orderBy('title', 'asc'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $items = $query->take($limit)->get();

        $defaultUrl = $section->category
            ? url('/category/' . $section->category->slug)
            : ($section->city ? url('/' . $section->city->slug . '/stories') : url('/stories'));

        return [
            'items' => $items,
            'cta_label' => $section->cta_label ?: 'Explore All Stories',
            'cta_url' => self::resolveSafeLink($section->cta_url) ?: $defaultUrl,
        ];
    }

    /**
     * @param array<int, int> $cityIds
     * @return array<string, mixed>
     */
    private static function resolvePeople(PageSection $section, int $limit, array $cityIds, string $sortBy): array
    {
        $query = Person::with(['category', 'city'])->published();

        if (!empty($cityIds)) {
            $query->whereIn('city_id', $cityIds);
        }

        if ($section->category_id) {
            $query->inCategories([$section->category_id]);
        }

        if (!empty($section->person_type) && $section->person_type !== 'all') {
            $query->where('type', $section->person_type);
        }

        match ($sortBy) {
            'oldest' => $query->orderBy('id', 'asc'),
            'featured' => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest(),
            'alphabetical' => $query->orderBy('name', 'asc'),
            'latest' => $query->latest(),
            default => $query->orderBy('sort_order')->latest(),
        };

        $items = $query->take($limit)->get();

        $defaultUrl = $section->person_type === 'rising' ? url('/rising') : url('/icons');

        return [
            'items' => $items,
            'cta_label' => $section->cta_label ?: 'View Full Directory',
            'cta_url' => self::resolveSafeLink($section->cta_url) ?: $defaultUrl,
        ];
    }

    /**
     * @param array<int, int> $cityIds
     * @return array<string, mixed>
     */
    private static function resolveMagazines(PageSection $section, int $limit, array $cityIds, string $sortBy): array
    {
        $query = MagazineEdition::with('city')->where('is_active', true);

        if (!empty($cityIds)) {
            $query->whereIn('city_id', $cityIds);
        }

        match ($sortBy) {
            'oldest' => $query->orderBy('issue_number', 'asc'),
            'alphabetical' => $query->orderBy('title', 'asc'),
            default => $query->orderByDesc('issue_number')->latest(),
        };

        return [
            'items' => $query->take($limit)->get(),
            'cta_label' => $section->cta_label ?: 'Explore More Magazines',
            'cta_url' => self::resolveSafeLink($section->cta_url) ?: url('/magazine'),
        ];
    }

    /**
     * @param array<int, int> $cityIds
     * @return array<string, mixed>
     */
    private static function resolveBrands(PageSection $section, int $limit, array $cityIds, string $sortBy): array
    {
        $query = Brand::with('city')->where('is_active', true);

        if (!empty($cityIds)) {
            $query->whereIn('city_id', $cityIds);
        }

        match ($sortBy) {
            'latest' => $query->latest(),
            'featured' => $query->orderByDesc('is_featured')->orderBy('sort_order'),
            'alphabetical' => $query->orderBy('name', 'asc'),
            default => $query->orderBy('sort_order')->orderBy('name'),
        };

        return [
            'items' => $query->take($limit)->get(),
            'cta_label' => $section->cta_label ?: 'View All Featured Brands',
            'cta_url' => self::resolveSafeLink($section->cta_url) ?: url('/featured-brands'),
        ];
    }
}
