<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogue\StoreProduitRequest;
use App\Http\Requests\Catalogue\UpdateProduitRequest;
use App\Http\Resources\ProduitResource;
use App\Models\Produit;
use App\Services\CatalogueCache;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Produits — gestionnaire (écriture), pharmacien (lecture) ; RG12 à RG18, RG71, O07.
 */
class ProduitController extends Controller
{
    use ApiResponse;

    public function __construct(private CatalogueCache $cache) {}

    public function index(Request $request): JsonResponse
    {
        $page = Produit::with('categorie')
            ->when($request->query('q'), fn ($q, $texte) => $q->where('nom_commercial', 'like', "%{$texte}%"))
            ->when($request->query('id_categorie'), fn ($q, $id) => $q->where('id_categorie', $id))
            ->when($request->query('type_produit'), fn ($q, $type) => $q->where('type_produit', $type))
            ->when($request->has('ordonnance_obligatoire'),
                fn ($q) => $q->where('ordonnance_obligatoire', $request->boolean('ordonnance_obligatoire')))
            ->orderBy('nom_commercial')
            ->paginate($this->parPage());

        return $this->paginer($page, ProduitResource::class, 'Liste des produits.');
    }

    public function show(Produit $produit): JsonResponse
    {
        return $this->repondre(new ProduitResource($produit->load('categorie')), 'Produit.');
    }

    public function store(StoreProduitRequest $request): JsonResponse
    {
        $produit = Produit::create($request->validated());
        $this->cache->oublier();

        return $this->repondre(new ProduitResource($produit->load('categorie')), 'Produit créé.', 201);
    }

    public function update(UpdateProduitRequest $request, Produit $produit): JsonResponse
    {
        $produit->update($request->validated());
        $this->cache->oublier();

        return $this->repondre(new ProduitResource($produit->load('categorie')), 'Produit mis à jour.');
    }

    /** Refusée (409) si le produit figure dans une vente, un lot ou une commande fournisseur. */
    public function destroy(Produit $produit): JsonResponse
    {
        $produit->delete();
        $this->cache->oublier();

        return $this->repondre(null, 'Produit supprimé.');
    }
}
