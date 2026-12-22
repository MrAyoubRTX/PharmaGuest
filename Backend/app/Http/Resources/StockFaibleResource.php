<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\StockFaible */
class StockFaibleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_produit' => $this->id_produit,
            'nom_commercial' => $this->nom_commercial,
            'seuil_alerte' => $this->seuil_alerte,
            'stock_disponible' => $this->stock_disponible,
        ];
    }
}
