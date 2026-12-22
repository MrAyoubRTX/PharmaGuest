<?php

namespace App\Services;

use App\Exceptions\RegleMetierException;
use App\Models\Commande;
use App\Models\Ordonnance;
use App\Models\Personnel;
use App\Models\Produit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Ventes au comptoir (O14 à O18, O22). Les règles critiques (statuts, ordonnance, montant,
 * sortie de stock, remise) sont portées par les déclencheurs : ce service ne les répète pas,
 * il enchaîne les écritures dans une transaction.
 */
class VenteService
{
    /** O14 — Accepter ou refuser une ordonnance EN_ATTENTE ; le pharmacien est mémorisé. */
    public function verifierOrdonnance(Ordonnance $ordonnance, string $statut, Personnel $pharmacien): Ordonnance
    {
        $modifiees = Ordonnance::whereKey($ordonnance->getKey())
            ->where('statut_ordonnance', 'EN_ATTENTE')
            ->update(['statut_ordonnance' => $statut, 'cin_pharmacien' => $pharmacien->cin]);

        if ($modifiees === 0) {
            throw new RegleMetierException('Cette ordonnance a déjà été vérifiée.');
        }

        return $ordonnance->refresh();
    }

    /** O15 — Commande EN_ATTENTE et ses lignes, prix de vente copié. */
    public function creerCommande(array $donnees): Commande
    {
        return DB::transaction(function () use ($donnees) {
            $commande = Commande::create([
                'id_client' => $donnees['id_client'],
                'id_ordonnance' => $donnees['id_ordonnance'] ?? null,
            ]);

            foreach ($donnees['lignes'] as $ligne) {
                $this->insererLigne($commande, $ligne['id_produit'], $ligne['qte_vendue']);
            }

            return $commande->refresh();
        });
    }

    /** O15 — Ajouter un produit (commande EN_ATTENTE : trg_ligne_bi). */
    public function ajouterLigne(Commande $commande, int $idProduit, int $quantite): Commande
    {
        $this->insererLigne($commande, $idProduit, $quantite);

        return $commande->refresh();
    }

    /** O15 — Modifier la quantité d'une ligne (trg_ligne_bu). */
    public function modifierLigne(Commande $commande, Produit $produit, int $quantite): Commande
    {
        $this->ligne($commande, $produit)->update(['qte_vendue' => $quantite]);

        return $commande->refresh();
    }

    /** O15 — Retirer un produit (trg_ligne_bd). */
    public function supprimerLigne(Commande $commande, Produit $produit): Commande
    {
        $this->ligne($commande, $produit)->delete();

        return $commande->refresh();
    }

    /** O16 — Rattacher ou détacher l'ordonnance (contrôles I3, I4, RG93, RG94 : trg_commande_bu). */
    public function rattacherOrdonnance(Commande $commande, ?int $idOrdonnance): Commande
    {
        $commande->update(['id_ordonnance' => $idOrdonnance]);

        return $commande->refresh();
    }

    /**
     * O17 — Valider : la base contrôle (RG44, RG72, ordonnance), calcule le montant
     * et sort le stock (trg_commande_bu, trg_commande_au). Un refus annule tout.
     */
    public function valider(Commande $commande, Personnel $pharmacien): Commande
    {
        return DB::transaction(function () use ($commande, $pharmacien) {
            $verrouillee = Commande::whereKey($commande->getKey())->lockForUpdate()->firstOrFail();
            $verrouillee->update(['statut_commande' => 'VALIDEE', 'cin_pharmacien' => $pharmacien->cin]);

            return $verrouillee->refresh();
        });
    }

    /** O18 — Annuler (seulement EN_ATTENTE : trg_commande_bu) ; l'ordonnance est libérée. */
    public function annuler(Commande $commande): Commande
    {
        $commande->update(['statut_commande' => 'ANNULEE']);

        return $commande->refresh();
    }

    /** O22 — Remettre : commande PREPAREE et facture PAYEE ; date fixée par la base (RG92). */
    public function remettre(Commande $commande, Personnel $pharmacien): Commande
    {
        return DB::transaction(function () use ($commande, $pharmacien) {
            $verrouillee = Commande::whereKey($commande->getKey())->lockForUpdate()->firstOrFail();
            $verrouillee->update(['statut_commande' => 'REMISE', 'cin_pharmacien_remise' => $pharmacien->cin]);

            return $verrouillee->refresh();
        });
    }

    private function insererLigne(Commande $commande, int $idProduit, int $quantite): void
    {
        try {
            DB::table('ligne_commande')->insert([
                'id_commande' => $commande->id_commande,
                'id_produit' => $idProduit,
                'qte_vendue' => $quantite,
                'prix_unitaire' => Produit::whereKey($idProduit)->value('prix_vente'),
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new RegleMetierException('Ce produit est déjà dans la commande : modifiez sa quantité.');
            }
            throw $e;
        }
    }

    private function ligne(Commande $commande, Produit $produit)
    {
        $ligne = DB::table('ligne_commande')
            ->where('id_commande', $commande->id_commande)
            ->where('id_produit', $produit->id_produit);

        if (! $ligne->exists()) {
            abort(404);
        }

        return $ligne;
    }
}
