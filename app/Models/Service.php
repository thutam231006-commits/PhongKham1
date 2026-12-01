<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'description', 'introduction', 'image_url', 'target_audience', 'session_process',
        'benefits', 'symptoms', 'duration_minutes', 'buffer_minutes',
        'price', 'status', 'display_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:0',
            'benefits' => 'array',
            'symptoms' => 'array',
        ];
    }

    /**
     * Keep seeded remote image URLs from breaking production pages.
     * Uploaded/local paths remain untouched; bundled fallbacks are deterministic per service.
     */
    public function getImageUrlAttribute(?string $value): ?string
    {
        if ($value === null || str_contains($value, 'images.unsplash.com') || str_contains($value, 'images.pexels.com')) {
            $serviceNumber = (int) ($this->attributes['display_order'] ?? 0);

            return '/images/services/package-'.match ($serviceNumber) {
                1 => 'young-v2', 2 => 'family-v2', 3 => 'postpartum-v2', 4 => 'anonymous-v2', 5 => 'organization-v2', default => 'young-v2',
            }.'.png';
        }

        if (str_contains($value, '/images/services/service-')) {
            $serviceNumber = (int) ($this->attributes['display_order'] ?? 1);

            return '/images/services/package-'.match ($serviceNumber) {
                1 => 'young-v2', 2 => 'family-v2', 3 => 'postpartum-v2', 4 => 'anonymous-v2', 5 => 'organization-v2', default => 'young-v2',
            }.'.png';
        }

        return $value;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function specialists(): BelongsToMany
    {
        return $this->belongsToMany(SpecialistProfile::class, 'specialist_services');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'ACTIVE');
    }
}
