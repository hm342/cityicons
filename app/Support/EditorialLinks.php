<?php

namespace App\Support;

use Illuminate\Support\Collection;

class EditorialLinks
{
    /**
     * Canonical permanent policy pages across national and city editions.
     *
     * @return array<string, string>
     */
    public static function policies(): array
    {
        return [
            'editorial' => 'Editorial Policy',
            'selection' => 'Selection Policy',
            'fact-checking' => 'Fact-Checking Policy',
            'political' => 'Political Policy',
            'corrections' => 'Corrections Policy',
            'paid-content' => 'Paid Content Disclosure',
            'editorial-integrity' => 'Editorial Integrity',
            'privacy' => 'Privacy Policy',
            'cookies' => 'Cookie Policy',
            'terms' => 'Terms Of Use',
            'content-and-image-rights' => 'Content And Image Rights',
            'accessibility' => 'Accessibility Statement',
        ];
    }

    /**
     * Permanent primary navigation links for the landing page (always includes Home -> /).
     *
     * @param Collection<int, mixed> $extraItems
     * @return Collection<int, object>
     */
    public static function permanentMainLinks(?Collection $extraItems = null): Collection
    {
        $links = collect([
            (object) [
                'label' => 'Home',
                'url' => url('/'),
                'new_tab' => false,
                'key' => 'home',
            ],
        ]);

        if ($extraItems && $extraItems->isNotEmpty()) {
            foreach ($extraItems as $item) {
                $target = trim((string) ($item->target ?? ''), '/');
                if (in_array($target, ['', 'home'], true)) {
                    continue;
                }
                $links->push((object) [
                    'label' => $item->label,
                    'url' => $item->resolveUrl(null),
                    'new_tab' => (bool) ($item->open_in_new_tab ?? false),
                    'key' => $target,
                ]);
            }
        }

        return $links->values();
    }

    /**
     * Permanent About and Contact links (About always stays global /about; Contact adapts to city).
     *
     * @param Collection<int, mixed> $extraItems
     * @return Collection<int, object>
     */
    public static function permanentPublicationLinks(mixed $city = null, ?Collection $extraItems = null): Collection
    {
        $cSlug = is_object($city) ? $city->slug : (is_string($city) && $city !== '' ? $city : null);

        $links = collect([
            (object) [
                'label' => 'About',
                'url' => url('/about'),
                'new_tab' => false,
                'key' => 'about',
            ],
            (object) [
                'label' => 'Nominate',
                'url' => $cSlug ? url('/' . $cSlug . '/nominate') : url('/nominate'),
                'new_tab' => false,
                'key' => 'nominate',
            ],
            (object) [
                'label' => 'Advertise With Us',
                'url' => $cSlug ? url('/' . $cSlug . '/advertise') : url('/advertise'),
                'new_tab' => false,
                'key' => 'advertise',
            ],
            (object) [
                'label' => 'Contact',
                'url' => $cSlug ? url('/' . $cSlug . '/contact') : url('/contact'),
                'new_tab' => false,
                'key' => 'contact',
            ],
        ]);

        if ($extraItems && $extraItems->isNotEmpty()) {
            foreach ($extraItems as $item) {
                $target = trim((string) ($item->target ?? ''), '/');
                if (in_array($target, ['about', 'nominate', 'advertise', 'contact'], true)) {
                    continue;
                }
                $links->push((object) [
                    'label' => $item->label,
                    'url' => $item->resolveUrl($city),
                    'new_tab' => (bool) ($item->open_in_new_tab ?? false),
                    'key' => $target,
                ]);
            }
        }

        return $links->values();
    }

    /**
     * Permanent list of all policy pages merged cleanly with any extra admin items.
     *
     * @param Collection<int, mixed> $extraItems
     * @return Collection<int, object>
     */
    public static function permanentPolicyLinks(mixed $city = null, ?Collection $extraItems = null): Collection
    {
        $cSlug = is_object($city) ? $city->slug : (is_string($city) && $city !== '' ? $city : null);
        $links = collect();
        $seenTargets = [];

        foreach (self::policies() as $slug => $label) {
            $pathKey = 'policies/' . $slug;
            $seenTargets[] = $pathKey;
            $links->push((object) [
                'label' => $label,
                'url' => $cSlug ? url('/' . $cSlug . '/policies/' . $slug) : url('/policies/' . $slug),
                'new_tab' => false,
            ]);
        }

        if ($extraItems && $extraItems->isNotEmpty()) {
            foreach ($extraItems as $item) {
                $target = trim((string) ($item->target ?? ''), '/');
                if (in_array($target, $seenTargets, true)) {
                    continue;
                }
                $seenTargets[] = $target;
                $links->push((object) [
                    'label' => $item->label,
                    'url' => $item->resolveUrl($city),
                    'new_tab' => (bool) ($item->open_in_new_tab ?? false),
                ]);
            }
        }

        return $links->values();
    }

    /**
     * Build clean canonical URL preserving valid page > 1 while stripping filter/search noise.
     */
    public static function listingCanonical(string $baseUrl): string
    {
        $page = (int) request()->query('page', 1);

        return $page > 1 ? ($baseUrl . '?page=' . $page) : $baseUrl;
    }

    /**
     * Direct filtered/searched listing views to noindex, follow while keeping canonical pages indexable.
     *
     * @param array<int, string> $filterKeys
     */
    public static function listingRobots(array $filterKeys = ['q', 'category', 'letter']): string
    {
        foreach ($filterKeys as $key) {
            if (request()->filled($key)) {
                return 'noindex, follow';
            }
        }

        return 'index, follow';
    }
}
