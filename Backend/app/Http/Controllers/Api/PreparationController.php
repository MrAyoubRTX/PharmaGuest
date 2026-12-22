<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vente\StorePreparationRequest;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;
use App\Services\PreparationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Préparation des commandes — préparateur (RG51, RG75, RG76, RG90, O19).
 */
class PreparationController extends Controller
{
    use ApiResponse;

    public function __construct(private PreparationService $preparations) {}

    /** Commandes VALIDEE à préparer, avec leurs produits et ce qui est déjà préparé. */
    public function index(): JsonResponse
    {
        $page = Commande::with(['client', 'produits', 'produitsPrepares'])
            ->where('statut_commande', 'VALIDEE')
            ->orderBy('date_commande')
            ->paginate($this->parPage());

        return $this->paginer($page, CommandeResource::class, 'Commandes à préparer.');
    }

    /** O19 — Préparer un produit ; la commande passe PREPAREE quand tout est prêt. */
    public function store(StorePreparationRequest $request, Commande $commande): JsonResponse
    {
        $commande = $this->preparations->preparer($commande, $request->validated('id_produit'), $request->user());

        return $this->repondre(
            new CommandeResource($commande->load(['produits', 'produitsPrepares'])),
            $commande->statut_commande === 'PREPAREE' ? 'Produit préparé : la commande est prête.' : 'Produit préparé.',
            201,
        );
    }
}
