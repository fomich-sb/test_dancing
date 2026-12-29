<?php

namespace App\Modules\Booking\Support;

use App\Modules\Booking\Models\Booking;
use App\Modules\Tenancy\Support\TenantContext;

class BookingPresenter
{
    public function __construct(private TenantContext $context) {}

    /**
     * @return array<string, mixed>
     */
    public function one(Booking $booking): array
    {
        $timezone = $booking->tenant?->timezone
            ?? $this->context->get()?->timezone
            ?? 'Europe/Moscow';

        $starts = $booking->starts_at?->timezone($timezone);
        $ends = $booking->ends_at?->timezone($timezone);

        return [
            'id' => $booking->id,
            'hall_id' => $booking->hall_id,
            'hall_name' => $booking->hall?->name,
            'tenant_name' => $booking->tenant?->name,
            'customer_phone' => $booking->customer_phone,
            'status' => $booking->status,
            'price_total' => $booking->price_total,
            'source' => $booking->source,
            'starts_at' => $booking->starts_at?->toIso8601String(),
            'ends_at' => $booking->ends_at?->toIso8601String(),
            'local_date' => $starts?->toDateString(),
            'local_from' => $starts?->format('H:i'),
            'local_to' => $ends?->format('H:i'),
            'lines' => $booking->priceLines->map(fn ($line) => [
                'local_from' => $line->starts_at?->timezone($timezone)->format('H:i'),
                'local_to' => $line->ends_at?->timezone($timezone)->format('H:i'),
                'price_per_hour' => $line->price_per_hour,
                'amount' => $line->amount,
            ])->values(),
        ];
    }
}
