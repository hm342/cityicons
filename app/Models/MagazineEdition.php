<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MagazineEdition extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'city_id',
        'category_id',
        'title',
        'issue_number',
        'cover_image',
        'pdf_path',
        'page_count',
        'page_images',
        'description',
        'published_date',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'published_date' => 'date',
        'page_count' => 'integer',
        'page_images' => 'array',
    ];

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function getMonthNameAttribute(): string
    {
        return $this->published_date ? $this->published_date->format('F') : date('F');
    }

    public function getYearAttribute(): string
    {
        return $this->published_date ? $this->published_date->format('Y') : date('Y');
    }
}
