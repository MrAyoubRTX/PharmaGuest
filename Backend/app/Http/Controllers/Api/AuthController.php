<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\PersonnelResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Authentification par jetons Sanctum (O02 « Se connecter », RG07, RG68).
 *
 * Réponses au format { message, data } via le trait ApiResponse (UTF-8 non échappé) ;
 * le membre est mis en forme par PersonnelResource.
 */
class AuthController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/v1/auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        // Provider Eloquent « personnel » (config/auth.php) : recherche par email_personnel.
        $provider = Auth::createUserProvider('personnel');

        /** @var \App\Models\Personnel|null $personnel */
        $personnel = $provider->retrieveByCredentials([
            'email_personnel' => $credentials['email_personnel'],
        ]);

        // Vérifie le mot de passe contre le hash de la colonne mot_de_passe.
        // Même message si l'e-mail est inconnu ou le mot de passe faux : on ne révèle pas
        // quels e-mails existent.
        if (! $personnel || ! $provider->validateCredentials($personnel, ['password' => $credentials['mot_de_passe']])) {
            return $this->repondre(null, 'Identifiants incorrects.', 401);
        }

        // O02 : seul un compte actif peut se connecter (RG06).
        if (! $personnel->actif) {
            return $this->repondre(null, 'Ce compte est désactivé. Contactez un administrateur.', 403);
        }

        // Expiration explicite, alignée sur config('sanctum.expiration') (480 min).
        $expiresAt = now()->addMinutes((int) config('sanctum.expiration'));
        $token = $personnel->createToken('pharmagest-api', ['*'], $expiresAt);

        return $this->repondre([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'personnel' => (new PersonnelResource($personnel))->resolve(),
        ], 'Connexion réussie.');
    }

    /**
     * POST /api/v1/auth/logout — révoque uniquement le jeton de la requête.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        // Avec un jeton Bearer, c'est un PersonalAccessToken (ligne en base) : on le supprime.
        // Les autres jetons du membre (autres appareils) restent valides.
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->repondre(null, 'Déconnexion réussie.');
    }

    /**
     * GET /api/v1/auth/me — le membre connecté.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->repondre(new PersonnelResource($request->user()), 'Membre connecté.');
    }
}
