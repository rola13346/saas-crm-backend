<?php

namespace App\Modules\Company\Presentation\Http\Middleware;

use App\Modules\Company\Infrastructure\Models\Tenant;
use App\Modules\Company\Infrastructure\States\Active;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;

class InitializeActiveTenant extends InitializeTenancyBySubdomain
{
    public function initializeTenancy(
        $request,
        $next,
        ...$resolverArguments
    ) {
        try {
            $tenant = $this->resolver->resolve(
                ...$resolverArguments
            );
        } catch (TenantCouldNotBeIdentifiedException $exception) {
            return response()->json([
                'message' => 'Company not found.',
            ], 404);
        }

        if (
            ! ($tenant instanceof Tenant)
            || ! ($tenant->status instanceof Active)
        ) {
            return response()->json([
                'message' => 'Company is not ready.',
            ], 403);
        }

        $this->tenancy->initialize($tenant);

        return $next($request);
    }
}
