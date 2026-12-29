<?php

use App\Models\User;
use App\Modules\Booking\Models\Hall;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('does not allow a tenant to update another tenant hall', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $tenantA->users()->attach($userA->id, ['role' => 'owner']);
    $tenantB->users()->attach($userB->id, ['role' => 'owner']);

    $hallB = Hall::withoutGlobalScopes()->create([
        'tenant_id' => $tenantB->id,
        'name' => 'Чужой зал',
        'is_active' => true,
    ]);

    $this->actingAs($userA)
        ->withSession(['current_tenant_id' => $tenantA->id])
        ->put("/admin/halls/{$hallB->id}", [
            'name' => 'Взломанный зал',
            'description' => null,
            'is_active' => true,
            'opens_at' => '10:00',
            'closes_at' => '22:00',
        ])
        ->assertNotFound();

    expect($hallB->fresh()->name)->toBe('Чужой зал');
});
