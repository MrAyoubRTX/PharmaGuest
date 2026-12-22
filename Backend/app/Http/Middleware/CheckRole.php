<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias « role » : role:PHARMACIEN ou role:ADMINISTRATEUR,PHARMACIEN (RG07, RG68, §7.9).
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! in_array($request->user()?->role, $roles, true)) {
            return response()->json([
                'message' => 'Accès refusé : cette action est réservée au rôle '.implode(' ou ', $roles).'.',
                'data' => null,
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        return $next($request);
    }
}
