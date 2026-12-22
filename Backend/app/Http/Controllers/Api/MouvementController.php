<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreMouvementRequest;
use App\Http\Resources\MouvementStockResource;
use App\Models\MouvementStock;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mouvements de stock — gestionnaire (RG33 à RG39, RG82, O11).
 * Un mouvement n'est ni modifié ni supprimé (trg_mvt_bu, trg_mvt_bd).
 */
class MouvementController extends Controller
{
    use ApiResponse;

    /** Valeurs reconnues du filtre « origine » ; toute autre valeur donne une liste vide. */
    private const ORIGINES = ['manuel', 'vente'];

    public function index(Request $request): JsonResponse
    {
        $origine = $request->query('origine');

        $page = MouvementStock::with('lot.produit')
            ->when($request->query('id_lot'), fn ($q, $id) => $q->where('id_lot', $id))
            ->when($request->query('type_mouvement'), fn ($q, $type) => $q->where('type_mouvement', $type))
            // « manuel » : saisi par un gestionnaire, réceptions de lots comprises (XT, RG82).
            ->when($origine === 'manuel', fn ($q) => $q->whereNotNull('cin_gestionnaire'))
            ->when($origine === 'vente', fn ($q) => $q->whereNotNull('id_commande'))
            ->when($origine !== null && ! in_array($origine, self::ORIGINES, true), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('date_mouvement')->orderByDesc('id_mouvement')
            ->paginate($this->parPage());

        return $this->paginer($page, MouvementStockResource::class, 'Liste des mouvements.');
    }

    public function show(MouvementStock $mouvement): JsonResponse
    {
        return $this->repondre(new MouvementStockResource($mouvement->load('lot.produit')), 'Mouvement.');
    }

    /** O11 — Mouvement manuel : la base met à jour le lot et refuse une sortie supérieure au stock. */
    public function store(StoreMouvementRequest $request): JsonResponse
    {
        $mouvement = MouvementStock::create([
            ...$request->validated(),
            'cin_gestionnaire' => $request->user()->cin,
        ]);

        return $this->repondre(new MouvementStockResource($mouvement->refresh()->load('lot.produit')), 'Mouvement enregistré.', 201);
    }
}
