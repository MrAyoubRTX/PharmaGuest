<?php

namespace App\Services;

use App\Exceptions\RegleMetierException;
use App\Models\Commande;
use App\Models\Facture;
use Illuminate\Support\Facades\DB;

/**
 * O20, O21 — Facturation. Les montants proposés sont recontrôlés par trg_facture_bi
 * (I2, HT = montant de la commande, TVA par type) puis figés (trg_facture_bu).
 */
class FactureService
{
    public function etablir(Commande $commande): Facture
    {
        return DB::transaction(function () use ($commande) {
            $commande = Commande::whereKey($commande->getKey())->lockForUpdate()->firstOrFail();

            // RG97 : TVA 20 % sur la parapharmacie, 0 % sur les médicaments (même calcul que la base).
            $tva = DB::table('ligne_commande as l')
                ->join('produit as p', 'p.id_produit', '=', 'l.id_produit')
                ->where('l.id_commande', $commande->id_commande)
                ->where('p.type_produit', 'PARAPHARMACIE')
                ->selectRaw('COALESCE(ROUND(SUM(l.qte_vendue * l.prix_unitaire * 0.20), 2), 0) AS tva')
                ->first()->tva;

            $ht = (string) $commande->montant_commande;

            return Facture::create([
                'numero_facture' => sprintf('FAC-%s-%06d', now()->format('Y'), $commande->id_commande),
                'date_emission' => now()->toDateString(),
                'montant_ht' => $ht,
                'tva' => $tva,
                'montant_ttc' => number_format((float) $ht + (float) $tva, 2, '.', ''),
                'id_commande' => $commande->id_commande,
            ])->refresh();
        });
    }

    /** O21 — Facture EN_ATTENTE => PAYEE avec son mode de paiement. */
    public function payer(Facture $facture, string $modePaiement): Facture
    {
        $modifiees = Facture::whereKey($facture->getKey())
            ->where('statut_facture', 'EN_ATTENTE')
            ->update(['statut_facture' => 'PAYEE', 'mode_paiement' => $modePaiement]);

        if ($modifiees === 0) {
            throw new RegleMetierException('Seule une facture en attente peut être payée.');
        }

        return $facture->refresh();
    }
}
