<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Shipment extends Model
{
    protected $fillable = [
        'reference', 'from_city', 'to_city', 'customer',
        'weight_kg', 'driver_id', 'status', 'eta', 'delivered_at',
    ];

    protected $casts = ['eta' => 'datetime', 'delivered_at' => 'datetime'];

    /** Status pipeline — a shipment only ever moves forward. */
    public const PIPELINE = ['pending', 'in_transit', 'out_for_delivery', 'delivered'];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', 'delivered');
    }

    public function nextStatus(): ?string
    {
        if ($this->status === 'delayed') {
            return 'in_transit';
        }
        $i = array_search($this->status, self::PIPELINE, true);
        return self::PIPELINE[$i + 1] ?? null;
    }

    public static function nextReference(): string
    {
        return 'FP-' . (1048 + self::count());
    }

    public static function onTimeRate(): int
    {
        $total = self::count();
        if ($total === 0) {
            return 100;
        }
        $delayed = self::where('status', 'delayed')->count();
        return (int) round(($total - $delayed) / $total * 100);
    }

    /** @return Collection<int, array{day: string, total: int}> */
    public static function completedPerDay(int $days = 7): Collection
    {
        return self::whereNotNull('delivered_at')
            ->where('delivered_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(delivered_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get();
    }
}
