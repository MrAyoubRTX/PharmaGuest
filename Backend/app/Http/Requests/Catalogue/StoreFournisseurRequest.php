<?php

namespace App\Http\Requests\Catalogue;

use App\Http\Requests\ApiFormRequest;

/** O08 — Créer un fournisseur. */
class StoreFournisseurRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return AttributsFournisseur::regles();
    }

    public function attributes(): array
    {
        return AttributsFournisseur::LIBELLES;
    }
}
