<?php

namespace App\Http\Requests\Personnel;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * O05 — Réinitialiser un mot de passe (RG88) : sans l'ancien, réservé à l'administrateur.
 */
class ReinitialiserMotDePasseRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'mot_de_passe' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['mot_de_passe' => 'nouveau mot de passe'];
    }
}
