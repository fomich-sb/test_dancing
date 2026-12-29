<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('logs in with the prototype otp code', function () {
    $this->post('/login/otp', ['phone' => '+7 999 123-45-67'])
        ->assertRedirect();

    $this->post('/login/verify', [
        'phone' => '+7 999 123-45-67',
        'code' => '0000',
    ])->assertRedirect(route('onboarding.show'));

    $this->assertAuthenticated();
    expect(User::query()->where('phone', '79991234567')->exists())->toBeTrue();
});

it('rejects an invalid otp code', function () {
    $this->post('/login/otp', ['phone' => '79991234567']);

    $this->from('/login')->post('/login/verify', [
        'phone' => '79991234567',
        'code' => '1111',
    ])->assertRedirect('/login');

    $this->assertGuest();
});
