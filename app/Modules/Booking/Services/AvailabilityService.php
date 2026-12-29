<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Exceptions\BookingConflictException;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\Hall;
use App\Modules\Pricing\Services\PricingService;
use App\Modules\Tenancy\Support\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    public function __construct(
        private TenantContext $context,
        private PricingService $pricing,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function slots(Hall $hall, string $date, int $durationMinutes, ?int $ignoreBookingId = null): array
    {
        $this->assertDuration($durationMinutes);

        $tenant = $this->context->require();
        $timezone = $tenant->timezone ?: 'Europe/Moscow';
        $day = CarbonImmutable::parse($date, $timezone)->startOfDay();
        $schedule = $hall->schedules->firstWhere('weekday', $day->dayOfWeek);

        if ($schedule === null || ! $hall->is_active) {
            return [];
        }

        $opens = $day->setTimeFromTimeString(substr((string) $schedule->opens_at, 0, 8));
        $closes = $day->setTimeFromTimeString(substr((string) $schedule->closes_at, 0, 8));
        $step = (int) config('booking.slot_minutes', 30);
        $slots = [];

        for ($cursor = $opens; $cursor->addMinutes($durationMinutes)->lessThanOrEqualTo($closes); $cursor = $cursor->addMinutes($step)) {
            $slotEnd = $cursor->addMinutes($durationMinutes);
            $available = $this->isAvailable($hall, $cursor->utc(), $slotEnd->utc(), $ignoreBookingId);
            $price = null;

            try {
                $price = $this->pricing->quote($hall, $cursor->utc(), $slotEnd->utc())['amount'];
            } catch (ValidationException) {
                $available = false;
            }

            $slots[] = [
                'starts_at' => $cursor->utc()->toIso8601String(),
                'ends_at' => $slotEnd->utc()->toIso8601String(),
                'local_from' => $cursor->format('H:i'),
                'local_to' => $slotEnd->format('H:i'),
                'available' => $available && $cursor->greaterThanOrEqualTo(now($timezone)),
                'price' => $price,
            ];
        }

        return $slots;
    }

    public function assertBookable(
        Hall $hall,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?int $ignoreBookingId = null,
    ): void {
        $tenant = $this->context->require();
        $timezone = $tenant->timezone ?: 'Europe/Moscow';
        $localStart = CarbonImmutable::parse($startsAt)->timezone($timezone);
        $localEnd = CarbonImmutable::parse($endsAt)->timezone($timezone);
        $duration = $localStart->diffInMinutes($localEnd);
        $step = (int) config('booking.slot_minutes', 30);

        $this->assertDuration($duration);

        if ($duration % $step !== 0) {
            throw ValidationException::withMessages([
                'starts_at' => 'Длительность должна быть кратна '.$step.' минутам.',
            ]);
        }

        if (! $localStart->isSameDay($localEnd)) {
            throw ValidationException::withMessages([
                'starts_at' => 'Бронь должна укладываться в один день.',
            ]);
        }

        if (! $hall->is_active) {
            throw ValidationException::withMessages([
                'hall_id' => 'Зал сейчас недоступен.',
            ]);
        }

        $schedule = $hall->schedules->firstWhere('weekday', $localStart->dayOfWeek);

        if ($schedule === null) {
            throw ValidationException::withMessages([
                'starts_at' => 'В этот день зал закрыт.',
            ]);
        }

        $opens = substr((string) $schedule->opens_at, 0, 8);
        $closes = substr((string) $schedule->closes_at, 0, 8);

        if ($localStart->format('H:i:s') < $opens || $localEnd->format('H:i:s') > $closes) {
            throw ValidationException::withMessages([
                'starts_at' => 'Интервал выходит за расписание зала.',
            ]);
        }

        if (! $this->isAvailable($hall, $localStart->utc(), $localEnd->utc(), $ignoreBookingId)) {
            throw new BookingConflictException;
        }
    }

    public function isAvailable(
        Hall $hall,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?int $ignoreBookingId = null,
    ): bool {
        return ! Booking::query()
            ->occupying()
            ->where('hall_id', $hall->id)
            ->when($ignoreBookingId, fn ($query) => $query->where('id', '!=', $ignoreBookingId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }

    private function assertDuration(int $durationMinutes): void
    {
        $step = (int) config('booking.slot_minutes', 30);

        if ($durationMinutes < $step) {
            throw ValidationException::withMessages([
                'duration_minutes' => 'Минимальная длительность — '.$step.' минут.',
            ]);
        }
    }
}
