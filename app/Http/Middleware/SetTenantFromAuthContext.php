<?php
// ============================================================================
// FILE: app/Http/Middleware/SetTenantFromAuthContext.php
// ============================================================================
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetTenantFromAuthContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && !$request->is('api/*')) {
            return $next($request);
        }

        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $userId = (int) ($request->attributes->get('user_id') ?? 0);

        if ($companyId <= 0 || $userId <= 0) {
            return response()->json(['message' => 'Tenant not resolved (company_id missing).'], 401);
        }

        app()->instance('tenant.company_id', $companyId);
        app()->instance('tenant.user_id', $userId);

        return $next($request);
    }
}