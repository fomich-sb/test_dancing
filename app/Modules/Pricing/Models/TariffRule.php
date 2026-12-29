<?php

namespace App\Modules\Pricing\Models;

use App\Modules\Booking\Models\Hall;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'hall_id',
    'weekday',
    'time_from',
    'time_to',
    'min_duration_minutes',
    'price_per_hour',
    'priority',
])]
class TariffRule extends Model
{
    use BelongsToTenant;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hall_id' => 'integer',
            'weekday' => 'integer',
            'min_duration_minutes' => 'integer',
            'price_per_hour' => 'integer',
            'priority' => 'integer',
        ];
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function specificity(): int
    {
        $score = $this->priority;

        if ($this->hall_id !== null) {
            $score += 4;
        }

        if ($this->weekday !== null) {
            $score += 2;
        }

        if ($this->time_from !== null && $this->time_to !== null) {
            $score += 1;
        }

        return $score;
    }
}
