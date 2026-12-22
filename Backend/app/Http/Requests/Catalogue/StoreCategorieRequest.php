<?php

namespace App\Http\Requests\Catalogue;

use App\Http\Requests\ApiFormRequest;

/** O07 — Créer une catégorie (RG14, RG18). */
class StoreCategorieRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'libelle' => ['required', 'string', 'max:80', 'unique:categorie,libelle'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['libelle' => 'libellé', 'description' => 'description'];
    }
}
