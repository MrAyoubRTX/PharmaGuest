<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/**
 * O19 — Préparer un produit d'une commande (RG75, RG76, RG90).
 * Commande VALIDEE et produit de la commande : contrôlés par trg_preparer_bi et la FK composée (I1).
 */
class StorePreparationRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['id_produit' => ['required', 'integer', 'exists:produit,id_produit']];
    }

    public function attributes(): array
    {
        return ['id_produit' => 'produit'];
    }
}
