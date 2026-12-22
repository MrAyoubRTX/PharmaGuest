<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vente\RattacherOrdonnanceRequest;
use App\Http\Requests\Vente\StoreCommandeRequest;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;
use App\Services\VenteService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Commandes (ventes au comptoir) — consultation : administrateur, pharmacien, préparateur ;
 * création, validation, annulation et remise : pharmacien (RG41 à RG52, RG89 à RG98 ; O15 à O18, O22).
 */
class CommandeController extends Controller
{
    use ApiResponse;

    private const DETAIL = ['client', 'ordonnance', 'produits', 'produitsPrepares', 'facture'];

    public function __construct(private VenteService $ventes) {}

    public function index(Request $request): JsonResponse
    {
        $page = Commande::with('client')
            ->when($request->query('statut'), fn ($q, $statut) => $q->where('statut_commande', $statut))
            ->when($request->query('id_client'), fn ($q, $id) => $q->where('id_client', $id))
            ->when($request->query('date'), fn ($q, $date) => $q->whereDate('date_commande', $date))
            ->orderByDesc('date_commande')->orderByDesc('id_commande')
            ->paginate($this->parPage());

        return $this->paginer($page, CommandeResource::class, 'Liste des commandes.');
    }

    public function show(Commande $commande): JsonResponse
    {
        return $this->repondre(new CommandeResource($commande->load(self::DETAIL)), 'Commande.');
    }

    /** O15 — Commande EN_ATTENTE avec ses lignes. */
    public function store(StoreCommandeRequest $request): JsonResponse
    {
        $commande = $this->ventes->creerCommande($request->validated());

        return $this->repondre(new CommandeResource($commande->load(self::DETAIL)), 'Commande créée.', 201);
    }

    /** O16 — Rattacher (ou détacher) l'ordonnance. */
    public function rattacherOrdonnance(RattacherOrdonnanceRequest $request, Commande $commande): JsonResponse
    {
        $commande = $this->ventes->rattacherOrdonnance($commande, $request->validated('id_ordonnance'));

        return $this->repondre(new CommandeResource($commande->load(self::DETAIL)), 'Ordonnance de la commande mise à jour.');
    }

    /** O17 — Valider : montant calculé et stock sorti par la base. */
    public function valider(Request $request, Commande $commande): JsonResponse
    {
        $commande = $this->ventes->valider($commande, $request->user());

        return $this->repondre(new CommandeResource($commande->load(self::DETAIL)), 'Commande validée.');
    }

    /** O18 — Annuler (seulement EN_ATTENTE). */
    public function annuler(Commande $commande): JsonResponse
    {
        $commande = $this->ventes->annuler($commande);

        return $this->repondre(new CommandeResource($commande->load(self::DETAIL)), 'Commande annulée.');
    }

    /** O22 — Remettre au client (commande PREPAREE, facture PAYEE). */
    public function remettre(Request $request, Commande $commande): JsonResponse
    {
        $commande = $this->ventes->remettre($commande, $request->user());

        return $this->repondre(new CommandeResource($commande->load(self::DETAIL)), 'Commande remise au client.');
    }
}
