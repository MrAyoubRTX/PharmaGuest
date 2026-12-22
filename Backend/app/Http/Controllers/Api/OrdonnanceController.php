<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vente\StoreOrdonnanceRequest;
use App\Http\Requests\Vente\VerifierOrdonnanceRequest;
use App\Http\Resources\OrdonnanceResource;
use App\Models\Ordonnance;
use App\Services\VenteService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ordonnances — pharmacien (RG53 à RG57, RG73, O14).
 */
class OrdonnanceController extends Controller
{
    use ApiResponse;

    public function __construct(private VenteService $ventes) {}

    public function index(Request $request): JsonResponse
    {
        $page = Ordonnance::with('client')
            ->when($request->query('statut'), fn ($q, $statut) => $q->where('statut_ordonnance', $statut))
            ->when($request->query('id_client'), fn ($q, $id) => $q->where('id_client', $id))
            ->orderByDesc('date_ordonnance')->orderByDesc('id_ordonnance')
            ->paginate($this->parPage());

        return $this->paginer($page, OrdonnanceResource::class, 'Liste des ordonnances.');
    }

    public function show(Ordonnance $ordonnance): JsonResponse
    {
        return $this->repondre(new OrdonnanceResource($ordonnance->load('client')), 'Ordonnance.');
    }

    /** O14 — Enregistrée EN_ATTENTE. */
    public function store(StoreOrdonnanceRequest $request): JsonResponse
    {
        $ordonnance = Ordonnance::create($request->validated());

        return $this->repondre(new OrdonnanceResource($ordonnance->refresh()->load('client')), 'Ordonnance enregistrée.', 201);
    }

    /** O14 — ACCEPTEE ou REFUSEE, le pharmacien connecté est mémorisé. */
    public function verifier(VerifierOrdonnanceRequest $request, Ordonnance $ordonnance): JsonResponse
    {
        $ordonnance = $this->ventes->verifierOrdonnance($ordonnance, $request->validated('statut_ordonnance'), $request->user());

        return $this->repondre(new OrdonnanceResource($ordonnance->load('client')), 'Ordonnance vérifiée.');
    }
}
