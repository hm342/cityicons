<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MediaKit extends Model
{
    use HasFactory;

    protected $fillable = [
        'city_id',
        'title',
        'description',
        'button_label',
        'pdf_path',
        'cover_image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'downloads_count' => 'integer',
    ];

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function hasDownloadFile(): bool
    {
        return !empty($this->pdf_path);
    }

    public function resolvedDownloadUrl(): ?string
    {
        if (empty($this->pdf_path)) {
            return null;
        }

        if (str_starts_with($this->pdf_path, 'http://') || str_starts_with($this->pdf_path, 'https://')) {
            return \App\Support\HtmlSanitizer::safeUrl($this->pdf_path);
        }

        return asset(ltrim($this->pdf_path, '/'));
    }

    public function resolvedCoverUrl(): ?string
    {
        if (empty($this->cover_image)) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
            return \App\Support\HtmlSanitizer::safeUrl($this->cover_image);
        }

        return asset(ltrim($this->cover_image, '/'));
    }
}
