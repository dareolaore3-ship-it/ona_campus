<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only people who belong to an institution reach institution services (documents, support, library). */
class EnsureInstitutionMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->university_id && $user->is_active, 403, 'This page is for members of an institution.');

        return $next($request);
    }
}
