<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compte\ChangerMotDePasseRequest;
use App\Http\Requests\Compte\UpdateMonCompteRequest;
use App\Http\Resources\PersonnelResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * « Mon compte » — tout le personnel (RG85 à RG87, O03, O04).
 */
class MonCompteController extends Controller
{
    use ApiResponse;

    public function show(Request $request): JsonResponse
    {
        return $this->repondre(new PersonnelResource($request->user()), 'Mon compte.');
    }

    public function update(UpdateMonCompteRequest $request): JsonResponse
    {
        $personnel = $request->user();
        $personnel->update($request->validated());

        return $this->repondre(new PersonnelResource($personnel->refresh()), 'Compte mis à jour.');
    }

    /**
     * O04 — Changer son mot de passe (RG86).
     *
     * Choix de sécurité (non imposé par le cahier des charges, validé) : après le changement,
     * toutes les AUTRES sessions du membre (jetons Sanctum) sont révoquées ; la session courante
     * reste ouverte. Une personne ayant obtenu un jeton avant le changement perd donc l'accès,
     * comme lors d'une réinitialisation (O05) ou d'une désactivation (O06).
     */
    public function changerMotDePasse(ChangerMotDePasseRequest $request): JsonResponse
    {
        $personnel = $request->user();
        $personnel->update(['mot_de_passe' => $request->validated('nouveau_mot_de_passe')]);
        $personnel->tokens()->whereKeyNot($personnel->currentAccessToken()->getKey())->delete();

        return $this->repondre(null, 'Mot de passe modifié.');
    }
}
