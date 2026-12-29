<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenant
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $tenantId = $request->session()->get('current_tenant_id');
        $tenant = $tenantId
            ? $user->tenants()->where('tenants.id', $tenantId)->first()
            : $user->tenants()->orderBy('tenants.id')->first();

        if ($tenant === null) {
            return redirect()->route('onboarding.show');
        }

        $request->session()->put('current_tenant_id', $tenant->id);
        $this->context->set($tenant);
        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
