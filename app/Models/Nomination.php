<?php

namespace App\Models;

use App\Services\AdminAuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Nomination extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::updated(function (Nomination $nomination): void {
            if (Auth::check() && Auth::user()?->canAccessAdmin()) {
                $action = $nomination->wasChanged('converted_to_person_id')
                    ? 'nomination.converted'
                    : ($nomination->wasChanged('status') ? 'nomination.status_updated' : 'nomination.updated');
                AdminAuditLogger::record($action, 'nomination', $nomination->id, null, [
                    'status' => $nomination->status,
                    'converted_to_person_id' => $nomination->converted_to_person_id,
                    'nominee_city' => $nomination->nominee_city,
                ]);
            }
        });

        static::deleted(function (Nomination $nomination): void {
            if (Auth::check() && Auth::user()?->canAccessAdmin()) {
                AdminAuditLogger::record('nomination.deleted', 'nomination', $nomination->id, null, [
                    'nominee_name' => $nomination->nominee_name,
                    'nominee_city' => $nomination->nominee_city,
                ]);
            }
        });
    }

    protected $fillable = [
        'nominee_name', 'nominee_city', 'nominee_profession',
        'nominee_category_id', 'nominee_description',
        'nominee_social_instagram', 'nominee_social_linkedin', 'nominee_website',
        'nominee_image_path',
        'nominator_name', 'nominator_email', 'nominator_phone',
        'relationship_to_nominee',
        'status', 'admin_notes', 'custom_answers', 'converted_to_person_id',
        'consent_accuracy', 'consent_sharing', 'consent_editorial',
        'consent_no_payment', 'consent_terms',
        'submitted_at',
    ];

    protected $casts = [
        'custom_answers'     => 'array',
        'consent_accuracy'   => 'boolean',
        'consent_sharing'    => 'boolean',
        'consent_editorial'  => 'boolean',
        'consent_no_payment' => 'boolean',
        'consent_terms'      => 'boolean',
        'submitted_at'       => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────────

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'nominee_category_id');
    }

    public function convertedPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'converted_to_person_id');
    }

    // ── Scopes ─────────────────────────────────────────────

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }
}
