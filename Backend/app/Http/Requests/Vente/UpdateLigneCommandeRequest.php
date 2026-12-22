<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O15 — Modifier la quantité d'une ligne d'une commande EN_ATTENTE (trg_ligne_bu). */
class UpdateLigneCommandeRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['qte_vendue' => ['required', 'integer', 'min:1']];
    }

    public function attributes(): array
    {
        return ['qte_vendue' => 'quantité'];
    }
}
