<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O15 — Ajouter un produit à une commande EN_ATTENTE (trg_ligne_bi). */
class StoreLigneCommandeRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'id_produit' => ['required', 'integer', 'exists:produit,id_produit'],
            'qte_vendue' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return ['id_produit' => 'produit', 'qte_vendue' => 'quantité'];
    }
}
