<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 06 — Catégories du catalogue (O07 : RG13, RG14, RG18 ; §7.9).
 * Gestionnaire : création, modification, suppression ; pharmacien : lecture.
 * La liste est mise en cache (CatalogueCache) et vidée à chaque écriture
 * sur une catégorie ou un produit.
 */
class Etape06CategoriesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/categories';

    private const UTILISEE = "Opération impossible : cet élément est utilisé par d'autres données.";

    private string $gestionnaire;

    private string $pharmacien;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gestionnaire = $this->jetonPour($this->creerMembre('GESTIONNAIRE'));
        $this->pharmacien = $this->jetonPour($this->creerMembre('PHARMACIEN'));
    }

    private function requete(string $jeton, string $methode, string $url, array $donnees = []): TestResponse
    {
        $this->oublierAuth();

        return $this->json($methode, $url, $donnees, $this->avecJeton($jeton));
    }

    private function gestion(string $methode, string $url, array $donnees = []): TestResponse
    {
        return $this->requete($this->gestionnaire, $methode, $url, $donnees);
    }

    private function categorie(string $libelle, ?string $description = null): Categorie
    {
        return Categorie::create(['libelle' => $libelle, 'description' => $description]);
    }

    /** Produit créé directement (hors API) : sert à rendre une catégorie « utilisée ». */
    private function produitDans(Categorie $categorie): Produit
    {
        return Produit::create([
            'nom_commercial' => 'Produit '.uniqid(), 'type_produit' => 'MEDICAMENT', 'prix_achat' => 10,
            'prix_vente' => 15, 'seuil_alerte' => 5, 'ordonnance_obligatoire' => false,
            'id_categorie' => $categorie->id_categorie,
        ]);
    }

    /** Corps valide de POST /produits (pour passer par ProduitController et son invalidation du cache). */
    private function donneesProduit(int $idCategorie): array
    {
        return ['nom_commercial' => 'Doliprane 1000 mg', 'type_produit' => 'MEDICAMENT', 'prix_achat' => 18.20,
            'prix_vente' => 26.50, 'seuil_alerte' => 10, 'ordonnance_obligatoire' => false, 'id_categorie' => $idCategorie];
    }

    /** Liste (éventuellement depuis le cache) indexée par libellé => nombre de produits. */
    private function liste(): array
    {
        $data = $this->gestion('GET', self::URL)->assertOk()->json('data');

        return array_column($data, 'nombre_produits', 'libelle');
    }

    private function assertInvalide(TestResponse $reponse, string $champ, string $message): void
    {
        $reponse->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonValidationErrors([$champ])
            ->assertJsonPath("errors.{$champ}.0", $message);
        $this->assertStringNotContainsString('SQLSTATE', $reponse->getContent());
    }

    // ==================================================================
    // Lecture (gestionnaire et pharmacien)
    // ==================================================================

    public static function lecteurs(): array
    {
        return ['gestionnaire' => ['gestionnaire'], 'pharmacien' => ['pharmacien']];
    }

    #[DataProvider('lecteurs')]
    public function test_liste_non_paginee_triee_par_libelle_avec_nombre_de_produits(string $lecteur): void
    {
        $vitamines = $this->categorie('Vitamines');
        $antalgiques = $this->categorie('Antalgiques', 'Douleur et fièvre');
        $this->produitDans($vitamines);
        $this->produitDans($vitamines);

        $this->requete($this->{$lecteur}, 'GET', self::URL.'?page=2&par_page=1')
            ->assertOk()
            ->assertJsonMissingPath('meta')
            ->assertExactJson([
                'message' => 'Liste des catégories.',
                'data' => [
                    ['id_categorie' => $antalgiques->id_categorie, 'libelle' => 'Antalgiques', 'description' => 'Douleur et fièvre', 'nombre_produits' => 0],
                    ['id_categorie' => $vitamines->id_categorie, 'libelle' => 'Vitamines', 'description' => null, 'nombre_produits' => 2],
                ],
            ]);
    }

    #[DataProvider('lecteurs')]
    public function test_fiche_d_une_categorie(string $lecteur): void
    {
        $categorie = $this->categorie('Antibiotiques', 'Sur ordonnance');
        $this->produitDans($categorie);

        $this->requete($this->{$lecteur}, 'GET', self::URL."/{$categorie->id_categorie}")
            ->assertOk()
            ->assertExactJson(['message' => 'Catégorie.', 'data' => [
                'id_categorie' => $categorie->id_categorie, 'libelle' => 'Antibiotiques',
                'description' => 'Sur ordonnance', 'nombre_produits' => 1,
            ]]);
    }

    public function test_fiche_inconnue_ou_non_numerique_retourne_404(): void
    {
        $this->gestion('GET', self::URL.'/99999')->assertNotFound()->assertJsonPath('message', 'Ressource introuvable.');
        $this->gestion('GET', self::URL.'/abc')->assertNotFound();
    }

    // ==================================================================
    // Création (RG18)
    // ==================================================================

    public function test_creation_retourne_la_meme_structure_que_la_liste(): void
    {
        $reponse = $this->gestion('POST', self::URL, ['libelle' => 'Antalgiques', 'description' => 'Douleur et fièvre'])
            ->assertCreated();

        $id = $reponse->json('data.id_categorie');
        $reponse->assertExactJson(['message' => 'Catégorie créée.', 'data' => [
            'id_categorie' => $id, 'libelle' => 'Antalgiques', 'description' => 'Douleur et fièvre', 'nombre_produits' => 0,
        ]]);
        $this->assertDatabaseHas('categorie', ['id_categorie' => $id, 'libelle' => 'Antalgiques', 'description' => 'Douleur et fièvre']);

        // Même objet dans la liste et dans la fiche.
        $this->assertSame($reponse->json('data'), $this->gestion('GET', self::URL)->json('data.0'));
        $this->assertSame($reponse->json('data'), $this->gestion('GET', self::URL."/{$id}")->json('data'));
    }

    public static function descriptionsVides(): array
    {
        return ['null' => [['description' => null]], 'vide' => [['description' => '']], 'absente' => [[]]];
    }

    #[DataProvider('descriptionsVides')]
    public function test_creation_sans_description(array $description): void
    {
        $this->gestion('POST', self::URL, ['libelle' => 'Vitamines'] + $description)
            ->assertCreated()
            ->assertJsonPath('data.description', null);
    }

    public function test_creation_avec_libelle_de_80_caracteres_accentues_et_description_de_1000(): void
    {
        $libelle = str_repeat('é', 80);
        $description = str_repeat('è', 1000);

        $this->gestion('POST', self::URL, ['libelle' => $libelle, 'description' => $description])
            ->assertCreated()
            ->assertJsonPath('data.libelle', $libelle)
            ->assertJsonPath('data.description', $description);
    }

    public function test_creation_ignore_un_identifiant_impose(): void
    {
        $existante = $this->categorie('Existante');

        $id = $this->gestion('POST', self::URL, ['libelle' => 'Nouvelle', 'id_categorie' => $existante->id_categorie])
            ->assertCreated()
            ->json('data.id_categorie');

        // Identifiant attribué par la base ; la catégorie existante est intacte.
        $this->assertNotSame($existante->id_categorie, $id);
        $this->assertDatabaseHas('categorie', ['id_categorie' => $existante->id_categorie, 'libelle' => 'Existante']);
        $this->assertDatabaseHas('categorie', ['id_categorie' => $id, 'libelle' => 'Nouvelle']);
    }

    public static function donneesInvalides(): array
    {
        return [
            'libelle absent' => [['description' => 'X'], 'libelle', 'Le champ libellé est obligatoire.'],
            'libelle null' => [['libelle' => null], 'libelle', 'Le champ libellé est obligatoire.'],
            'libelle vide' => [['libelle' => ''], 'libelle', 'Le champ libellé est obligatoire.'],
            'libelle espaces' => [['libelle' => '   '], 'libelle', 'Le champ libellé est obligatoire.'],
            'libelle 81 caracteres' => [['libelle' => str_repeat('a', 81)], 'libelle', 'Le champ libellé ne doit pas dépasser 80 caractères.'],
            'libelle nombre' => [['libelle' => 123], 'libelle', 'Le champ libellé doit être une chaîne de caractères.'],
            'libelle tableau' => [['libelle' => ['a']], 'libelle', 'Le champ libellé doit être une chaîne de caractères.'],
            'description nombre' => [['libelle' => 'X', 'description' => 5], 'description', 'Le champ description doit être une chaîne de caractères.'],
            // G1 : au-delà, la base refusait la valeur (erreur SQL 1406 / 1366, réponse 500).
            'description 1001 caracteres' => [['libelle' => 'X', 'description' => str_repeat('a', 1001)], 'description',
                'Le champ description ne doit pas dépasser 1000 caractères.'],
            'description 70000 caracteres' => [['libelle' => 'X', 'description' => str_repeat('a', 70000)], 'description',
                'Le champ description ne doit pas dépasser 1000 caractères.'],
            'description 40000 accents' => [['libelle' => 'X', 'description' => str_repeat('é', 40000)], 'description',
                'Le champ description ne doit pas dépasser 1000 caractères.'],
        ];
    }

    #[DataProvider('donneesInvalides')]
    public function test_creation_invalide_retourne_422(array $donnees, string $champ, string $message): void
    {
        $this->assertInvalide($this->gestion('POST', self::URL, $donnees), $champ, $message);
        $this->assertSame(0, Categorie::count());
    }

    /** La base compare sans tenir compte de la casse ni des accents (collation utf8mb4_unicode_ci). */
    public static function doublons(): array
    {
        return [
            'identique' => ['Hygiene'],
            'majuscules' => ['HYGIENE'],
            'minuscules' => ['hygiene'],
            'espaces autour' => ['  Hygiene  '],
            'accent' => ['Hygiène'],
            'accent et casse' => ['HYGIÈNE'],
        ];
    }

    #[DataProvider('doublons')]
    public function test_creation_d_un_doublon_retourne_422(string $libelle): void
    {
        $this->categorie('Hygiene');

        $this->assertInvalide($this->gestion('POST', self::URL, ['libelle' => $libelle]), 'libelle', 'Cette valeur de libellé est déjà utilisée.');
        $this->assertSame(1, Categorie::count());
    }

    // ==================================================================
    // Modification (RG18)
    // ==================================================================

    public function test_modification_partielle_retourne_la_categorie_avec_son_nombre_de_produits(): void
    {
        $categorie = $this->categorie('Antalgiques', 'Ancienne');
        $this->produitDans($categorie);
        $this->produitDans($categorie);

        $this->gestion('PUT', self::URL."/{$categorie->id_categorie}", ['description' => 'Douleur et fièvre'])
            ->assertOk()
            ->assertExactJson(['message' => 'Catégorie mise à jour.', 'data' => [
                'id_categorie' => $categorie->id_categorie, 'libelle' => 'Antalgiques',
                'description' => 'Douleur et fièvre', 'nombre_produits' => 2,
            ]]);
    }

    public function test_modification_de_son_propre_libelle_meme_casse_differente(): void
    {
        $categorie = $this->categorie('Antalgiques');
        $url = self::URL."/{$categorie->id_categorie}";

        $this->gestion('PUT', $url, ['libelle' => 'Antalgiques'])->assertOk();
        $this->gestion('PATCH', $url, ['libelle' => 'ANTALGIQUES'])->assertOk()->assertJsonPath('data.libelle', 'ANTALGIQUES');
    }

    public function test_modification_vide_la_description_ou_ne_change_rien(): void
    {
        $categorie = $this->categorie('Vitamines', 'Compléments');
        $url = self::URL."/{$categorie->id_categorie}";

        $this->gestion('PUT', $url, [])->assertOk()->assertJsonPath('data.description', 'Compléments');
        $this->gestion('PUT', $url, ['description' => null])->assertOk()->assertJsonPath('data.description', null);
        $this->assertDatabaseHas('categorie', ['id_categorie' => $categorie->id_categorie, 'libelle' => 'Vitamines', 'description' => null]);
    }

    public static function modificationsInvalides(): array
    {
        return [
            'libelle null' => [['libelle' => null], 'libelle', 'Le champ libellé est obligatoire.'],
            'libelle vide' => [['libelle' => ''], 'libelle', 'Le champ libellé est obligatoire.'],
            'libelle 81 caracteres' => [['libelle' => str_repeat('a', 81)], 'libelle', 'Le champ libellé ne doit pas dépasser 80 caractères.'],
            'libelle d une autre categorie' => [['libelle' => 'vitamines'], 'libelle', 'Cette valeur de libellé est déjà utilisée.'],
            'description 1001 caracteres' => [['description' => str_repeat('a', 1001)], 'description',
                'Le champ description ne doit pas dépasser 1000 caractères.'],
            'description 70000 caracteres' => [['description' => str_repeat('a', 70000)], 'description',
                'Le champ description ne doit pas dépasser 1000 caractères.'],
        ];
    }

    #[DataProvider('modificationsInvalides')]
    public function test_modification_invalide_retourne_422(array $donnees, string $champ, string $message): void
    {
        $this->categorie('Vitamines');
        $categorie = $this->categorie('Antalgiques', 'Douleur');

        $this->assertInvalide($this->gestion('PUT', self::URL."/{$categorie->id_categorie}", $donnees), $champ, $message);
        $this->assertDatabaseHas('categorie', ['id_categorie' => $categorie->id_categorie, 'libelle' => 'Antalgiques', 'description' => 'Douleur']);
    }

    public function test_modification_d_une_categorie_inconnue_retourne_404(): void
    {
        $this->gestion('PUT', self::URL.'/99999', ['libelle' => 'X'])->assertNotFound();
    }

    // ==================================================================
    // Suppression (RG18) — refusée si la catégorie contient des produits (RG13)
    // ==================================================================

    public function test_suppression_d_une_categorie_vide(): void
    {
        $categorie = $this->categorie('Temporaire');

        $this->gestion('DELETE', self::URL."/{$categorie->id_categorie}")
            ->assertOk()
            ->assertExactJson(['message' => 'Catégorie supprimée.', 'data' => null]);
        $this->assertDatabaseMissing('categorie', ['id_categorie' => $categorie->id_categorie]);

        $this->gestion('DELETE', self::URL."/{$categorie->id_categorie}")->assertNotFound();
    }

    public function test_suppression_d_une_categorie_utilisee_retourne_409(): void
    {
        $categorie = $this->categorie('Antalgiques');
        $produit = $this->produitDans($categorie);

        $this->gestion('DELETE', self::URL."/{$categorie->id_categorie}")
            ->assertStatus(409)
            ->assertExactJson(['message' => self::UTILISEE, 'data' => null]);
        $this->assertDatabaseHas('categorie', ['id_categorie' => $categorie->id_categorie]);
        $this->assertDatabaseHas('produit', ['id_produit' => $produit->id_produit, 'id_categorie' => $categorie->id_categorie]);

        // Une fois le produit retiré, la suppression est acceptée.
        $this->gestion('DELETE', "/api/v1/produits/{$produit->id_produit}")->assertOk();
        $this->gestion('DELETE', self::URL."/{$categorie->id_categorie}")->assertOk();
    }

    public function test_suppression_d_une_categorie_inconnue_retourne_404(): void
    {
        $this->gestion('DELETE', self::URL.'/99999')->assertNotFound();
    }

    // ==================================================================
    // Cache de la liste (CatalogueCache) : invalidation
    // ==================================================================

    public function test_le_cache_est_vide_apres_chaque_ecriture_sur_une_categorie(): void
    {
        $this->assertSame([], $this->liste()); // met la liste (vide) en cache

        $id = $this->gestion('POST', self::URL, ['libelle' => 'Antalgiques'])->json('data.id_categorie');
        $this->assertSame(['Antalgiques' => 0], $this->liste());

        $this->gestion('PUT', self::URL."/{$id}", ['libelle' => 'Antidouleurs'])->assertOk();
        $this->assertSame(['Antidouleurs' => 0], $this->liste());

        $this->gestion('DELETE', self::URL."/{$id}")->assertOk();
        $this->assertSame([], $this->liste());
    }

    public function test_le_cache_est_vide_apres_chaque_ecriture_sur_un_produit(): void
    {
        $antalgiques = $this->categorie('Antalgiques');
        $vitamines = $this->categorie('Vitamines');
        $this->assertSame(['Antalgiques' => 0, 'Vitamines' => 0], $this->liste());

        $idProduit = $this->gestion('POST', '/api/v1/produits', $this->donneesProduit($antalgiques->id_categorie))
            ->assertCreated()->json('data.id_produit');
        $this->assertSame(['Antalgiques' => 1, 'Vitamines' => 0], $this->liste());

        $this->gestion('PUT', "/api/v1/produits/{$idProduit}", ['id_categorie' => $vitamines->id_categorie])->assertOk();
        $this->assertSame(['Antalgiques' => 0, 'Vitamines' => 1], $this->liste());

        $this->gestion('DELETE', "/api/v1/produits/{$idProduit}")->assertOk();
        $this->assertSame(['Antalgiques' => 0, 'Vitamines' => 0], $this->liste());
    }

    public function test_le_pharmacien_lit_la_liste_a_jour(): void
    {
        $this->requete($this->pharmacien, 'GET', self::URL)->assertOk()->assertJsonCount(0, 'data');

        $this->gestion('POST', self::URL, ['libelle' => 'Dermatologie'])->assertCreated();

        $this->requete($this->pharmacien, 'GET', self::URL)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.libelle', 'Dermatologie');
    }

    /**
     * G3 (comportement documenté, non modifié) : une écriture faite hors API (seeder, SQL direct)
     * n'invalide pas le cache ; la liste reste inchangée jusqu'à la prochaine écriture par l'API
     * ou un « php artisan cache:clear ». La fiche, elle, n'est jamais en cache.
     */
    public function test_une_ecriture_hors_api_n_apparait_qu_apres_invalidation(): void
    {
        $this->assertSame([], $this->liste());

        $horsApi = $this->categorie('Ajoutee hors API');
        $this->assertSame([], $this->liste());
        $this->gestion('GET', self::URL."/{$horsApi->id_categorie}")->assertOk()->assertJsonPath('data.libelle', 'Ajoutee hors API');

        $this->gestion('POST', self::URL, ['libelle' => 'Par API'])->assertCreated();
        $this->assertSame(['Ajoutee hors API' => 0, 'Par API' => 0], $this->liste());
    }
}
