<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LotStockResource;
use App\Http\Resources\StockFaibleResource;
use App\Models\LotStock;
use App\Models\StockFaible;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Surveillance du stock — gestionnaire (RG32, RG40, O12).
 */
class StockFaibleController extends Controller
{
    use ApiResponse;

    /** Produits dont le stock non périmé est sous le seuil d'alerte (vue v_stock_faible). */
    public function index(): JsonResponse
    {
        return $this->repondre(
            StockFaibleResource::collection(StockFaible::orderBy('stock_disponible')->get()),
            'Produits en stock faible.',
        );
    }

    /** Lots encore en stock qui périment dans les ?jours= prochains jours (30 par défaut), périmés compris. */
    public function peremptions(Request $request): JsonResponse
    {
        $jours = min(max($request->integer('jours', 30), 1), 365);

        $lots = LotStock::with('produit')
            ->where('qte_actuelle', '>', 0)
            ->whereDate('date_peremption', '<=', now()->addDays($jours))
            ->orderBy('date_peremption')
            ->get();

        return $this->repondre(LotStockResource::collection($lots), "Lots périmés ou qui périment sous {$jours} jours.");
    }
}
