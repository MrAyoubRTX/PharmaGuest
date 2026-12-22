<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vente\PayerFactureRequest;
use App\Http\Requests\Vente\StoreFactureRequest;
use App\Http\Resources\FactureResource;
use App\Models\Commande;
use App\Models\Facture;
use App\Services\FactureService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Factures — pharmacien (RG59 à RG64, RG77, RG95, RG97 ; O20, O21).
 */
class FactureController extends Controller
{
    use ApiResponse;

    public function __construct(private FactureService $factures) {}

    public function index(Request $request): JsonResponse
    {
        $page = Facture::query()
            ->when($request->query('statut'), fn ($q, $statut) => $q->where('statut_facture', $statut))
            ->when($request->query('id_commande'), fn ($q, $id) => $q->where('id_commande', $id))
            ->orderByDesc('date_emission')->orderByDesc('id_facture')
            ->paginate($this->parPage());

        return $this->paginer($page, FactureResource::class, 'Liste des factures.');
    }

    public function show(Facture $facture): JsonResponse
    {
        return $this->repondre(new FactureResource($facture->load('commande.produits')), 'Facture.');
    }

    /** O20 — Facture EN_ATTENTE, montants figés (HT, TVA par type, TTC). */
    public function store(StoreFactureRequest $request): JsonResponse
    {
        $facture = $this->factures->etablir(Commande::findOrFail($request->validated('id_commande')));

        return $this->repondre(new FactureResource($facture), 'Facture établie.', 201);
    }

    /** O21 — Paiement : facture PAYEE avec son mode de paiement. */
    public function payer(PayerFactureRequest $request, Facture $facture): JsonResponse
    {
        $facture = $this->factures->payer($facture, $request->validated('mode_paiement'));

        return $this->repondre(new FactureResource($facture), 'Paiement enregistré.');
    }
}
