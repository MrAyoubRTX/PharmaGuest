<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreLotRequest;
use App\Http\Resources\LotStockResource;
use App\Models\LotStock;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lots de stock — gestionnaire (RG27 à RG32, RG79, RG96, O10).
 */
class LotController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $page = LotStock::with('produit')
            ->when($request->query('id_produit'), fn ($q, $id) => $q->where('id_produit', $id))
            ->when($request->boolean('disponible'), fn ($q) => $q->where('qte_actuelle', '>', 0))
            // Second critère : ordre stable entre pages quand des lots ont la même date de péremption.
            ->orderBy('date_peremption')->orderBy('id_lot')
            ->paginate($this->parPage());

        return $this->paginer($page, LotStockResource::class, 'Liste des lots.');
    }

    public function show(LotStock $lot): JsonResponse
    {
        return $this->repondre(new LotStockResource($lot->load(['produit', 'mouvements'])), 'Lot.');
    }

    /**
     * O10 — Réception : la base fixe la quantité actuelle, crée le mouvement ENTREE
     * et passe la commande fournisseur à LIVREE (trg_lot_bi, trg_lot_ai).
     */
    public function store(StoreLotRequest $request): JsonResponse
    {
        $lot = LotStock::create([
            ...$request->validated(),
            'cin_gestionnaire' => $request->user()->cin,
        ]);

        return $this->repondre(new LotStockResource($lot->refresh()->load(['produit', 'mouvements'])), 'Lot réceptionné.', 201);
    }
}
