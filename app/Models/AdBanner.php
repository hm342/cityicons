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

    public const PLACEMENTS = [
        'all' => 'Landing Page & City Editions',
        'home' => 'National Landing Page Only',
        'city' => 'City Editions Only',
    ];

    protected $fillable = [
        'city_id',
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
        'clicks_count',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Resolve safe destination URL, falling back to /advertise when blank.
     */
    public function resolvedDestinationUrl(?City $city = null): string
    {
        $raw = trim((string) ($this->target_url ?? ''));
        if ($raw !== '') {
            $safe = HtmlSanitizer::safeUrl($raw);
            if ($safe !== null) {
                return $safe;
            }
        }

        return $city ? url('/' . $city->slug . '/advertise') : url('/advertise');
    }
}
