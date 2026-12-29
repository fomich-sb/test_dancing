<?php

use App\Modules\Booking\Http\Controllers\AccountController;
use App\Modules\Booking\Http\Controllers\AdminBookingController;
use App\Modules\Booking\Http\Controllers\AdminDashboardController;
use App\Modules\Booking\Http\Controllers\CalendarController;
use App\Modules\Booking\Http\Controllers\HallController;
use App\Modules\Booking\Http\Controllers\PublicBookingController;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Integrations\Http\Controllers\MockCrmController;
use App\Modules\Pricing\Http\Controllers\TariffController;
use App\Modules\Tenancy\Http\Controllers\OnboardingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login/otp', [AuthController::class, 'requestOtp'])->name('login.otp');
    Route::post('/login/verify', [AuthController::class, 'verify'])->name('login.verify');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding/business', [OnboardingController::class, 'storeBusiness'])->name('onboarding.business');
    Route::post('/onboarding/hall', [OnboardingController::class, 'storeHall'])->name('onboarding.hall');

    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::post('/account/bookings/{booking}/cancel', [AccountController::class, 'cancel'])->name('account.bookings.cancel');
});

Route::middleware(['auth', 'tenant'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/halls', [HallController::class, 'index'])->name('halls.index');
    Route::post('/halls', [HallController::class, 'store'])->name('halls.store');
    Route::put('/halls/{hall}', [HallController::class, 'update'])->name('halls.update');
    Route::get('/calendar', CalendarController::class)->name('calendar');
    Route::get('/calendar/availability', [AdminBookingController::class, 'availability'])->name('calendar.availability');
    Route::post('/bookings', [AdminBookingController::class, 'store'])->name('bookings.store');
    Route::put('/bookings/{booking}', [AdminBookingController::class, 'update'])->name('bookings.update');
    Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/tariffs', [TariffController::class, 'index'])->name('tariffs.index');
    Route::post('/tariffs', [TariffController::class, 'store'])->name('tariffs.store');
    Route::delete('/tariffs/{tariff}', [TariffController::class, 'destroy'])->name('tariffs.destroy');
    Route::get('/integrations', [MockCrmController::class, 'show'])->name('integrations');
});

Route::middleware('public.tenant')->group(function () {
    Route::get('/b/{slug}', [PublicBookingController::class, 'show'])->name('public.booking');
    Route::post('/b/{slug}/bookings', [PublicBookingController::class, 'store'])
        ->middleware('auth')
        ->name('public.bookings.store');
});
