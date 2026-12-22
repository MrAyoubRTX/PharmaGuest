<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

/**
 * Traduit les refus de la base (déclencheurs, CHECK, clés) en réponse JSON en français (§7.11).
 */
class ErreurSql
{
    /** Contraintes CHECK des migrations => message lisible. */
    private const CHECKS = [
        'chk_ordonnance_pharmacien' => 'Une ordonnance vérifiée doit indiquer le pharmacien.',
        'chk_produit_prix_achat' => "Le prix d'achat doit être positif ou nul.",
        'chk_produit_prix_vente' => 'Le prix de vente doit être positif ou nul.',
        'chk_ligne_qte_vendue' => 'La quantité vendue doit être supérieure à 0.',
        'chk_facture_ttc' => 'Le montant TTC doit être égal au montant HT plus la TVA.',
        'chk_facture_paiement' => 'Une facture payée doit indiquer son mode de paiement.',
        'chk_cmd_fourn_qte' => 'La quantité commandée doit être supérieure à 0.',
        'chk_lot_qte_initiale' => 'La quantité initiale du lot doit être supérieure à 0.',
        'chk_lot_qte_actuelle' => 'La quantité actuelle du lot ne peut pas être négative.',
        'chk_lot_dates' => 'La date de péremption doit être postérieure à la date de réception.',
        'chk_mvt_qte' => 'La quantité du mouvement doit être supérieure à 0.',
        'chk_mvt_xt' => "Un mouvement est soit saisi par un gestionnaire, soit issu d'une vente.",
    ];

    public static function rendre(QueryException $e): ?JsonResponse
    {
        [$sqlState, $code, $texte] = array_pad($e->errorInfo ?? [], 3, null);

        [$status, $message] = match (true) {
            // SIGNAL SQLSTATE '45000' d'un déclencheur : le message métier est celui de la base.
            $sqlState === '45000' => [422, (string) $texte],
            // CHECK : 4025 (MariaDB) / 3819 (MySQL 8).
            in_array($code, [4025, 3819], true) => [422, self::messageCheck((string) $texte)],
            $code === 1062 => [409, 'Cet élément existe déjà (valeur en double).'],
            $code === 1451 => [409, 'Opération impossible : cet élément est utilisé par d\'autres données.'],
            $code === 1452 => [422, "Référence invalide : l'élément lié n'existe pas."],
            default => [null, null],
        };

        if ($status === null) {
            return null;
        }

        return response()->json(['message' => $message, 'data' => null], $status, [], JSON_UNESCAPED_UNICODE);
    }

    private static function messageCheck(string $texte): string
    {
        foreach (self::CHECKS as $nom => $message) {
            if (str_contains($texte, $nom)) {
                return $message;
            }
        }

        return 'Une contrainte de la base de données n\'est pas respectée.';
    }
}
