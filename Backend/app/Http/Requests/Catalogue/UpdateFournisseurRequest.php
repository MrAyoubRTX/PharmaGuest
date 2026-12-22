<?php

namespace App\Http\Requests\Catalogue;

use App\Http\Requests\ApiFormRequest;

/** O08 — Modifier un fournisseur (champs envoyés seulement). */
class UpdateFournisseurRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regles) => ['sometimes', ...$regles], AttributsFournisseur::regles());
    }

    public function attributes(): array
    {
        return AttributsFournisseur::LIBELLES;
    }
}
