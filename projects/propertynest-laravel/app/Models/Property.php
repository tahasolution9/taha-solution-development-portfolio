<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'agent_id', 'title', 'slug', 'area', 'type', 'status',
        'approval_status', 'price_lakh', 'beds', 'baths', 'area_sqft',
        'description', 'features',
    ];

    protected $casts = [
        'features'   => 'array',
        'price_lakh' => 'integer',
        'beds'       => 'integer',
        'baths'      => 'integer',
        'area_sqft'  => 'integer',
    ];

    public const TYPES = ['house', 'apartment', 'townhouse', 'plot'];

    public const STATUSES = ['for_sale', 'new', 'reduced', 'under_offer'];

    public const APPROVALS = ['pending', 'approved', 'rejected'];

    /* ------------------------------------------------------------------
     | Relationships
     |------------------------------------------------------------------*/

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /** Users who saved this listing as a favourite. */
    public function favouritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourites')->withTimestamps();
    }

    /* ------------------------------------------------------------------
     | Scopes — the public grid only ever sees approved listings.
     |------------------------------------------------------------------*/

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('approval_status', 'pending')->oldest();
    }

    /** Keyword match across title, area and type (demo feature 2). */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $q) => $q->where(function (Builder $inner) use ($term) {
            $inner->where('title', 'like', "%{$term}%")
                  ->orWhere('area', 'like', "%{$term}%")
                  ->orWhere('type', 'like', "%{$term}%");
        }));
    }

    public function scopeInArea(Builder $query, ?string $area): Builder
    {
        return $query->when($area, fn (Builder $q) => $q->where('area', $area));
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $query->when($type, fn (Builder $q) => $q->where('type', $type));
    }

    /** Price band in Rs lakh, e.g. [100, 250] for Rs 1–2.5 crore. */
    public function scopePriceBetween(Builder $query, ?int $min, ?int $max): Builder
    {
        return $query
            ->when($min !== null, fn (Builder $q) => $q->where('price_lakh', '>=', $min))
            ->when($max !== null, fn (Builder $q) => $q->where('price_lakh', '<=', $max));
    }

    public function scopeMinBeds(Builder $query, ?int $beds): Builder
    {
        return $query->when($beds, fn (Builder $q) => $q->where('beds', '>=', $beds));
    }

    /* ------------------------------------------------------------------
     | Helpers
     |------------------------------------------------------------------*/

    /** "Rs 2.50 crore" / "Rs 82 lakh" — mirrors the demo's formatter. */
    public function getFormattedPriceAttribute(): string
    {
        if ($this->price_lakh >= 100) {
            $crore = $this->price_lakh / 100;

            return 'Rs ' . (fmod($crore, 1.0) === 0.0
                ? number_format($crore, 0)
                : number_format($crore, 2)) . ' crore';
        }

        return "Rs {$this->price_lakh} lakh";
    }

    public function approve(): void
    {
        $this->update(['approval_status' => 'approved']);
    }

    public function reject(): void
    {
        $this->update(['approval_status' => 'rejected']);
    }
}
