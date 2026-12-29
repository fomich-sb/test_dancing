<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Hall;
use App\Modules\Booking\Services\AvailabilityService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Tenancy\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicBookingController extends Controller
{
    public function show(Request $request, TenantContext $context, AvailabilityService $availability): Response
    {
        $tenant = $context->require();
        $timezone = $tenant->timezone ?: 'Europe/Moscow';
        $halls = Hall::query()
            ->with('schedules')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $hallId = $request->integer('hall_id') ?: $halls->first()?->id;
        $date = $request->string('date')->toString() ?: now($timezone)->toDateString();
        $duration = $request->integer('duration_minutes') ?: (int) config('booking.default_duration_minutes', 60);
        $hall = $halls->firstWhere('id', $hallId);
        $slots = $hall ? $availability->slots($hall, $date, $duration) : [];

        return Inertia::render('Public/Booking', [
            'tenant' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'halls' => $halls->map(fn (Hall $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
            ]),
            'filters' => [
                'hall_id' => $hallId,
                'date' => $date,
                'duration_minutes' => $duration,
            ],
            'slots' => $slots,
            'authenticated' => $request->user() !== null,
        ]);
    }

    public function store(Request $request, BookingService $bookings): RedirectResponse
    {
        $validated = $request->validate([
            'hall_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $booking = $bookings->create([
            'hall_id' => $validated['hall_id'],
            'starts_at' => CarbonImmutable::parse($validated['starts_at'])->toIso8601String(),
            'ends_at' => CarbonImmutable::parse($validated['ends_at'])->toIso8601String(),
            'customer_phone' => $request->user()?->phone,
            'source' => 'public',
        ], $request->user());

        return redirect()
            ->route('account.show')
            ->with('status', 'Бронь подтверждена на сумму '.$booking->price_total.' ₽.');
    }
}
