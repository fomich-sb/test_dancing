<?php

namespace App\Modules\Booking\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'hall_id',
    'user_id',
    'customer_phone',
    'starts_at',
    'ends_at',
    'status',
    'price_total',
    'source',
    'idempotency_key',
])]
class Booking extends Model
{
    use BelongsToTenant;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_COMPLETED = 'completed';

    /**
     * @return list<string>
     */
    public static function occupyingStatuses(): array
    {
        return [self::STATUS_PENDING, self::STATUS_CONFIRMED];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'price_total' => 'integer',
        ];
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function priceLines(): HasMany
    {
        return $this->hasMany(BookingPriceLine::class);
    }

    public function scopeOccupying(Builder $query): Builder
    {
        return $query->whereIn('status', self::occupyingStatuses());
    }

    public function occupiesSlot(): bool
    {
        return in_array($this->status, self::occupyingStatuses(), true);
    }
}
