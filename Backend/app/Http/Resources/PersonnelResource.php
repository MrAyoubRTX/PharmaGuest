<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Forme JSON d'un membre du personnel (RG02, RG03, RG69).
 *
 * Liste explicite des champs : mot_de_passe et son hash ne sont jamais exposés.
 *
 * @mixin \App\Models\Personnel
 */
class PersonnelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'cin' => $this->cin,
            'nom_personnel' => $this->nom_personnel,
            'prenom_personnel' => $this->prenom_personnel,
            'email_personnel' => $this->email_personnel,
            'tel_personnel' => $this->tel_personnel,
            'date_naissance' => $this->date_naissance?->toDateString(),
            'ville' => $this->ville,
            'adresse_personnel' => $this->adresse_personnel,
            'photo' => $this->photo,
            'role' => $this->role,
            'actif' => $this->actif,
            'date_creation' => $this->date_creation?->toIso8601String(),

            // RG69 : attribut propre au sous-type (héritage XT, une seule fiche par CIN).
            'details_role' => match ($this->role) {
                'ADMINISTRATEUR' => [
                    'date_nomination' => $this->administrateur?->date_nomination?->toDateString(),
                ],
                'PHARMACIEN' => [
                    'numero_inscription_ordre' => $this->pharmacien?->numero_inscription_ordre,
                ],
                'PREPARATEUR' => [
                    'numero_diplome' => $this->preparateur?->numero_diplome,
                ],
                'GESTIONNAIRE' => [
                    'depot_affecte' => $this->gestionnaireStock?->depot_affecte,
                ],
                default => null,
            },
        ];
    }
}
