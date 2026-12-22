<?php

namespace App\Http\Requests\Vente;

/** Règles et libellés communs aux clients (RG08, RG09). */
final class AttributsClient
{
    public const LIBELLES = [
        'nom_client' => 'nom', 'prenom_client' => 'prénom', 'tel_client' => 'téléphone',
        'email_client' => 'e-mail', 'adresse_client' => 'adresse',
    ];

    public static function regles(): array
    {
        return [
            'nom_client' => ['required', 'string', 'max:50'],
            'prenom_client' => ['required', 'string', 'max:50'],
            'tel_client' => ['nullable', 'string', 'max:20'],
            'email_client' => ['nullable', 'string', 'email', 'max:100'],
            'adresse_client' => ['nullable', 'string', 'max:200'],
        ];
    }
}
