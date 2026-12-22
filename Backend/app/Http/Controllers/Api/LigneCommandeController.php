<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vente\StoreLigneCommandeRequest;
use App\Http\Requests\Vente\UpdateLigneCommandeRequest;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;
use App\Models\Produit;
use App\Services\VenteService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Lignes d'une commande EN_ATTENTE — pharmacien (RG44 à RG48, O15).
 * Après validation, les lignes sont figées par la base (trg_ligne_bi/bu/bd).
 */
class LigneCommandeController extends Controller
{
    use ApiResponse;

    public function __construct(private VenteService $ventes) {}

    public function store(StoreLigneCommandeRequest $request, Commande $commande): JsonResponse
    {
        $commande = $this->ventes->ajouterLigne($commande, $request->validated('id_produit'), $request->validated('qte_vendue'));

        return $this->repondre(new CommandeResource($commande->load('produits')), 'Produit ajouté à la commande.', 201);
    }

    public function update(UpdateLigneCommandeRequest $request, Commande $commande, Produit $produit): JsonResponse
    {
        $commande = $this->ventes->modifierLigne($commande, $produit, $request->validated('qte_vendue'));

        return $this->repondre(new CommandeResource($commande->load('produits')), 'Quantité modifiée.');
    }

    public function destroy(Commande $commande, Produit $produit): JsonResponse
    {
        $commande = $this->ventes->supprimerLigne($commande, $produit);

        return $this->repondre(new CommandeResource($commande->load('produits')), 'Produit retiré de la commande.');
    }
}
