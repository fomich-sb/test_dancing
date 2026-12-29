<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Booking\Support\BookingPresenter;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function show(Request $request, BookingPresenter $presenter): Response
    {
        $bookings = Booking::withoutGlobalScopes()
            ->with([
                'hall' => fn ($query) => $query->withoutGlobalScopes(),
                'priceLines',
                'tenant',
            ])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('starts_at')
            ->get()
            ->map(fn (Booking $booking) => $presenter->one($booking));

        return Inertia::render('Account/Index', [
            'bookings' => $bookings,
        ]);
    }

    public function cancel(Request $request, int $booking, BookingService $bookings, TenantContext $context): RedirectResponse
    {
        $model = Booking::withoutGlobalScopes()
            ->where('user_id', $request->user()->id)
            ->findOrFail($booking);

        $context->set($model->tenant);
        $bookings->cancel($model);

        return back()->with('status', 'Бронь отменена.');
    }
}
