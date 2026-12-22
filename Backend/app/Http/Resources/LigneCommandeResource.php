<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Une ligne de commande : un Produit chargé par Commande::produits(),
 * la quantité et le prix unitaire viennent de la table pivot ligne_commande.
 *
 * @mixin \App\Models\Produit
 */
class LigneCommandeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_produit' => $this->id_produit,
            'qte_vendue' => $this->pivot->qte_vendue,
            'prix_unitaire' => $this->pivot->prix_unitaire,
            'produit' => new ProduitResource($this->resource),
        ];
    }
}
