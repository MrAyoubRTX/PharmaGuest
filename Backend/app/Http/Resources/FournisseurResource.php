<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Fournisseur */
class FournisseurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_fournisseur' => $this->id_fournisseur,
            'raison_sociale' => $this->raison_sociale,
            'contact' => $this->contact,
            'tel_fournisseur' => $this->tel_fournisseur,
            'email_fournisseur' => $this->email_fournisseur,
            'adresse_fournisseur' => $this->adresse_fournisseur,
        ];
    }
}
