<?php

namespace App\Http\Requests\Compte;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * O04 — Changer son mot de passe (RG86) : ancien, nouveau et confirmation.
 */
class ChangerMotDePasseRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'ancien_mot_de_passe' => ['required', 'string', 'current_password:sanctum'],
            'nouveau_mot_de_passe' => ['required', 'string', 'confirmed', 'different:ancien_mot_de_passe',
                Password::min(8)->mixedCase()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'ancien_mot_de_passe' => 'ancien mot de passe',
            'nouveau_mot_de_passe' => 'nouveau mot de passe',
        ];
    }
}
