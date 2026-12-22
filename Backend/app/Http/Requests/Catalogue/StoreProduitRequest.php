<?php

namespace App\Http\Requests\Catalogue;

use App\Http\Requests\ApiFormRequest;

/** O07 — Créer un produit. */
class StoreProduitRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return AttributsProduit::regles();
    }

    public function attributes(): array
    {
        return AttributsProduit::LIBELLES;
    }
}
