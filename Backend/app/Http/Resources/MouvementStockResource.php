<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MouvementStock */
class MouvementStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_mouvement' => $this->id_mouvement,
            'type_mouvement' => $this->type_mouvement,
            'qte_mouvement' => $this->qte_mouvement,
            'date_mouvement' => $this->date_mouvement?->toIso8601String(),
            'motif' => $this->motif,
            'id_lot' => $this->id_lot,
            'cin_gestionnaire' => $this->cin_gestionnaire,
            'id_commande' => $this->id_commande,
            'lot' => new LotStockResource($this->whenLoaded('lot')),
        ];
    }
}
