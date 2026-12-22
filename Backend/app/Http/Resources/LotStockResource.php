<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LotStock */
class LotStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_lot' => $this->id_lot,
            'numero_lot' => $this->numero_lot,
            'date_reception' => $this->date_reception?->toDateString(),
            'date_peremption' => $this->date_peremption?->toDateString(),
            'qte_initiale' => $this->qte_initiale,
            'qte_actuelle' => $this->qte_actuelle,
            'id_produit' => $this->id_produit,
            'cin_gestionnaire' => $this->cin_gestionnaire,
            'id_cmd_fourn' => $this->id_cmd_fourn,
            'produit' => new ProduitResource($this->whenLoaded('produit')),
            'mouvements' => MouvementStockResource::collection($this->whenLoaded('mouvements')),
        ];
    }
}
