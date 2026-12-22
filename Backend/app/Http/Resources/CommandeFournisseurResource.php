<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\CommandeFournisseur */
class CommandeFournisseurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_cmd_fourn' => $this->id_cmd_fourn,
            'date_cmd_fourn' => $this->date_cmd_fourn?->toDateString(),
            'date_livraison_prevue' => $this->date_livraison_prevue?->toDateString(),
            'statut_cmd_fourn' => $this->statut_cmd_fourn,
            'montant_cmd_fourn' => $this->montant_cmd_fourn,
            'qte_commandee' => $this->qte_commandee,
            'id_fournisseur' => $this->id_fournisseur,
            'id_produit' => $this->id_produit,
            'cin_gestionnaire' => $this->cin_gestionnaire,
            'fournisseur' => new FournisseurResource($this->whenLoaded('fournisseur')),
            'produit' => new ProduitResource($this->whenLoaded('produit')),
            'lots' => LotStockResource::collection($this->whenLoaded('lots')),
        ];
    }
}
