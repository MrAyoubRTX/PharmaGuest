<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Une session Sanctum valide, vue par l'administrateur.
 *
 * Liste explicite : jamais l'id du jeton (partie « id| » du jeton), son hash, ses droits,
 * ni les coordonnées du membre (e-mail, téléphone).
 *
 * @mixin \Laravel\Sanctum\PersonalAccessToken
 */
class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'cin' => $this->tokenable?->cin,
            'nom_personnel' => $this->tokenable?->nom_personnel,
            'prenom_personnel' => $this->tokenable?->prenom_personnel,
            'role' => $this->tokenable?->role,
            'cree_le' => $this->created_at?->toIso8601String(),
            'derniere_utilisation' => $this->last_used_at?->toIso8601String(),
            // Calculée en SQL par SystemeService::listeSessions() ; convertie au format ISO 8601.
            'expire_le' => $this->expire_le ? Carbon::parse($this->expire_le)->toIso8601String() : null,
        ];
    }
}
