<?php

namespace Database\Factories;

use App\Modules\Booking\Models\Hall;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hall>
 */
class HallFactory extends Factory
{
    protected $model = Hall::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => 'Зал '.fake()->unique()->numberBetween(1, 99),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Hall $hall): void {
            foreach (range(0, 6) as $weekday) {
                $hall->schedules()->create([
                    'weekday' => $weekday,
                    'opens_at' => '10:00:00',
                    'closes_at' => '22:00:00',
                ]);
            }
        });
    }
}
