<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Client */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_client' => $this->id_client,
            'nom_client' => $this->nom_client,
            'prenom_client' => $this->prenom_client,
            'tel_client' => $this->tel_client,
            'email_client' => $this->email_client,
            'adresse_client' => $this->adresse_client,
            'ordonnances' => OrdonnanceResource::collection($this->whenLoaded('ordonnances')),
            'commandes' => CommandeResource::collection($this->whenLoaded('commandes')),
        ];
    }
}
