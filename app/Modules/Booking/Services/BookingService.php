<?php

namespace App\Modules\Booking\Services;

use App\Models\User;
use App\Modules\Booking\Exceptions\BookingConflictException;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\Hall;
use App\Modules\Integrations\Models\OutboxEvent;
use App\Modules\Pricing\Services\PricingService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing,
    ) {}

    /**
     * @return array{available: bool, amount: int, currency: string, lines: list<array<string, mixed>>}
     */
    public function quote(Hall $hall, CarbonInterface $startsAt, CarbonInterface $endsAt, ?int $ignoreBookingId = null): array
    {
        $price = $this->pricing->quote($hall, $startsAt, $endsAt);
        $available = true;

        try {
            $this->availability->assertBookable($hall, $startsAt, $endsAt, $ignoreBookingId);
        } catch (ValidationException|BookingConflictException) {
            $available = false;
        }

        return [
            'available' => $available,
            ...$price,
        ];
    }

    /**
     * @param  array{hall_id: int, starts_at: string, ends_at: string, customer_phone?: string|null, source?: string, idempotency_key?: string|null}  $payload
     */
    public function create(array $payload, ?User $user = null): Booking
    {
        if (! empty($payload['idempotency_key'])) {
            $existing = Booking::query()
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $hall = Hall::query()->with('schedules')->findOrFail($payload['hall_id']);
        $startsAt = CarbonImmutable::parse($payload['starts_at'])->utc();
        $endsAt = CarbonImmutable::parse($payload['ends_at'])->utc();

        try {
            return DB::transaction(function () use ($hall, $startsAt, $endsAt, $payload, $user) {
                Hall::query()->whereKey($hall->id)->lockForUpdate()->first();

                $this->availability->assertBookable($hall, $startsAt, $endsAt);
                $quote = $this->pricing->quote($hall, $startsAt, $endsAt);

                $booking = Booking::query()->create([
                    'hall_id' => $hall->id,
                    'user_id' => $user?->id,
                    'customer_phone' => $payload['customer_phone'] ?? $user?->phone,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => Booking::STATUS_CONFIRMED,
                    'price_total' => $quote['amount'],
                    'source' => $payload['source'] ?? 'admin',
                    'idempotency_key' => $payload['idempotency_key'] ?? null,
                ]);

                $this->syncPriceLines($booking, $quote['lines']);
                $this->recordEvent('booking.created', $booking);

                return $booking->load(['hall', 'priceLines']);
            });
        } catch (QueryException $exception) {
            if ($this->isOverlapViolation($exception)) {
                throw new BookingConflictException;
            }

            throw $exception;
        }
    }

    public function reschedule(Booking $booking, CarbonInterface $startsAt, CarbonInterface $endsAt): Booking
    {
        if (! $booking->occupiesSlot()) {
            throw ValidationException::withMessages([
                'starts_at' => 'Перенести можно только активную бронь.',
            ]);
        }

        $hall = Hall::query()->with('schedules')->findOrFail($booking->hall_id);
        $startsAt = CarbonImmutable::parse($startsAt)->utc();
        $endsAt = CarbonImmutable::parse($endsAt)->utc();

        try {
            return DB::transaction(function () use ($booking, $hall, $startsAt, $endsAt) {
                Hall::query()->whereKey($hall->id)->lockForUpdate()->first();

                $this->availability->assertBookable($hall, $startsAt, $endsAt, $booking->id);
                $quote = $this->pricing->quote($hall, $startsAt, $endsAt);

                $booking->update([
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'price_total' => $quote['amount'],
                ]);

                $booking->priceLines()->delete();
                $this->syncPriceLines($booking, $quote['lines']);
                $this->recordEvent('booking.updated', $booking->fresh());

                return $booking->fresh(['hall', 'priceLines']);
            });
        } catch (QueryException $exception) {
            if ($this->isOverlapViolation($exception)) {
                throw new BookingConflictException;
            }

            throw $exception;
        }
    }

    public function cancel(Booking $booking): Booking
    {
        if ($booking->status === Booking::STATUS_CANCELLED) {
            return $booking;
        }

        return DB::transaction(function () use ($booking) {
            $booking->update(['status' => Booking::STATUS_CANCELLED]);
            $this->recordEvent('booking.cancelled', $booking->fresh());

            return $booking->fresh(['hall', 'priceLines']);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function syncPriceLines(Booking $booking, array $lines): void
    {
        foreach ($lines as $line) {
            $booking->priceLines()->create([
                'tariff_rule_id' => $line['tariff_rule_id'],
                'starts_at' => $line['starts_at'],
                'ends_at' => $line['ends_at'],
                'price_per_hour' => $line['price_per_hour'],
                'amount' => $line['amount'],
            ]);
        }
    }

    private function recordEvent(string $type, Booking $booking): void
    {
        OutboxEvent::record($type, [
            'booking_id' => $booking->id,
            'hall_id' => $booking->hall_id,
            'starts_at' => $booking->starts_at?->toIso8601String(),
            'ends_at' => $booking->ends_at?->toIso8601String(),
            'status' => $booking->status,
            'price_total' => $booking->price_total,
            'customer_phone' => $booking->customer_phone,
        ]);
    }

    private function isOverlapViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        return $sqlState === '23P01' || str_contains($exception->getMessage(), 'bookings_no_overlap');
    }
}
