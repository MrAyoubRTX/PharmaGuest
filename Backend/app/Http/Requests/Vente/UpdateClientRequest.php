<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O13 — Corriger la fiche d'un client (champs envoyés seulement). */
class UpdateClientRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regles) => ['sometimes', ...$regles], AttributsClient::regles());
    }

    public function attributes(): array
    {
        return AttributsClient::LIBELLES;
    }
}
