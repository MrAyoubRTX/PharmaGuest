<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RegleMetierException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreCommandeFournisseurRequest;
use App\Http\Resources\CommandeFournisseurResource;
use App\Models\CommandeFournisseur;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Commandes fournisseurs — gestionnaire (RG21 à RG26, RG78, O09).
 * Le passage à LIVREE se fait à la réception du lot (trg_lot_ai).
 */
class CommandeFournisseurController extends Controller
{
    use ApiResponse;

    /** Relations de la fiche, de la création et de l'annulation (même structure JSON). */
    private const DETAIL = ['fournisseur', 'produit', 'lots'];

    public function index(Request $request): JsonResponse
    {
        $page = CommandeFournisseur::with(['fournisseur', 'produit'])
            ->when($request->query('statut'), fn ($q, $statut) => $q->where('statut_cmd_fourn', $statut))
            ->when($request->query('id_fournisseur'), fn ($q, $id) => $q->where('id_fournisseur', $id))
            ->when($request->query('id_produit'), fn ($q, $id) => $q->where('id_produit', $id))
            ->orderByDesc('date_cmd_fourn')->orderByDesc('id_cmd_fourn')
            ->paginate($this->parPage());

        return $this->paginer($page, CommandeFournisseurResource::class, 'Liste des commandes fournisseurs.');
    }

    public function show(CommandeFournisseur $commandeFournisseur): JsonResponse
    {
        return $this->repondre(
            new CommandeFournisseurResource($commandeFournisseur->load(self::DETAIL)),
            'Commande fournisseur.',
        );
    }

    /** O09 — Créée EN_COURS par le gestionnaire connecté (RG23). */
    public function store(StoreCommandeFournisseurRequest $request): JsonResponse
    {
        $commande = CommandeFournisseur::create([
            ...$request->validated(),
            'cin_gestionnaire' => $request->user()->cin,
        ]);

        return $this->repondre(
            new CommandeFournisseurResource($commande->refresh()->load(self::DETAIL)),
            'Commande fournisseur créée.',
            201,
        );
    }

    /** Annulation possible tant que la commande est EN_COURS (§7.6). */
    public function annuler(CommandeFournisseur $commandeFournisseur): JsonResponse
    {
        $modifiees = CommandeFournisseur::whereKey($commandeFournisseur->getKey())
            ->where('statut_cmd_fourn', 'EN_COURS')
            ->update(['statut_cmd_fourn' => 'ANNULEE']);

        if ($modifiees === 0) {
            throw new RegleMetierException('Seule une commande fournisseur en cours peut être annulée.');
        }

        return $this->repondre(
            new CommandeFournisseurResource($commandeFournisseur->refresh()->load(self::DETAIL)),
            'Commande fournisseur annulée.',
        );
    }
}
