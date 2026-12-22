<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Défaut B1 — GET /categories répondait 500 au deuxième appel.
 *
 * config/cache.php interdit la désérialisation d'objets ('serializable_classes' => false) :
 * la collection Eloquent mise en cache revenait en __PHP_Incomplete_Class.
 * phpunit.xml force le cache "array", qui ne sérialise pas : le défaut n'apparaît
 * qu'avec un vrai pilote. Ces tests utilisent donc les pilotes "file" (.env) et "database".
 */
class CatalogueCacheB1Test extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/categories';

    private const CLE = 'catalogue.categories';

    private string $jeton;

    private string $dossierCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jeton = $this->jetonPour($this->creerMembre('GESTIONNAIRE'));
        // Dossier dédié : le cache "file" réel de l'application n'est jamais touché.
        $this->dossierCache = storage_path('framework/testing/cache-b1');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierCache);
        parent::tearDown();
    }

    public static function pilotes(): array
    {
        return ['file' => ['file'], 'database' => ['database']];
    }

    /** Active un vrai pilote de cache, avec la configuration de l'application (aucun objet désérialisable). */
    private function utiliserPilote(string $pilote): void
    {
        config([
            'cache.default' => $pilote,
            'cache.stores.file.path' => $this->dossierCache,
            'cache.serializable_classes' => false,
        ]);
        app('cache')->forgetDriver($pilote);
        Cache::forget(self::CLE);
    }

    private function lister(): TestResponse
    {
        $this->oublierAuth();

        return $this->getJson(self::URL, $this->avecJeton($this->jeton));
    }

    private function catalogue(): void
    {
        $antalgiques = Categorie::create(['libelle' => 'Antalgiques', 'description' => 'Douleur']);
        Categorie::create(['libelle' => 'Dermocosmétique']);
        Produit::create([
            'nom_commercial' => 'Doliprane', 'type_produit' => 'MEDICAMENT', 'prix_achat' => 12.50,
            'prix_vente' => 18.90, 'seuil_alerte' => 10, 'ordonnance_obligatoire' => false,
            'id_categorie' => $antalgiques->id_categorie,
        ]);
    }

    #[DataProvider('pilotes')]
    public function test_le_deuxieme_appel_est_servi_par_le_cache_sans_erreur(string $pilote): void
    {
        $this->utiliserPilote($pilote);
        $this->catalogue();

        $premier = $this->lister()->assertOk();
        $this->assertIsArray(Cache::get(self::CLE), 'Le cache ne doit contenir que des tableaux.');

        $second = $this->lister()->assertOk();
        $this->assertSame($premier->json('data'), $second->json('data'));
        $second->assertJsonPath('data.0.libelle', 'Antalgiques')
            ->assertJsonPath('data.0.nombre_produits', 1)
            ->assertJsonPath('data.0.description', 'Douleur')
            ->assertJsonPath('data.1.libelle', 'Dermocosmétique')
            ->assertJsonPath('data.1.nombre_produits', 0)
            ->assertJsonPath('data.1.description', null);

        // Troisième appel : toujours correct.
        $this->lister()->assertOk()->assertJsonCount(2, 'data');
    }

    #[DataProvider('pilotes')]
    public function test_la_liste_vient_bien_du_cache_puis_est_rafraichie_apres_une_ecriture(string $pilote): void
    {
        $this->utiliserPilote($pilote);
        $this->catalogue();
        $this->lister()->assertOk()->assertJsonCount(2, 'data');

        // Insertion hors API : le cache n'est pas vidé, la liste reste celle du cache.
        DB::table('categorie')->insert(['libelle' => 'Hors API']);
        $this->lister()->assertOk()->assertJsonCount(2, 'data');

        // Écriture par l'API : le cache est vidé, la liste est recalculée.
        $this->oublierAuth();
        $this->postJson(self::URL, ['libelle' => 'Antibiotiques'], $this->avecJeton($this->jeton))->assertCreated();
        $this->lister()->assertOk()->assertJsonCount(4, 'data');
        $this->lister()->assertOk()->assertJsonCount(4, 'data');
    }

    #[DataProvider('pilotes')]
    public function test_une_ancienne_valeur_objet_en_cache_est_recalculee(string $pilote): void
    {
        $this->utiliserPilote($pilote);
        $this->catalogue();

        // Valeur écrite avant le correctif : une collection Eloquent sérialisée.
        Cache::forever(self::CLE, Categorie::withCount('produits')->orderBy('libelle')->get());

        $this->lister()->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.nombre_produits', 1);
        $this->assertIsArray(Cache::get(self::CLE));
        $this->lister()->assertOk()->assertJsonCount(2, 'data');
    }
}
