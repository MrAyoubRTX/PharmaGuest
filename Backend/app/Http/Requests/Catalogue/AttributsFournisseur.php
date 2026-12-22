<?php

namespace App\Http\Requests\Catalogue;

/** Règles et libellés communs aux fournisseurs (RG19, RG20). */
final class AttributsFournisseur
{
    public const LIBELLES = [
        'raison_sociale' => 'raison sociale',
        'contact' => 'contact',
        'tel_fournisseur' => 'téléphone',
        'email_fournisseur' => 'e-mail',
        'adresse_fournisseur' => 'adresse',
    ];

    public static function regles(): array
    {
        return [
            'raison_sociale' => ['required', 'string', 'max:100'],
            'contact' => ['nullable', 'string', 'max:100'],
            'tel_fournisseur' => ['nullable', 'string', 'max:20'],
            'email_fournisseur' => ['nullable', 'string', 'email', 'max:100'],
            'adresse_fournisseur' => ['nullable', 'string', 'max:200'],
        ];
    }
}
