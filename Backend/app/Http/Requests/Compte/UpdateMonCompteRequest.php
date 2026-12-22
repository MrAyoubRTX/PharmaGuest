<?php

namespace App\Http\Requests\Compte;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * O03 — Modifier son compte (RG85, RG87) : e-mail, téléphone, adresse, date de naissance.
 *
 * RG85 : le membre ne modifie QUE ces informations (le mot de passe passe par O04).
 * Tout autre champ de PERSONNEL est refusé explicitement (422) plutôt qu'ignoré :
 *  - RG87 : rôle et statut restent sous le contrôle des administrateurs ;
 *  - cin (identifiant), nom, prénom, ville, photo, date de création : hors RG85.
 *
 * Règle « missing » et non « prohibited » : « prohibited » laisse passer un champ présent
 * mais vide ("" ou null), qui serait alors enregistré (ex. photo effacée, ou erreur SQL 500
 * sur une colonne NOT NULL). « missing » refuse le champ dès qu'il est présent.
 */
class UpdateMonCompteRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'email_personnel' => ['sometimes', 'required', 'string', 'email', 'max:100',
                Rule::unique('personnel', 'email_personnel')->ignore($this->user()->cin, 'cin')],
            'tel_personnel' => ['sometimes', 'required', 'string', 'max:20'],
            'adresse_personnel' => ['sometimes', 'nullable', 'string', 'max:200'],
            'date_naissance' => ['sometimes', 'required', 'date', 'before:today'],
            // RG87
            'role' => ['missing'],
            'actif' => ['missing'],
            // O04 (ancien mot de passe obligatoire, RG86)
            'mot_de_passe' => ['missing'],
            // Hors RG85
            'cin' => ['missing'],
            'nom_personnel' => ['missing'],
            'prenom_personnel' => ['missing'],
            'ville' => ['missing'],
            'photo' => ['missing'],
            'date_creation' => ['missing'],
        ];
    }

    public function messages(): array
    {
        // « before:today » afficherait « antérieure au today » avec le message générique.
        return array_merge(parent::messages(), [
            'date_naissance.before' => "La date de naissance doit être antérieure à aujourd'hui.",
        ]);
    }

    public function attributes(): array
    {
        return [
            'email_personnel' => 'e-mail', 'tel_personnel' => 'téléphone',
            'adresse_personnel' => 'adresse', 'date_naissance' => 'date de naissance',
            'role' => 'rôle', 'actif' => 'statut', 'mot_de_passe' => 'mot de passe', 'cin' => 'CIN',
            'nom_personnel' => 'nom', 'prenom_personnel' => 'prénom', 'ville' => 'ville',
            'photo' => 'photo', 'date_creation' => 'date de création',
        ];
    }
}
