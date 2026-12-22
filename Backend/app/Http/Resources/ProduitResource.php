<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Produit */
class ProduitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_produit' => $this->id_produit,
            'nom_commercial' => $this->nom_commercial,
            'type_produit' => $this->type_produit,
            'forme' => $this->forme,
            'dosage' => $this->dosage,
            'prix_achat' => $this->prix_achat,
            'prix_vente' => $this->prix_vente,
            'seuil_alerte' => $this->seuil_alerte,
            'ordonnance_obligatoire' => $this->ordonnance_obligatoire,
            'id_categorie' => $this->id_categorie,
            'categorie' => new CategorieResource($this->whenLoaded('categorie')),
        ];
    }
}
