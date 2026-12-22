<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Ordonnance */
class OrdonnanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_ordonnance' => $this->id_ordonnance,
            'medecin_prescripteur' => $this->medecin_prescripteur,
            'date_ordonnance' => $this->date_ordonnance?->toDateString(),
            'statut_ordonnance' => $this->statut_ordonnance,
            'id_client' => $this->id_client,
            'cin_pharmacien' => $this->cin_pharmacien,
            'client' => new ClientResource($this->whenLoaded('client')),
        ];
    }
}
