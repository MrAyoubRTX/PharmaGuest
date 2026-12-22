<?php

namespace App\Http\Requests\Catalogue;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/** O07 — Modifier une catégorie. */
class UpdateCategorieRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'libelle' => ['sometimes', 'required', 'string', 'max:80',
                Rule::unique('categorie', 'libelle')->ignore($this->route('categorie')->id_categorie, 'id_categorie')],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['libelle' => 'libellé', 'description' => 'description'];
    }
}
