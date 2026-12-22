<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O14 — Enregistrer une ordonnance (RG53 à RG57) : statut EN_ATTENTE. */
class StoreOrdonnanceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'medecin_prescripteur' => ['required', 'string', 'max:100'],
            'date_ordonnance' => ['required', 'date', 'before_or_equal:today'],
            'id_client' => ['required', 'integer', 'exists:client,id_client'],
        ];
    }

    public function attributes(): array
    {
        return ['medecin_prescripteur' => 'médecin prescripteur', 'date_ordonnance' => "date de l'ordonnance", 'id_client' => 'client'];
    }
}
