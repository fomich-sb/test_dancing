<?php

namespace App\Modules\Booking\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['hall_id', 'weekday', 'opens_at', 'closes_at'])]
class HallSchedule extends Model
{
    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }
}
