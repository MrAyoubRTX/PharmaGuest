<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Une préparation : un Produit chargé par Commande::produitsPrepares(),
 * le préparateur et la date viennent de la table pivot preparer.
 *
 * @mixin \App\Models\Produit
 */
class PreparationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $date = $this->pivot->date_preparation;

        return [
            'id_commande' => $this->pivot->id_commande,
            'id_produit' => $this->id_produit,
            'cin_preparateur' => $this->pivot->cin_preparateur,
            // Un pivot n'a pas de cast : la date brute est convertie au même format ISO 8601 qu'ailleurs.
            'date_preparation' => $date ? Carbon::parse($date)->toIso8601String() : null,
        ];
    }
}
