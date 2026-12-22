<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogue\StoreFournisseurRequest;
use App\Http\Requests\Catalogue\UpdateFournisseurRequest;
use App\Http\Resources\FournisseurResource;
use App\Models\Fournisseur;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Fournisseurs — gestionnaire (écriture), pharmacien (lecture) ; RG19 à RG22, O08.
 */
class FournisseurController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $page = Fournisseur::query()
            ->when($request->query('q'), fn ($q, $texte) => $q->where('raison_sociale', 'like', "%{$texte}%"))
            ->orderBy('raison_sociale')
            ->paginate($this->parPage());

        return $this->paginer($page, FournisseurResource::class, 'Liste des fournisseurs.');
    }

    public function show(Fournisseur $fournisseur): JsonResponse
    {
        return $this->repondre(new FournisseurResource($fournisseur), 'Fournisseur.');
    }

    public function store(StoreFournisseurRequest $request): JsonResponse
    {
        return $this->repondre(new FournisseurResource(Fournisseur::create($request->validated())), 'Fournisseur créé.', 201);
    }

    public function update(UpdateFournisseurRequest $request, Fournisseur $fournisseur): JsonResponse
    {
        $fournisseur->update($request->validated());

        return $this->repondre(new FournisseurResource($fournisseur), 'Fournisseur mis à jour.');
    }

    /** Refusée (409) si le fournisseur a des commandes. */
    public function destroy(Fournisseur $fournisseur): JsonResponse
    {
        $fournisseur->delete();

        return $this->repondre(null, 'Fournisseur supprimé.');
    }
}
