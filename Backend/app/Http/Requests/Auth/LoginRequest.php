<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

/**
 * O02 — Se connecter : validation des identifiants (e-mail + mot de passe).
 */
class LoginRequest extends ApiFormRequest
{
    /**
     * Les longueurs maximales reprennent celles de la table personnel.
     */
    public function rules(): array
    {
        return [
            'email_personnel' => ['required', 'string', 'email', 'max:100'],
            'mot_de_passe' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email_personnel.required' => "L'adresse e-mail est obligatoire.",
            'email_personnel.string' => "L'adresse e-mail doit être une chaîne de caractères.",
            'email_personnel.email' => "L'adresse e-mail n'est pas valide.",
            'email_personnel.max' => "L'adresse e-mail ne doit pas dépasser :max caractères.",
            'mot_de_passe.required' => 'Le mot de passe est obligatoire.',
            'mot_de_passe.string' => 'Le mot de passe doit être une chaîne de caractères.',
            'mot_de_passe.max' => 'Le mot de passe ne doit pas dépasser :max caractères.',
        ];
    }

    /**
     * Supprime les espaces autour de l'e-mail avant validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email_personnel'))) {
            $this->merge(['email_personnel' => trim($this->input('email_personnel'))]);
        }
    }
}
