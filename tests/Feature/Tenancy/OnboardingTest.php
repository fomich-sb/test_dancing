<?php

use App\Models\User;
use App\Modules\Booking\Models\Hall;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a tenant and the first hall during onboarding', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/onboarding/business', ['name' => 'Север Dance'])
        ->assertRedirect(route('onboarding.show'));

    $tenant = Tenant::query()->first();

    expect($tenant)->not->toBeNull()
        ->and($tenant->name)->toBe('Север Dance')
        ->and($user->fresh()->belongsToTenant($tenant->id))->toBeTrue();

    $this->actingAs($user)
        ->post('/onboarding/hall', ['name' => 'Зал А'])
        ->assertRedirect(route('admin.dashboard'));

    $hall = Hall::withoutGlobalScopes()->first();

    expect($hall)->not->toBeNull()
        ->and($hall->name)->toBe('Зал А')
        ->and($hall->tenant_id)->toBe($tenant->id)
        ->and($hall->schedules()->count())->toBe(7);
});
