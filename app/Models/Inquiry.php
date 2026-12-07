<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'advertise' => 'Advertising & Media Kit',
        'contact' => 'General & Editorial Contact',
    ];

    public const STATUSES = [
        'new' => 'New',
        'in_review' => 'In Review',
        'replied' => 'Replied',
        'archived' => 'Archived',
    ];

    protected $fillable = [
        'type',
        'city_id',
        'first_name',
        'last_name',
        'email',
        'company',
        'job_title',
        'country_or_city',
        'topic',
        'message',
        'opt_in_updates',
        'status',
        'admin_notes',
        'extra_data',
    ];

    protected $casts = [
        'opt_in_updates' => 'boolean',
        'extra_data' => 'array',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name . ' ' . ($this->last_name ?? ''));
    }
}
