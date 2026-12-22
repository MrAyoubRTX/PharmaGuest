<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Commande */
class CommandeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_commande' => $this->id_commande,
            'date_commande' => $this->date_commande?->toIso8601String(),
            'statut_commande' => $this->statut_commande,
            'montant_commande' => $this->montant_commande,
            'id_client' => $this->id_client,
            'cin_pharmacien' => $this->cin_pharmacien,
            'id_ordonnance' => $this->id_ordonnance,
            'date_remise' => $this->date_remise?->toIso8601String(),
            'cin_pharmacien_remise' => $this->cin_pharmacien_remise,
            'client' => new ClientResource($this->whenLoaded('client')),
            'ordonnance' => new OrdonnanceResource($this->whenLoaded('ordonnance')),
            'lignes' => LigneCommandeResource::collection($this->whenLoaded('produits')),
            'preparations' => PreparationResource::collection($this->whenLoaded('produitsPrepares')),
            'facture' => new FactureResource($this->whenLoaded('facture')),
        ];
    }
}
