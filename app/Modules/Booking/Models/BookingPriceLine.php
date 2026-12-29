<?php

namespace App\Modules\Booking\Models;

use App\Modules\Pricing\Models\TariffRule;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'tariff_rule_id',
    'starts_at',
    'ends_at',
    'price_per_hour',
    'amount',
])]
class BookingPriceLine extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'price_per_hour' => 'integer',
            'amount' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function tariffRule(): BelongsTo
    {
        return $this->belongsTo(TariffRule::class);
    }
}
