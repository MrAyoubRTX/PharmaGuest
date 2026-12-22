<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O20 — Établir la facture d'une commande (RG59 à RG64, RG77, RG97) : une seule par commande. */
class StoreFactureRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['id_commande' => ['required', 'integer', 'exists:commande,id_commande', 'unique:facture,id_commande']];
    }

    public function attributes(): array
    {
        return ['id_commande' => 'commande'];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'id_commande.unique' => 'Cette commande a déjà une facture.'];
    }
}
