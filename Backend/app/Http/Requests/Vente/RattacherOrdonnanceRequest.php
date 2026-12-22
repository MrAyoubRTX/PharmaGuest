<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/**
 * O16 — Rattacher (ou détacher avec null) une ordonnance à une commande EN_ATTENTE.
 * Acceptée, même client, moins de 3 mois, usage unique : contrôlé par trg_commande_bu.
 */
class RattacherOrdonnanceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['id_ordonnance' => ['present', 'nullable', 'integer', 'exists:ordonnance,id_ordonnance']];
    }

    public function attributes(): array
    {
        return ['id_ordonnance' => 'ordonnance'];
    }
}
