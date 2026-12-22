<?php

namespace App\Services;

use App\Models\Categorie;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Cache de la liste des catégories, vidé à chaque modification du catalogue.
 *
 * Le cache ne contient que des tableaux de valeurs simples (attributs bruts) :
 * config/cache.php interdit la désérialisation d'objets ('serializable_classes' => false),
 * une collection Eloquent mise en cache reviendrait en __PHP_Incomplete_Class (défaut B1).
 * Les modèles sont reconstruits à la lecture avec hydrate().
 */
class CatalogueCache
{
    private const CLE = 'catalogue.categories';

    public function categories(): Collection
    {
        $lignes = Cache::get(self::CLE);

        // Absente, ou ancienne valeur (objet sérialisé avant le correctif B1) : on recalcule.
        if (! is_array($lignes)) {
            $lignes = Categorie::withCount('produits')
                ->orderBy('libelle')
                ->get()
                ->map(fn (Categorie $categorie) => $categorie->getAttributes())
                ->all();
            Cache::forever(self::CLE, $lignes);
        }

        return Categorie::hydrate($lignes);
    }

    public function oublier(): void
    {
        Cache::forget(self::CLE);
    }
}
