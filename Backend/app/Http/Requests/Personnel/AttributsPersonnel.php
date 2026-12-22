<?php

namespace App\Http\Requests\Personnel;

/**
 * Libellés français des champs du personnel, partagés par les FormRequest du module.
 */
final class AttributsPersonnel
{
    public const LIBELLES = [
        'cin' => 'CIN',
        'nom_personnel' => 'nom',
        'prenom_personnel' => 'prénom',
        'date_naissance' => 'date de naissance',
        'ville' => 'ville',
        'adresse_personnel' => 'adresse',
        'tel_personnel' => 'téléphone',
        'email_personnel' => 'e-mail',
        'mot_de_passe' => 'mot de passe',
        'role' => 'rôle',
        'actif' => 'statut',
        'photo' => 'photo',
        'date_creation' => 'date de création',
        'date_nomination' => 'date de nomination',
        'numero_inscription_ordre' => "numéro d'inscription à l'Ordre",
        'numero_diplome' => 'numéro de diplôme',
        'depot_affecte' => 'dépôt affecté',
    ];

    /** RG69 : attribut propre à un rôle, envoyé pour un membre d'un autre rôle. */
    public const MESSAGES_ROLE = [
        'date_nomination.missing' => 'Le champ date de nomination concerne uniquement le rôle administrateur.',
        'numero_inscription_ordre.missing' => "Le champ numéro d'inscription à l'Ordre concerne uniquement le rôle pharmacien.",
        'numero_diplome.missing' => 'Le champ numéro de diplôme concerne uniquement le rôle préparateur.',
        'depot_affecte.missing' => 'Le champ dépôt affecté concerne uniquement le rôle gestionnaire de stock.',
    ];
}
