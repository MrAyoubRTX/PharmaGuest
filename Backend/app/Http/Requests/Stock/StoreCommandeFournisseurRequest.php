<?php

namespace App\Http\Requests\Stock;

use App\Http\Requests\ApiFormRequest;

/** O09 — Commander à un fournisseur (RG21 à RG26, RG78) : un seul produit, statut EN_COURS. */
class StoreCommandeFournisseurRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['date_cmd_fourn' => now()->toDateString()]);
    }

    public function rules(): array
    {
        return [
            'date_cmd_fourn' => ['required', 'date', 'before_or_equal:today'],
            'date_livraison_prevue' => ['nullable', 'date', 'after_or_equal:date_cmd_fourn'],
            // Borne de la colonne INT : au-delà, erreur SQL 1264 (réponse 500).
            'qte_commandee' => ['required', 'integer', 'min:1', 'max:2147483647'],
            // Montant saisi librement (non calculé) ; « bail » : un seul message par erreur.
            'montant_cmd_fourn' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'id_fournisseur' => ['required', 'integer', 'exists:fournisseur,id_fournisseur'],
            'id_produit' => ['required', 'integer', 'exists:produit,id_produit'],
        ];
    }

    public function attributes(): array
    {
        return [
            'date_cmd_fourn' => 'date de commande', 'date_livraison_prevue' => 'date de livraison prévue',
            'qte_commandee' => 'quantité commandée', 'montant_cmd_fourn' => 'montant',
            'id_fournisseur' => 'fournisseur', 'id_produit' => 'produit',
        ];
    }
}
