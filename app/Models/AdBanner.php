<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdBanner extends Model
{
    use HasFactory, SoftDeletes;

    public const AD_TYPES = [
        'article' => 'Paid Article Promotion',
        'advertise' => 'Advertise With Us Banner',
    ];

    public const PLACEMENTS = [
        'all' => 'Landing Page & City Editions',
        'home' => 'National Landing Page Only',
        'city' => 'City Editions Only',
    ];

    protected $fillable = [
        'city_id',
        'ad_type',
        'article_id',
        'brand_name',
        'caption',
        'cta_label',
        'image_one',
        'image_two',
        'logo_image',
        'target_url',
        'open_in_new_tab',
        'placement',
        'is_active',
    ];

    protected $casts = [
        'open_in_new_tab' => 'boolean',
        'is_active' => 'boolean',
        'clicks_count' => 'integer',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isPaidArticle(): bool
    {
        return ($this->ad_type ?? 'advertise') === 'article' && !empty($this->article_id);
    }

    public function displayBrandName(): string
    {
        $explicit = trim((string) ($this->brand_name ?? ''));
        if ($explicit !== '') {
            return $explicit;
        }

        return $this->article?->title ?: 'Featured Partnership';
    }

    public function displayCaption(): ?string
    {
        $explicit = trim((string) ($this->caption ?? ''));
        if ($explicit !== '') {
            return $explicit;
        }

        return $this->article?->excerpt ?: null;
    }

    public function displayImageOne(): ?string
    {
        if (!empty($this->image_one)) {
            return $this->image_one;
        }

        return $this->article?->cover_image ?: null;
    }

    public function displayCtaLabel(): string
    {
        $explicit = trim((string) ($this->cta_label ?? ''));
        if ($explicit !== '') {
            return $explicit;
        }

        return $this->isPaidArticle() ? 'Read Story' : 'Explore';
    }

    /**
     * Resolve safe destination URL: Paid Article -> /article/{id}; Advertise With Us -> /advertise.
     */
    public function resolvedDestinationUrl(?City $city = null): string
    {
        if ($this->isPaidArticle()) {
            $article = $this->article;
            if ($article && $article->status === 'published' && !$article->trashed() && (!$article->published_at || $article->published_at->lte(now()))) {
                return !empty($this->target_url)
                    ? url($this->target_url)
                    : $article->publicUrl();
            }

            return $city ? url('/' . $city->slug . '/advertise') : url('/advertise');
        }

        $raw = trim((string) ($this->target_url ?? ''));
        if ($raw !== '' && ($this->ad_type ?? 'advertise') !== 'advertise') {
            $safe = HtmlSanitizer::safeUrl($raw);
            if ($safe !== null) {
                return $safe;
            }
        }

        if ($raw !== '' && $raw !== '/advertise') {
            $safe = HtmlSanitizer::safeUrl($raw);
            if ($safe !== null) {
                return $safe;
            }
        }

        return $city ? url('/' . $city->slug . '/advertise') : url('/advertise');
    }
}
