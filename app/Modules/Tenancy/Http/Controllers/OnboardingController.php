<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Services\HallProvisioner;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->tenants()->exists() && $user->tenants()->first()?->halls()->exists()) {
            return redirect()->route('admin.dashboard');
        }

        $tenant = $user->tenants()->orderBy('tenants.id')->first();

        return Inertia::render('Onboarding/Index', [
            'tenant' => $tenant,
            'step' => $tenant ? 'hall' : 'business',
        ]);
    }

    public function storeBusiness(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $user = $request->user();

        $tenant = DB::transaction(function () use ($user, $validated) {
            $tenant = Tenant::query()->create([
                'name' => $validated['name'],
                'timezone' => 'Europe/Moscow',
            ]);

            $tenant->users()->attach($user->id, ['role' => 'owner']);

            return $tenant;
        });

        $request->session()->put('current_tenant_id', $tenant->id);

        return redirect()->route('onboarding.show');
    }

    public function storeHall(Request $request, TenantContext $context, HallProvisioner $halls): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $tenant = $user->tenants()->orderBy('tenants.id')->firstOrFail();
        $context->set($tenant);

        DB::transaction(function () use ($halls, $validated) {
            $halls->create($validated['name']);
        });

        $request->session()->put('current_tenant_id', $tenant->id);

        return redirect()->route('admin.dashboard');
    }
}
