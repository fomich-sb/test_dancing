<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\Hall;
use App\Modules\Pricing\Models\TariffRule;
use App\Modules\Tenancy\Support\TenantContext;

class HallProvisioner
{
    public function __construct(private TenantContext $context) {}

    public function create(string $name, ?string $description = null): Hall
    {
        $hall = Hall::query()->create([
            'name' => $name,
            'description' => $description,
            'is_active' => true,
        ]);

        foreach (range(0, 6) as $weekday) {
            $hall->schedules()->create([
                'weekday' => $weekday,
                'opens_at' => '10:00:00',
                'closes_at' => '22:00:00',
            ]);
        }

        $this->ensureDefaultTariff();

        return $hall;
    }

    public function ensureDefaultTariff(): void
    {
        $tenantId = $this->context->id();

        if ($tenantId === null) {
            return;
        }

        $exists = TariffRule::query()->exists();

        if ($exists) {
            return;
        }

        TariffRule::query()->create([
            'tenant_id' => $tenantId,
            'price_per_hour' => (int) config('booking.default_price_per_hour', 1500),
            'priority' => 0,
        ]);
    }
}
