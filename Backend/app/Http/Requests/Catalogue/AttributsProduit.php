<?php

namespace App\Http\Requests\Catalogue;

/** Règles et libellés communs aux produits (RG12 à RG16, RG71). */
final class AttributsProduit
{
    public const LIBELLES = [
        'nom_commercial' => 'nom commercial',
        'type_produit' => 'type de produit',
        'forme' => 'forme',
        'dosage' => 'dosage',
        'prix_achat' => "prix d'achat",
        'prix_vente' => 'prix de vente',
        'seuil_alerte' => "seuil d'alerte",
        'ordonnance_obligatoire' => 'ordonnance obligatoire',
        'id_categorie' => 'catégorie',
    ];

    public static function regles(): array
    {
        return [
            'nom_commercial' => ['required', 'string', 'max:100'],
            'type_produit' => ['required', 'in:MEDICAMENT,PARAPHARMACIE'],
            'forme' => ['nullable', 'string', 'max:50'],
            'dosage' => ['nullable', 'string', 'max:30'],
            // « bail » : un seul message par prix (« 26,50 » n'est pas un nombre => inutile de parler des décimales).
            'prix_achat' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'prix_vente' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            // Borne de la colonne INT : au-delà, erreur SQL 1264 (réponse 500).
            'seuil_alerte' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'ordonnance_obligatoire' => ['required', 'boolean'],
            'id_categorie' => ['required', 'integer', 'exists:categorie,id_categorie'],
        ];
    }
}
