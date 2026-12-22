<?php

namespace App\Http\Requests\Personnel;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * O01 — Créer un compte (RG01 à RG05, RG69). La fiche du rôle est créée par trg_personnel_ai ;
 * l'attribut propre au rôle est facultatif et refusé s'il ne correspond pas au rôle.
 */
class StorePersonnelRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('cin'))) {
            $this->merge(['cin' => strtoupper(trim($this->input('cin')))]);
        }
    }

    public function rules(): array
    {
        $role = $this->input('role');

        return [
            'cin' => ['required', 'string', 'max:12', 'regex:/^[A-Z]{1,2}[0-9]{1,10}$/', 'unique:personnel,cin'],
            'nom_personnel' => ['required', 'string', 'max:50'],
            'prenom_personnel' => ['required', 'string', 'max:50'],
            'date_naissance' => ['required', 'date', 'before:today'],
            'ville' => ['required', 'string', 'max:50'],
            'adresse_personnel' => ['nullable', 'string', 'max:200'],
            'tel_personnel' => ['required', 'string', 'max:20'],
            'email_personnel' => ['required', 'string', 'email', 'max:100', 'unique:personnel,email_personnel'],
            'mot_de_passe' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'role' => ['required', Rule::in(['ADMINISTRATEUR', 'PHARMACIEN', 'PREPARATEUR', 'GESTIONNAIRE'])],
            // O01 : le compte est créé actif (actif géré par activer/désactiver) ; photo sans route
            // d'envoi ; date de création posée par la base. Refusés s'ils sont envoyés.
            'actif' => ['missing'],
            'photo' => ['missing'],
            'date_creation' => ['missing'],
            // Attribut d'un autre rôle : refusé même à null ou "" (défaut A5 : sinon colonne inconnue, 500).
            'date_nomination' => [Rule::when($role !== 'ADMINISTRATEUR', 'missing'), 'nullable', 'date'],
            'numero_inscription_ordre' => [Rule::when($role !== 'PHARMACIEN', 'missing'), 'nullable', 'string', 'max:30',
                'unique:pharmacien,numero_inscription_ordre'],
            'numero_diplome' => [Rule::when($role !== 'PREPARATEUR', 'missing'), 'nullable', 'string', 'max:30'],
            'depot_affecte' => [Rule::when($role !== 'GESTIONNAIRE', 'missing'), 'nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'missing' => 'Le champ :attribute ne peut pas être envoyé à la création du compte.',
        ], AttributsPersonnel::MESSAGES_ROLE);
    }

    public function attributes(): array
    {
        return AttributsPersonnel::LIBELLES;
    }
}
