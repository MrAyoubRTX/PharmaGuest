<?php

namespace App\Http\Requests\Vente;

use App\Http\Requests\ApiFormRequest;

/** O13 — Enregistrer un client. */
class StoreClientRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return AttributsClient::regles();
    }

    public function attributes(): array
    {
        return AttributsClient::LIBELLES;
    }
}
