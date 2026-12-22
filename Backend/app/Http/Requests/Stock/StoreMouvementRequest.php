<?php

namespace App\Http\Requests\Stock;

use App\Http\Requests\ApiFormRequest;
use App\Models\LotStock;
use Illuminate\Validation\Validator;

/** O11 — Saisir un mouvement manuel (RG33 à RG39, RG82) : casse, perte, correction. */
class StoreMouvementRequest extends ApiFormRequest
{
    /** Borne des colonnes INT qte_mouvement et qte_actuelle (au-delà : erreur SQL 1264). */
    private const QTE_MAX = 2147483647;

    public function rules(): array
    {
        return [
            'type_mouvement' => ['required', 'in:ENTREE,SORTIE'],
            'qte_mouvement' => ['required', 'integer', 'min:1', 'max:'.self::QTE_MAX],
            'motif' => ['required', 'string', 'max:200'],
            'id_lot' => ['required', 'integer', 'exists:lot_stock,id_lot'],
        ];
    }

    /**
     * Une entrée ne doit pas porter qte_actuelle au-delà de la colonne INT : le trigger
     * trg_mvt_ai échouerait (SQL 1264). La sortie supérieure au stock reste refusée par la base.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['type_mouvement', 'qte_mouvement', 'id_lot'])
                    || $this->input('type_mouvement') !== 'ENTREE') {
                    return;
                }

                $actuelle = (int) LotStock::whereKey($this->input('id_lot'))->value('qte_actuelle');
                $possible = self::QTE_MAX - $actuelle;

                if ((int) $this->input('qte_mouvement') > $possible) {
                    $validator->errors()->add('qte_mouvement',
                        "Le champ quantité ne peut pas dépasser {$possible} pour ce lot : sa quantité actuelle ne peut excéder ".self::QTE_MAX.'.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'type_mouvement' => 'type de mouvement', 'qte_mouvement' => 'quantité',
            'motif' => 'motif', 'id_lot' => 'lot',
        ];
    }
}
