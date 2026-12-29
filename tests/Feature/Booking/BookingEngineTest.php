<?php

use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\Hall;
use App\Modules\Pricing\Models\TariffRule;
use App\Modules\Pricing\Services\PricingService;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bookingWorld(): array
{
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create(['timezone' => 'Europe/Moscow']);
    $tenant->users()->attach($user->id, ['role' => 'owner']);

    app(TenantContext::class)->set($tenant);

    $hall = Hall::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Зал А',
    ]);

    TariffRule::query()->create([
        'tenant_id' => $tenant->id,
        'price_per_hour' => 1500,
        'priority' => 0,
    ]);

    return [$user, $tenant, $hall];
}

it('splits price across tariff windows', function () {
    [, $tenant, $hall] = bookingWorld();

    TariffRule::query()->create([
        'tenant_id' => $tenant->id,
        'weekday' => 5,
        'time_from' => '18:00:00',
        'time_to' => '22:00:00',
        'price_per_hour' => 2000,
        'priority' => 0,
    ]);

    $starts = CarbonImmutable::parse('2027-01-08 17:00:00', 'Europe/Moscow')->utc();
    $ends = CarbonImmutable::parse('2027-01-08 20:00:00', 'Europe/Moscow')->utc();

    $quote = app(PricingService::class)->quote($hall, $starts, $ends);

    expect($quote['amount'])->toBe(5500)
        ->and($quote['lines'])->toHaveCount(2)
        ->and($quote['lines'][0]['amount'])->toBe(1500)
        ->and($quote['lines'][1]['amount'])->toBe(4000);
});

it('creates a booking and rejects an overlapping interval', function () {
    [$user, $tenant, $hall] = bookingWorld();

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenant->id])
        ->post('/admin/bookings', [
            'hall_id' => $hall->id,
            'starts_at' => '2027-01-08T17:00:00+03:00',
            'ends_at' => '2027-01-08T18:00:00+03:00',
            'customer_phone' => '+7 999 111-22-33',
        ])
        ->assertRedirect();

    expect(Booking::withoutGlobalScopes()->count())->toBe(1)
        ->and(Booking::withoutGlobalScopes()->first()->price_total)->toBe(1500);

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenant->id])
        ->from('/admin/calendar')
        ->post('/admin/bookings', [
            'hall_id' => $hall->id,
            'starts_at' => '2027-01-08T17:30:00+03:00',
            'ends_at' => '2027-01-08T18:30:00+03:00',
        ])
        ->assertRedirect('/admin/calendar')
        ->assertSessionHasErrors('starts_at');

    expect(Booking::withoutGlobalScopes()->count())->toBe(1);
});

it('frees the slot after cancellation', function () {
    [$user, $tenant, $hall] = bookingWorld();

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenant->id])
        ->post('/admin/bookings', [
            'hall_id' => $hall->id,
            'starts_at' => '2027-01-08T12:00:00+03:00',
            'ends_at' => '2027-01-08T13:00:00+03:00',
        ]);

    $booking = Booking::withoutGlobalScopes()->first();

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenant->id])
        ->post("/admin/bookings/{$booking->id}/cancel")
        ->assertRedirect();

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLED);

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenant->id])
        ->post('/admin/bookings', [
            'hall_id' => $hall->id,
            'starts_at' => '2027-01-08T12:00:00+03:00',
            'ends_at' => '2027-01-08T13:00:00+03:00',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Booking::withoutGlobalScopes()->where('status', Booking::STATUS_CONFIRMED)->count())->toBe(1);
});

it('rejects moving a booking onto an occupied slot', function () {
    [$user, $tenant, $hall] = bookingWorld();

    $this->actingAs($user)->withSession(['current_tenant_id' => $tenant->id]);

    $this->post('/admin/bookings', [
        'hall_id' => $hall->id,
        'starts_at' => '2027-01-08T10:00:00+03:00',
        'ends_at' => '2027-01-08T11:00:00+03:00',
    ]);
    $this->post('/admin/bookings', [
        'hall_id' => $hall->id,
        'starts_at' => '2027-01-08T12:00:00+03:00',
        'ends_at' => '2027-01-08T13:00:00+03:00',
    ]);

    $moving = Booking::withoutGlobalScopes()->orderBy('id')->first();

    $this->from('/admin/calendar')
        ->put("/admin/bookings/{$moving->id}", [
            'starts_at' => '2027-01-08T12:00:00+03:00',
            'ends_at' => '2027-01-08T13:00:00+03:00',
        ])
        ->assertRedirect('/admin/calendar')
        ->assertSessionHasErrors('starts_at');

    expect($moving->fresh()->starts_at->timezone('Europe/Moscow')->format('H:i'))->toBe('10:00');
});

it('rejects a booking outside the hall schedule', function () {
    [$user, $tenant, $hall] = bookingWorld();

    $this->actingAs($user)
        ->withSession(['current_tenant_id' => $tenant->id])
        ->from('/admin/calendar')
        ->post('/admin/bookings', [
            'hall_id' => $hall->id,
            'starts_at' => '2027-01-08T08:00:00+03:00',
            'ends_at' => '2027-01-08T09:00:00+03:00',
        ])
        ->assertRedirect('/admin/calendar')
        ->assertSessionHasErrors('starts_at');

    expect(Booking::withoutGlobalScopes()->count())->toBe(0);
});

it('does not allow a tenant to cancel another tenant booking', function () {
    [$userA, $tenantA] = bookingWorld();
    $userB = User::factory()->create();
    $tenantB = Tenant::factory()->create();
    $tenantB->users()->attach($userB->id, ['role' => 'owner']);

    app(TenantContext::class)->set($tenantB);
    $hallB = Hall::factory()->create(['tenant_id' => $tenantB->id]);
    TariffRule::query()->create([
        'tenant_id' => $tenantB->id,
        'price_per_hour' => 1500,
    ]);

    $this->actingAs($userB)
        ->withSession(['current_tenant_id' => $tenantB->id])
        ->post('/admin/bookings', [
            'hall_id' => $hallB->id,
            'starts_at' => '2027-01-08T14:00:00+03:00',
            'ends_at' => '2027-01-08T15:00:00+03:00',
        ]);

    $bookingB = Booking::withoutGlobalScopes()->first();

    $this->actingAs($userA)
        ->withSession(['current_tenant_id' => $tenantA->id])
        ->post("/admin/bookings/{$bookingB->id}/cancel")
        ->assertNotFound();

    expect($bookingB->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
});

it('lets a client book from the public link and cancel in the cabinet', function () {
    [, $tenant, $hall] = bookingWorld();
    $client = User::factory()->create(['phone' => '79990001122']);

    $this->actingAs($client)
        ->post("/b/{$tenant->slug}/bookings", [
            'hall_id' => $hall->id,
            'starts_at' => '2027-01-08T16:00:00+03:00',
            'ends_at' => '2027-01-08T17:00:00+03:00',
        ])
        ->assertRedirect(route('account.show'));

    $booking = Booking::withoutGlobalScopes()->first();

    expect($booking)->not->toBeNull()
        ->and($booking->user_id)->toBe($client->id)
        ->and($booking->source)->toBe('public');

    $this->actingAs($client)
        ->get('/account')
        ->assertOk();

    $this->actingAs($client)
        ->post("/account/bookings/{$booking->id}/cancel")
        ->assertRedirect();

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLED);
});
