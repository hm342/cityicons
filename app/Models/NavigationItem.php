<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;

class NavigationItem extends Model
{
    use HasFactory;

    public const GROUPS = [
        'header' => 'Top Header Bar (National)',
        'main' => 'Fullscreen Main Navigation',
        'city_sections' => 'City Page — Single-Page Section Nav',
        'publication' => 'Fullscreen Left — Publication',
        'policies' => 'Fullscreen Left — Policies',
        'footer_explore' => 'Footer — Explore Column',
        'footer_policies' => 'Footer — Policies Column',
    ];

    public const TYPES = [
        'route' => 'Internal Page / Route',
        'category' => 'Category Page',
        'custom_page' => 'Custom Page (Admin Builder)',
        'url' => 'Custom URL',
    ];

    public const SCOPES = [
        'all' => 'All Pages',
        'national' => 'National Portal Only',
        'city' => 'City Editions Only',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'label',
        'group',
        'type',
        'target',
        'category_id',
        'page_id',
        'scope',
        'sort_order',
        'is_active',
        'open_in_new_tab',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'open_in_new_tab' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CustomPage::class, 'page_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    public function scopeForScope(Builder $query, bool $isCity): Builder
    {
        return $query->whereIn('scope', ['all', $isCity ? 'city' : 'national']);
    }

    /**
     * Resolve the navigable URL for the current national or city context.
     */
    public function resolveUrl(City|string|null $city = null): string
    {
        $citySlug = null;
        if ($city instanceof City) {
            $citySlug = $city->slug;
        } elseif (is_string($city) && $city !== '') {
            $citySlug = $city;
        }

        if ($this->type === 'category') {
            $catSlug = ltrim((string) $this->target, '/');
            if ($catSlug === '' && $this->relationLoaded('category')) {
                $catSlug = (string) ($this->category?->slug ?? '');
            } elseif ($catSlug === '' && $this->category_id) {
                $catSlug = (string) ($this->category?->slug ?? '');
            }
            if ($catSlug !== '') {
                return $citySlug ? url('/' . $citySlug . '/category/' . $catSlug) : url('/category/' . $catSlug);
            }
        }

        if ($this->type === 'custom_page') {
            $pageSlug = ltrim((string) $this->target, '/');
            if ($pageSlug === '' && $this->page_id) {
                $pageSlug = (string) ($this->page?->slug ?? '');
            }
            if ($pageSlug !== '') {
                return $citySlug ? url('/' . $citySlug . '/p/' . $pageSlug) : url('/p/' . $pageSlug);
            }
        }

        if ($this->type === 'url') {
            return HtmlSanitizer::safeUrl((string) $this->target) ?? '#';
        }

        $target = trim((string) $this->target);
        if ($target === '' || $target === '/') {
            return $citySlug ? url('/' . $citySlug) : url('/');
        }

        if (str_starts_with($target, '#')) {
            return $citySlug ? url('/' . $citySlug) . $target : url('/') . $target;
        }

        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://') || str_starts_with($target, 'mailto:')) {
            return HtmlSanitizer::safeUrl($target) ?? '#';
        }

        if ($target === 'about') {
            return route('about');
        }

        if (str_contains($target, '{city}')) {
            if ($citySlug) {
                return url(str_replace('{city}', $citySlug, $target));
            }
            $stripped = ltrim(str_replace('{city}', '', $target), '/');

            return url('/' . $stripped);
        }

        if ($citySlug && Route::has('city.' . $target)) {
            return route('city.' . $target, ['city' => $citySlug]);
        }

        if (Route::has($target)) {
            return route($target);
        }

        $cleanPath = ltrim($target, '/');
        if ($citySlug && $this->scope !== 'national' && !str_starts_with($cleanPath, $citySlug . '/')) {
            return url('/' . $citySlug . '/' . $cleanPath);
        }

        return url('/' . $cleanPath);
    }
}
