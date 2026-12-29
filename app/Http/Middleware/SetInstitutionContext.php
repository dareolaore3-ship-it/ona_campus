<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds the signed-in user's institution as the request tenant and blocks
 * members of institutions that are inactive or suspended.
 */
class SetInstitutionContext
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isSuperAdmin() && $user->university_id) {
            $institution = $user->university()->withTrashed()->first();

            if (! $institution || $institution->trashed() || $institution->status !== 'active') {
                Auth::guard('web')->logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login')->withErrors([
                    'identifier' => 'Your institution\'s account is not active. Please contact your institution administrator.',
                ]);
            }

            $this->tenant->set((int) $user->university_id);
        }

        try {
            return $next($request);
        } finally {
            // The container outlives a request in tests and long-running workers.
            $this->tenant->clear();
        }
    }
}
