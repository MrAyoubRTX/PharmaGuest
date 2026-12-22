<?php

namespace App\Http\Requests\Personnel;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * RG05 — Modifier un compte (administrateur). Le CIN et le rôle ne changent pas
 * (trg_personnel_bu : « créer un nouveau compte ») ; statut et mot de passe ont leurs propres actions.
 * Photo (sans route d'envoi) et date de création ne se modifient pas ici.
 */
class UpdatePersonnelRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $personnel = $this->route('personnel');
        $role = $personnel->role;

        return [
            'nom_personnel' => ['sometimes', 'required', 'string', 'max:50'],
            'prenom_personnel' => ['sometimes', 'required', 'string', 'max:50'],
            'date_naissance' => ['sometimes', 'required', 'date', 'before:today'],
            'ville' => ['sometimes', 'required', 'string', 'max:50'],
            'adresse_personnel' => ['sometimes', 'nullable', 'string', 'max:200'],
            'tel_personnel' => ['sometimes', 'required', 'string', 'max:20'],
            'email_personnel' => ['sometimes', 'required', 'string', 'email', 'max:100',
                Rule::unique('personnel', 'email_personnel')->ignore($personnel->cin, 'cin')],
            // « missing » refuse le champ dès qu'il est présent, même à null ou "" (défaut A4 :
            // « prohibited » laissait passer null jusqu'à la base => erreur SQL 1048, réponse 500).
            'cin' => ['missing'],
            'role' => ['missing'],
            'actif' => ['missing'],
            'mot_de_passe' => ['missing'],
            'photo' => ['missing'],
            'date_creation' => ['missing'],
            // Attribut d'un autre rôle : refusé même à null ou "" (défaut A5 : sinon colonne inconnue, 500).
            'date_nomination' => [Rule::when($role !== 'ADMINISTRATEUR', 'missing'), 'nullable', 'date'],
            'numero_inscription_ordre' => [Rule::when($role !== 'PHARMACIEN', 'missing'), 'nullable', 'string', 'max:30',
                Rule::unique('pharmacien', 'numero_inscription_ordre')->ignore($personnel->cin, 'cin')],
            'numero_diplome' => [Rule::when($role !== 'PREPARATEUR', 'missing'), 'nullable', 'string', 'max:30'],
            'depot_affecte' => [Rule::when($role !== 'GESTIONNAIRE', 'missing'), 'nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), AttributsPersonnel::MESSAGES_ROLE);
    }

    public function attributes(): array
    {
        return AttributsPersonnel::LIBELLES;
    }
}
