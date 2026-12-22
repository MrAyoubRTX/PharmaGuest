<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/**
 * O15 — Créer une commande EN_ATTENTE avec ses lignes (RG41 à RG49).
 * Le prix unitaire n'est pas saisi : il est copié du prix de vente du produit.
 */
class StoreCommandeRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'id_client' => ['required', 'integer', 'exists:client,id_client'],
            'id_ordonnance' => ['nullable', 'integer', 'exists:ordonnance,id_ordonnance'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.id_produit' => ['required', 'integer', 'distinct', 'exists:produit,id_produit'],
            'lignes.*.qte_vendue' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id_client' => 'client', 'id_ordonnance' => 'ordonnance', 'lignes' => 'lignes',
            'lignes.*.id_produit' => 'produit', 'lignes.*.qte_vendue' => 'quantité',
        ];
    }
}
