<?php

namespace App\Http\Requests\Stock;

use App\Http\Requests\ApiFormRequest;
use App\Models\CommandeFournisseur;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * O10 — Réceptionner un lot (RG27 à RG31, RG79, RG96). La base fixe qte_actuelle,
 * crée le mouvement ENTREE et passe la commande fournisseur à LIVREE.
 * La quantité reçue n'est pas comparée à la quantité commandée (O2).
 */
class StoreLotRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['date_reception' => now()->toDateString()]);
    }

    public function rules(): array
    {
        return [
            'numero_lot' => ['required', 'string', 'max:30'],
            // « bail » : une date invalide ne produit qu'un seul message.
            'date_reception' => ['bail', 'required', 'date', 'before_or_equal:today'],
            'date_peremption' => ['bail', 'required', 'date', 'after:date_reception'],
            // Borne de la colonne INT : au-delà, erreur SQL 1264 (réponse 500).
            'qte_initiale' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'id_produit' => ['required', 'integer', 'exists:produit,id_produit'],
            'id_cmd_fourn' => ['nullable', 'integer', 'exists:commande_fournisseur,id_cmd_fourn'],
        ];
    }

    /** Un lot ne peut pas être reçu avant la date de sa commande fournisseur. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['date_reception', 'id_cmd_fourn']) || ! $this->filled('id_cmd_fourn')) {
                    return;
                }

                $dateCommande = CommandeFournisseur::whereKey($this->input('id_cmd_fourn'))->value('date_cmd_fourn');
                if ($dateCommande === null) {
                    return;
                }

                $dateCommande = Carbon::parse($dateCommande)->toDateString();
                if (Carbon::parse($this->input('date_reception'))->toDateString() < $dateCommande) {
                    $validator->errors()->add('date_reception',
                        "Le champ date de réception doit être une date postérieure ou égale à la date de la commande fournisseur ({$dateCommande}).");
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'numero_lot' => 'numéro de lot', 'date_reception' => 'date de réception',
            'date_peremption' => 'date de péremption', 'qte_initiale' => 'quantité initiale',
            'id_produit' => 'produit', 'id_cmd_fourn' => 'commande fournisseur',
        ];
    }
}
