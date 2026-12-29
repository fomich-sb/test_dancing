<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_price_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->unsignedInteger('price_per_hour');
            $table->unsignedInteger('amount');
            $table->timestamps();
        });

        $now = now();
        $tenants = DB::table('tenants')->pluck('id');

        foreach ($tenants as $tenantId) {
            $exists = DB::table('tariff_rules')->where('tenant_id', $tenantId)->exists();

            if ($exists) {
                continue;
            }

            DB::table('tariff_rules')->insert([
                'tenant_id' => $tenantId,
                'hall_id' => null,
                'weekday' => null,
                'time_from' => null,
                'time_to' => null,
                'min_duration_minutes' => null,
                'price_per_hour' => 1500,
                'priority' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_price_lines');
    }
};
