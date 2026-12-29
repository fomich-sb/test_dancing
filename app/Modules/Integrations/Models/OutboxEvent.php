<?php

namespace App\Modules\Integrations\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'event_id',
    'tenant_id',
    'type',
    'payload',
    'status',
    'attempts',
    'available_at',
    'delivered_at',
    'last_error',
])]
class OutboxEvent extends Model
{
    use BelongsToTenant;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'available_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function record(string $type, array $payload): self
    {
        return static::query()->create([
            'event_id' => (string) Str::uuid(),
            'type' => $type,
            'payload' => $payload,
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
        ]);
    }
}
