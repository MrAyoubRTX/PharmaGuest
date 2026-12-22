<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogue\StoreCategorieRequest;
use App\Http\Requests\Catalogue\UpdateCategorieRequest;
use App\Http\Resources\CategorieResource;
use App\Models\Categorie;
use App\Services\CatalogueCache;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Catégories — gestionnaire (écriture), pharmacien (lecture) ; RG13, RG14, RG18, O07.
 */
class CategorieController extends Controller
{
    use ApiResponse;

    public function __construct(private CatalogueCache $cache) {}

    public function index(): JsonResponse
    {
        return $this->repondre(CategorieResource::collection($this->cache->categories()), 'Liste des catégories.');
    }

    public function show(Categorie $categorie): JsonResponse
    {
        return $this->repondre(new CategorieResource($categorie->loadCount('produits')), 'Catégorie.');
    }

    public function store(StoreCategorieRequest $request): JsonResponse
    {
        $categorie = Categorie::create($request->validated());
        $this->cache->oublier();

        // Même forme que la liste et la fiche : nombre_produits inclus.
        return $this->repondre(new CategorieResource($categorie->loadCount('produits')), 'Catégorie créée.', 201);
    }

    public function update(UpdateCategorieRequest $request, Categorie $categorie): JsonResponse
    {
        $categorie->update($request->validated());
        $this->cache->oublier();

        return $this->repondre(new CategorieResource($categorie->loadCount('produits')), 'Catégorie mise à jour.');
    }

    /** Refusée (409) si la catégorie contient encore des produits (clé étrangère). */
    public function destroy(Categorie $categorie): JsonResponse
    {
        $categorie->delete();
        $this->cache->oublier();

        return $this->repondre(null, 'Catégorie supprimée.');
    }
}
