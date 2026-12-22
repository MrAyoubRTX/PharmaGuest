<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Facture */
class FactureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_facture' => $this->id_facture,
            'numero_facture' => $this->numero_facture,
            'date_emission' => $this->date_emission?->toDateString(),
            'montant_ht' => $this->montant_ht,
            'tva' => $this->tva,
            'montant_ttc' => $this->montant_ttc,
            'statut_facture' => $this->statut_facture,
            'mode_paiement' => $this->mode_paiement,
            'id_commande' => $this->id_commande,
            'commande' => new CommandeResource($this->whenLoaded('commande')),
        ];
    }
}
