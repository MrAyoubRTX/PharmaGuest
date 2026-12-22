<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O21 — Enregistrer le paiement : facture PAYEE avec son mode de paiement (RG63, RG95). */
class PayerFactureRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['mode_paiement' => ['required', 'in:ESPECES,CARTE,CHEQUE']];
    }

    public function attributes(): array
    {
        return ['mode_paiement' => 'mode de paiement'];
    }
}
