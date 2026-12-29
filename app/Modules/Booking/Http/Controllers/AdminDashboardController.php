<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Hall;
use App\Modules\Tenancy\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(TenantContext $context): Response
    {
        $tenant = $context->require();

        return Inertia::render('Admin/Dashboard', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'public_url' => url('/b/'.$tenant->slug),
            ],
            'halls' => Hall::query()
                ->with('schedules')
                ->orderBy('name')
                ->get()
                ->map(fn (Hall $hall) => [
                    'id' => $hall->id,
                    'name' => $hall->name,
                    'is_active' => $hall->is_active,
                    'schedules' => $hall->schedules,
                ]),
        ]);
    }
}
