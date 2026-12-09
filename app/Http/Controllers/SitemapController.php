<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\Person;
use App\Support\EditorialLinks;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function xml(): Response
    {
        $xml = Cache::remember('sitemap_xml', 3600, function (): string {
            $urls = [];
            $today = now()->toAtomString();

            $nationalRoutes = [
                ['path' => '/', 'priority' => '1.0', 'freq' => 'daily'],
                ['path' => '/stories', 'priority' => '0.9', 'freq' => 'daily'],
                ['path' => '/icons', 'priority' => '0.9', 'freq' => 'daily'],
                ['path' => '/rising', 'priority' => '0.9', 'freq' => 'daily'],
                ['path' => '/the-list', 'priority' => '0.8', 'freq' => 'weekly'],
                ['path' => '/magazine', 'priority' => '0.8', 'freq' => 'weekly'],
                ['path' => '/featured-brands', 'priority' => '0.7', 'freq' => 'weekly'],
                ['path' => '/nominate', 'priority' => '0.7', 'freq' => 'monthly'],
                ['path' => '/advertise', 'priority' => '0.7', 'freq' => 'monthly'],
                ['path' => '/about', 'priority' => '0.6', 'freq' => 'monthly'],
                ['path' => '/contact', 'priority' => '0.6', 'freq' => 'monthly'],
            ];

            foreach (array_keys(EditorialLinks::policies()) as $policySlug) {
                $nationalRoutes[] = [
                    'path' => '/policies/' . $policySlug,
                    'priority' => '0.4',
                    'freq' => 'yearly',
                ];
            }

            foreach ($nationalRoutes as $entry) {
                $urls[] = [
                    'loc' => url($entry['path']),
                    'lastmod' => $today,
                    'changefreq' => $entry['freq'],
                    'priority' => $entry['priority'],
                ];
            }

            $activeCategories = Schema::hasTable('categories')
                ? Category::where('is_active', true)->get(['city_id', 'slug', 'updated_at'])
                : collect();

            if (Schema::hasTable('cities')) {
                $cities = City::where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['id', 'slug', 'updated_at']);

                $citySubRoutes = [
                    ['suffix' => '', 'priority' => '0.9', 'freq' => 'daily'],
                    ['suffix' => '/stories', 'priority' => '0.8', 'freq' => 'daily'],
                    ['suffix' => '/icons', 'priority' => '0.8', 'freq' => 'weekly'],
                    ['suffix' => '/rising', 'priority' => '0.8', 'freq' => 'weekly'],
                    ['suffix' => '/the-list', 'priority' => '0.7', 'freq' => 'weekly'],
                    ['suffix' => '/magazine', 'priority' => '0.7', 'freq' => 'weekly'],
                    ['suffix' => '/featured-brands', 'priority' => '0.6', 'freq' => 'weekly'],
                    ['suffix' => '/nominate', 'priority' => '0.6', 'freq' => 'monthly'],
                    ['suffix' => '/advertise', 'priority' => '0.6', 'freq' => 'monthly'],
                    ['suffix' => '/contact', 'priority' => '0.5', 'freq' => 'monthly'],
                ];

                foreach ($cities as $city) {
                    $lastmod = ($city->updated_at ?? now())->toAtomString();
                    foreach ($citySubRoutes as $sub) {
                        $urls[] = [
                            'loc' => url('/' . $city->slug . $sub['suffix']),
                            'lastmod' => $lastmod,
                            'changefreq' => $sub['freq'],
                            'priority' => $sub['priority'],
                        ];
                    }

                    $urls[] = [
                        'loc' => url('/' . $city->slug . '/in-' . $city->slug),
                        'lastmod' => $lastmod,
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];

                    foreach (array_keys(EditorialLinks::policies()) as $policySlug) {
                        $urls[] = [
                            'loc' => url('/' . $city->slug . '/policies/' . $policySlug),
                            'lastmod' => $lastmod,
                            'changefreq' => 'yearly',
                            'priority' => '0.3',
                        ];
                    }

                    $cityCats = $activeCategories
                        ->filter(fn ($c) => $c->city_id === null || (int) $c->city_id === (int) $city->id)
                        ->unique('slug');
                    foreach ($cityCats as $cityCat) {
                        $urls[] = [
                            'loc' => url('/' . $city->slug . '/category/' . $cityCat->slug),
                            'lastmod' => ($cityCat->updated_at ?? $city->updated_at ?? now())->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority' => '0.6',
                        ];
                    }
                }
            }

            if ($activeCategories->isNotEmpty()) {
                $categories = $activeCategories->whereNull('city_id')->unique('slug');

                foreach ($categories as $category) {
                    $urls[] = [
                        'loc' => url('/category/' . $category->slug),
                        'lastmod' => ($category->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];
                }
            }

            if (Schema::hasTable('articles')) {
                $articles = Article::published()
                    ->orderByDesc('published_at')
                    ->get(['id', 'slug', 'updated_at', 'published_at']);

                foreach ($articles as $article) {
                    $urls[] = [
                        'loc' => url('/article/' . ($article->slug ?: $article->id)),
                        'lastmod' => ($article->updated_at ?? $article->published_at ?? now())->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.8',
                    ];
                }
            }

            if (Schema::hasTable('people')) {
                $people = Person::published()
                    ->orderByDesc('updated_at')
                    ->get(['id', 'slug', 'updated_at']);

                foreach ($people as $person) {
                    $urls[] = [
                        'loc' => url('/person/' . ($person->slug ?: $person->id)),
                        'lastmod' => ($person->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.7',
                    ];
                }
            }

            if (Schema::hasTable('custom_pages')) {
                $pages = CustomPage::with('city:id,slug')
                    ->where('is_active', true)
                    ->get(['slug', 'scope', 'city_id', 'updated_at']);

                foreach ($pages as $page) {
                    $path = ($page->scope === 'city' && $page->city)
                        ? '/' . $page->city->slug . '/p/' . $page->slug
                        : '/p/' . $page->slug;

                    $urls[] = [
                        'loc' => url($path),
                        'lastmod' => ($page->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.6',
                    ];
                }
            }

            $lines = ['<?xml version="1.0" encoding="UTF-8"?>'];
            $lines[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            foreach ($urls as $item) {
                $lines[] = '  <url>';
                $lines[] = '    <loc>' . e($item['loc']) . '</loc>';
                $lines[] = '    <lastmod>' . e($item['lastmod']) . '</lastmod>';
                $lines[] = '    <changefreq>' . e($item['changefreq']) . '</changefreq>';
                $lines[] = '    <priority>' . e($item['priority']) . '</priority>';
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines) . "\n";
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin/',
            'Disallow: /admin',
            'Disallow: /search?',
            'Disallow: /ad/',
            'Disallow: /media-kit/',
            'Disallow: /unsubscribe/',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
