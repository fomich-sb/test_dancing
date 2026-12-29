<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\Hall;
use App\Modules\Booking\Services\AvailabilityService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Identity\Services\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    public function store(Request $request, BookingService $bookings, PhoneNormalizer $phones): RedirectResponse
    {
        $validated = $request->validate([
            'hall_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'customer_phone' => ['nullable', 'string', 'max:32'],
        ]);

        $phone = $validated['customer_phone'] ?? null;

        if ($phone) {
            $phone = $phones->normalize($phone);
        }

        $bookings->create([
            'hall_id' => $validated['hall_id'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'customer_phone' => $phone,
            'source' => 'admin',
        ], $request->user());

        return back()->with('status', 'Бронь создана.');
    }

    public function update(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $bookings->reschedule(
            $booking,
            CarbonImmutable::parse($validated['starts_at']),
            CarbonImmutable::parse($validated['ends_at']),
        );

        return back()->with('status', 'Бронь перенесена.');
    }

    public function cancel(Booking $booking, BookingService $bookings): RedirectResponse
    {
        $bookings->cancel($booking);

        return back()->with('status', 'Бронь отменена.');
    }

    public function availability(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = $request->validate([
            'hall_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer'],
        ]);

        $hall = Hall::query()->with('schedules')->findOrFail($validated['hall_id']);

        return response()->json([
            'slots' => $availability->slots(
                $hall,
                $validated['date'],
                (int) ($validated['duration_minutes'] ?? config('booking.default_duration_minutes', 60)),
            ),
        ]);
    }
}
