<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias « compte.actif » : refuse l'accès à un compte désactivé (RG06, O02),
 * même si son jeton est encore valide. Placé après auth:sanctum.
 */
class CompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $personnel = $request->user();

        if ($personnel && ! $personnel->actif) {
            // Le jeton présenté ne doit plus servir : on le révoque.
            $token = $personnel->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return response()->json([
                'message' => 'Ce compte est désactivé. Contactez un administrateur.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
