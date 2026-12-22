<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O14 — Vérifier une ordonnance : ACCEPTEE ou REFUSEE (RG57, RG73). */
class VerifierOrdonnanceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['statut_ordonnance' => ['required', 'in:ACCEPTEE,REFUSEE']];
    }

    public function attributes(): array
    {
        return ['statut_ordonnance' => 'décision'];
    }
}
