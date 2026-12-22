<?php

namespace App\Http\Requests\Catalogue;

use App\Http\Requests\ApiFormRequest;

/** O07 — Modifier un produit (champs envoyés seulement). */
class UpdateProduitRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regles) => ['sometimes', ...$regles], AttributsProduit::regles());
    }

    public function attributes(): array
    {
        return AttributsProduit::LIBELLES;
    }
}
