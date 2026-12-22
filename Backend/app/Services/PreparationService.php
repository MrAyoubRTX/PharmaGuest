<?php

namespace App\Services;

use App\Exceptions\RegleMetierException;
use App\Models\Commande;
use App\Models\Personnel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * O19 — Préparer un produit. Commande VALIDEE (trg_preparer_bi), produit de la commande
 * (FK composée I1) et passage à PREPAREE quand tout est prêt (trg_preparer_ai) : portés par la base.
 */
class PreparationService
{
    public function preparer(Commande $commande, int $idProduit, Personnel $preparateur): Commande
    {
        try {
            DB::table('preparer')->insert([
                'id_commande' => $commande->id_commande,
                'id_produit' => $idProduit,
                'cin_preparateur' => $preparateur->cin,
            ]);
        } catch (QueryException $e) {
            throw match ($e->errorInfo[1] ?? null) {
                1062 => new RegleMetierException('Ce produit a déjà été préparé (RG75).'),
                1452 => new RegleMetierException('I1 : ce produit ne fait pas partie de la commande.'),
                default => $e,
            };
        }

        return $commande->refresh();
    }
}
