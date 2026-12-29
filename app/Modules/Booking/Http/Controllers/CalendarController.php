<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\Hall;
use App\Modules\Booking\Support\BookingPresenter;
use App\Modules\Tenancy\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __invoke(Request $request, TenantContext $context, BookingPresenter $presenter): Response
    {
        $tenant = $context->require();
        $timezone = $tenant->timezone ?: 'Europe/Moscow';
        $date = $request->string('date')->toString() ?: now($timezone)->toDateString();
        $day = CarbonImmutable::parse($date, $timezone)->startOfDay();

        $halls = Hall::query()->with('schedules')->orderBy('name')->get();
        $bookings = Booking::query()
            ->with(['hall', 'priceLines', 'tenant'])
            ->where('starts_at', '<', $day->addDay()->utc())
            ->where('ends_at', '>', $day->utc())
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Booking $booking) => $presenter->one($booking));

        return Inertia::render('Admin/Calendar', [
            'date' => $day->toDateString(),
            'halls' => $halls->map(fn (Hall $hall) => [
                'id' => $hall->id,
                'name' => $hall->name,
                'is_active' => $hall->is_active,
            ]),
            'bookings' => $bookings,
            'slotMinutes' => (int) config('booking.slot_minutes', 30),
        ]);
    }
}
