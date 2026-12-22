<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 07 — Produits du catalogue (O07 : RG12 à RG18, RG71 ; §7.9).
 * Gestionnaire : création, modification, suppression ; pharmacien : lecture.
 * Interactions : prix unitaire figé dans la ligne (RG48), ordonnance vérifiée
 * à la validation (RG72), seuil d'alerte et stock faible (RG40).
 */
class Etape07ProduitsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/produits';

    private const UTILISE = "Opération impossible : cet élément est utilisé par d'autres données.";

    private string $gestionnaire;

    private string $pharmacien;

    private Categorie $antalgiques;

    private Categorie $hygiene;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gestionnaire = $this->jetonPour($this->creerMembre('GESTIONNAIRE'));
        $this->pharmacien = $this->jetonPour($this->creerMembre('PHARMACIEN'));
        $this->antalgiques = Categorie::create(['libelle' => 'Antalgiques']);
        $this->hygiene = Categorie::create(['libelle' => 'Hygiène']);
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

    private function vente(string $methode, string $url, array $donnees = []): TestResponse
    {
        return $this->requete($this->pharmacien, $methode, $url, $donnees);
    }

    /** Corps complet et valide de POST /produits. */
    private function donnees(array $attributs = []): array
    {
        return array_merge([
            'nom_commercial' => 'Doliprane 1000 mg', 'type_produit' => 'MEDICAMENT', 'forme' => 'Comprimé',
            'dosage' => '1000 mg', 'prix_achat' => 18.20, 'prix_vente' => 26.50, 'seuil_alerte' => 10,
            'ordonnance_obligatoire' => false, 'id_categorie' => $this->antalgiques->id_categorie,
        ], $attributs);
    }

    /** Produit créé directement (hors API). */
    private function produit(array $attributs = []): Produit
    {
        return Produit::create($this->donnees($attributs));
    }

    /** Lot reçu par l'API (le trigger crée le mouvement d'entrée). */
    private function lot(Produit $produit, int $quantite, ?string $peremption = null): void
    {
        $this->gestion('POST', '/api/v1/lots', [
            'numero_lot' => 'L'.uniqid(), 'date_reception' => now()->toDateString(),
            'date_peremption' => $peremption ?? now()->addYear()->toDateString(),
            'qte_initiale' => $quantite, 'id_produit' => $produit->id_produit,
        ])->assertCreated();
    }

    private function client(): int
    {
        return $this->vente('POST', '/api/v1/clients', ['nom_client' => 'Alaoui', 'prenom_client' => 'Fatima Zahra'])
            ->assertCreated()->json('data.id_client');
    }

    /** Commande en attente contenant ces produits (quantité 1 chacun). */
    private function commande(Produit ...$produits): int
    {
        return $this->vente('POST', '/api/v1/commandes', [
            'id_client' => $this->client(),
            'lignes' => array_map(fn (Produit $p) => ['id_produit' => $p->id_produit, 'qte_vendue' => 1], $produits),
        ])->assertCreated()->json('data.id_commande');
    }

    /** Prix unitaire de chaque ligne d'une commande, indexé par produit. */
    private function prixDesLignes(int $idCommande): array
    {
        $lignes = $this->vente('GET', "/api/v1/commandes/{$idCommande}")->assertOk()->json('data.lignes');

        return array_column($lignes, 'prix_unitaire', 'id_produit');
    }

    /** Structure exacte d'un produit dans une réponse (catégorie incluse, sans nombre_produits). */
    private function attendu(Produit $produit): array
    {
        $produit->refresh();

        return [
            'id_produit' => $produit->id_produit, 'nom_commercial' => $produit->nom_commercial,
            'type_produit' => $produit->type_produit, 'forme' => $produit->forme, 'dosage' => $produit->dosage,
            'prix_achat' => $produit->prix_achat, 'prix_vente' => $produit->prix_vente,
            'seuil_alerte' => $produit->seuil_alerte, 'ordonnance_obligatoire' => $produit->ordonnance_obligatoire,
            'id_categorie' => $produit->id_categorie,
            'categorie' => ['id_categorie' => $produit->categorie->id_categorie, 'libelle' => $produit->categorie->libelle,
                'description' => $produit->categorie->description],
        ];
    }

    private function assertInvalide(TestResponse $reponse, string $champ, string $message): void
    {
        $reponse->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath("errors.{$champ}", [$message]); // un seul message par champ
        $this->assertStringNotContainsString('SQLSTATE', $reponse->getContent());
    }

    // ==================================================================
    // Lecture (gestionnaire et pharmacien, §7.9)
    // ==================================================================

    public static function lecteurs(): array
    {
        return ['gestionnaire' => ['gestionnaire'], 'pharmacien' => ['pharmacien']];
    }

    #[DataProvider('lecteurs')]
    public function test_liste_paginee_triee_par_nom_commercial(string $lecteur): void
    {
        $this->produit(['nom_commercial' => 'Spasfon']);
        $amox = $this->produit(['nom_commercial' => 'Amoxicilline 1 g']);
        $this->produit(['nom_commercial' => 'Doliprane 1000 mg']);

        $this->requete($this->{$lecteur}, 'GET', self::URL.'?par_page=2')
            ->assertOk()
            ->assertJsonPath('message', 'Liste des produits.')
            ->assertJsonPath('meta', ['page' => 1, 'par_page' => 2, 'total' => 3, 'derniere_page' => 2])
            ->assertJsonPath('data.0', $this->attendu($amox))
            ->assertJsonPath('data.1.nom_commercial', 'Doliprane 1000 mg');

        $this->requete($this->{$lecteur}, 'GET', self::URL.'?par_page=2&page=2')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nom_commercial', 'Spasfon');
    }

    #[DataProvider('lecteurs')]
    public function test_fiche_d_un_produit(string $lecteur): void
    {
        $produit = $this->produit();

        $this->requete($this->{$lecteur}, 'GET', self::URL."/{$produit->id_produit}")
            ->assertOk()
            ->assertExactJson(['message' => 'Produit.', 'data' => $this->attendu($produit)]);
    }

    public function test_fiche_inconnue_ou_non_numerique_retourne_404(): void
    {
        $this->gestion('GET', self::URL.'/99999')->assertNotFound()->assertJsonPath('message', 'Ressource introuvable.');
        $this->gestion('GET', self::URL.'/abc')->assertNotFound();
    }

    public static function filtres(): array
    {
        return [
            'recherche par nom (sans casse)' => ['q=DOLI', ['Doliprane 1000 mg']],
            'recherche partielle' => ['q=crème', ['Crème hydratante 50 ml']],
            'categorie' => ['id_categorie=HYGIENE', ['Crème hydratante 50 ml', 'Gel douche']],
            'type parapharmacie' => ['type_produit=PARAPHARMACIE', ['Crème hydratante 50 ml', 'Gel douche']],
            'type medicament' => ['type_produit=MEDICAMENT', ['Amoxicilline 1 g', 'Doliprane 1000 mg']],
            'sur ordonnance' => ['ordonnance_obligatoire=1', ['Amoxicilline 1 g']],
            'sans ordonnance' => ['ordonnance_obligatoire=0', ['Crème hydratante 50 ml', 'Doliprane 1000 mg', 'Gel douche']],
            'filtres combines' => ['type_produit=PARAPHARMACIE&q=gel&id_categorie=HYGIENE', ['Gel douche']],
            // Valeurs invalides : comportement conservé (aucune erreur, filtre appliqué tel quel).
            'type inconnu => liste vide' => ['type_produit=XYZ', []],
            'categorie non numerique => liste vide' => ['id_categorie=abc', []],
            'ordonnance non booleenne => lue comme faux' => ['ordonnance_obligatoire=abc', ['Crème hydratante 50 ml', 'Doliprane 1000 mg', 'Gel douche']],
        ];
    }

    #[DataProvider('filtres')]
    public function test_filtres_de_la_liste(string $requete, array $noms): void
    {
        $this->produit(['nom_commercial' => 'Doliprane 1000 mg']);
        $this->produit(['nom_commercial' => 'Amoxicilline 1 g', 'ordonnance_obligatoire' => true]);
        $this->produit(['nom_commercial' => 'Crème hydratante 50 ml', 'type_produit' => 'PARAPHARMACIE',
            'id_categorie' => $this->hygiene->id_categorie]);
        $this->produit(['nom_commercial' => 'Gel douche', 'type_produit' => 'PARAPHARMACIE',
            'id_categorie' => $this->hygiene->id_categorie]);

        $requete = str_replace('HYGIENE', (string) $this->hygiene->id_categorie, $requete);
        $data = $this->requete($this->pharmacien, 'GET', self::URL.'?'.$requete)->assertOk()->json('data');

        $this->assertSame($noms, array_column($data, 'nom_commercial'));
    }

    // ==================================================================
    // Création (RG12 à RG16, RG18, RG71)
    // ==================================================================

    public function test_creation_retourne_la_meme_structure_que_la_fiche(): void
    {
        $reponse = $this->gestion('POST', self::URL, $this->donnees())->assertCreated();

        $produit = Produit::findOrFail($reponse->json('data.id_produit'));
        $reponse->assertExactJson(['message' => 'Produit créé.', 'data' => $this->attendu($produit)]);
        $reponse->assertJsonPath('data.prix_achat', '18.20')->assertJsonPath('data.prix_vente', '26.50');
        $this->assertSame($reponse->json('data'), $this->gestion('GET', self::URL."/{$produit->id_produit}")->json('data'));
        $this->assertSame($reponse->json('data'), $this->gestion('GET', self::URL)->json('data.0'));
    }

    public function test_creation_minimale_sans_forme_ni_dosage(): void
    {
        $donnees = $this->donnees();
        unset($donnees['forme'], $donnees['dosage']);

        $this->gestion('POST', self::URL, $donnees)
            ->assertCreated()
            ->assertJsonPath('data.forme', null)
            ->assertJsonPath('data.dosage', null);
    }

    public static function creationsAcceptees(): array
    {
        return [
            'forme vide devient null' => [['forme' => '', 'dosage' => null], 'forme', null],
            'prix en chaines' => [['prix_achat' => '18.2', 'prix_vente' => '26.50'], 'prix_vente', '26.50'],
            'prix nuls' => [['prix_achat' => 0, 'prix_vente' => 0], 'prix_vente', '0.00'],
            'prix maximal' => [['prix_vente' => 99999999.99], 'prix_vente', '99999999.99'],
            'prix de vente inferieur au prix d achat' => [['prix_achat' => 30, 'prix_vente' => 20], 'prix_vente', '20.00'],
            'seuil nul' => [['seuil_alerte' => 0], 'seuil_alerte', 0],
            'seuil en chaine' => [['seuil_alerte' => '10'], 'seuil_alerte', 10],
            'seuil maximal INT' => [['seuil_alerte' => 2147483647], 'seuil_alerte', 2147483647],
            'ordonnance true' => [['ordonnance_obligatoire' => true], 'ordonnance_obligatoire', true],
            'ordonnance 1' => [['ordonnance_obligatoire' => 1], 'ordonnance_obligatoire', true],
            'ordonnance "1"' => [['ordonnance_obligatoire' => '1'], 'ordonnance_obligatoire', true],
            'ordonnance 0' => [['ordonnance_obligatoire' => 0], 'ordonnance_obligatoire', false],
            'ordonnance "0"' => [['ordonnance_obligatoire' => '0'], 'ordonnance_obligatoire', false],
            'parapharmacie sur ordonnance' => [['type_produit' => 'PARAPHARMACIE', 'ordonnance_obligatoire' => true], 'type_produit', 'PARAPHARMACIE'],
            'nom de 100 caracteres' => [['nom_commercial' => str_repeat('é', 100)], 'nom_commercial', str_repeat('é', 100)],
        ];
    }

    #[DataProvider('creationsAcceptees')]
    public function test_creation_acceptee(array $attributs, string $champ, mixed $attendu): void
    {
        $this->gestion('POST', self::URL, $this->donnees($attributs))
            ->assertCreated()
            ->assertJsonPath("data.{$champ}", $attendu);
    }

    public function test_deux_produits_peuvent_porter_le_meme_nom(): void
    {
        $this->gestion('POST', self::URL, $this->donnees())->assertCreated();
        $this->gestion('POST', self::URL, $this->donnees())->assertCreated();

        $this->assertSame(2, Produit::where('nom_commercial', 'Doliprane 1000 mg')->count());
    }

    public function test_creation_ignore_un_identifiant_impose(): void
    {
        $existant = $this->produit(['nom_commercial' => 'Existant']);

        $id = $this->gestion('POST', self::URL, $this->donnees(['id_produit' => $existant->id_produit]))
            ->assertCreated()->json('data.id_produit');

        $this->assertNotSame($existant->id_produit, $id);
        $this->assertSame('Existant', $existant->refresh()->nom_commercial);
    }

    public static function creationsInvalides(): array
    {
        return [
            'nom absent' => [['nom_commercial' => null], 'nom_commercial', 'Le champ nom commercial est obligatoire.'],
            'nom 101 caracteres' => [['nom_commercial' => str_repeat('a', 101)], 'nom_commercial', 'Le champ nom commercial ne doit pas dépasser 100 caractères.'],
            'type absent' => [['type_produit' => ''], 'type_produit', 'Le champ type de produit est obligatoire.'],
            'type en minuscules' => [['type_produit' => 'medicament'], 'type_produit', 'La valeur du champ type de produit est invalide.'],
            'type inconnu' => [['type_produit' => 'COSMETIQUE'], 'type_produit', 'La valeur du champ type de produit est invalide.'],
            'forme 51 caracteres' => [['forme' => str_repeat('a', 51)], 'forme', 'Le champ forme ne doit pas dépasser 50 caractères.'],
            'dosage 31 caracteres' => [['dosage' => str_repeat('a', 31)], 'dosage', 'Le champ dosage ne doit pas dépasser 30 caractères.'],
            'prix d achat absent' => [['prix_achat' => null], 'prix_achat', "Le champ prix d'achat est obligatoire."],
            'prix d achat negatif' => [['prix_achat' => -1], 'prix_achat', "Le champ prix d'achat doit être supérieur ou égal à 0."],
            // C2 : un seul message (avant : « doit être un nombre » + « au plus 2 décimales »).
            'prix avec virgule' => [['prix_vente' => '26,50'], 'prix_vente', 'Le champ prix de vente doit être un nombre.'],
            'prix texte' => [['prix_achat' => 'gratuit'], 'prix_achat', "Le champ prix d'achat doit être un nombre."],
            'prix 3 decimales' => [['prix_vente' => 26.505], 'prix_vente', 'Le champ prix de vente doit avoir au plus 2 décimales.'],
            'prix notation scientifique' => [['prix_vente' => '1e3'], 'prix_vente', 'Le champ prix de vente doit avoir au plus 2 décimales.'],
            'prix trop grand' => [['prix_vente' => 100000000], 'prix_vente', 'Le champ prix de vente doit être inférieur ou égal à 99999999.99.'],
            'seuil absent' => [['seuil_alerte' => null], 'seuil_alerte', "Le champ seuil d'alerte est obligatoire."],
            'seuil negatif' => [['seuil_alerte' => -1], 'seuil_alerte', "Le champ seuil d'alerte doit être supérieur ou égal à 0."],
            'seuil decimal' => [['seuil_alerte' => 1.5], 'seuil_alerte', "Le champ seuil d'alerte doit être un nombre entier."],
            // C1 (P1) : au-delà de la colonne INT, erreur SQL 1264 (réponse 500).
            'seuil au dela de INT' => [['seuil_alerte' => 2147483648], 'seuil_alerte', "Le champ seuil d'alerte doit être inférieur ou égal à 2147483647."],
            'seuil tres grand' => [['seuil_alerte' => 99999999999999], 'seuil_alerte', "Le champ seuil d'alerte doit être inférieur ou égal à 2147483647."],
            'ordonnance absente' => [['ordonnance_obligatoire' => null], 'ordonnance_obligatoire', 'Le champ ordonnance obligatoire est obligatoire.'],
            'ordonnance "true"' => [['ordonnance_obligatoire' => 'true'], 'ordonnance_obligatoire', 'Le champ ordonnance obligatoire doit être vrai ou faux.'],
            'ordonnance "oui"' => [['ordonnance_obligatoire' => 'oui'], 'ordonnance_obligatoire', 'Le champ ordonnance obligatoire doit être vrai ou faux.'],
            'categorie absente' => [['id_categorie' => null], 'id_categorie', 'Le champ catégorie est obligatoire.'],
            'categorie inexistante' => [['id_categorie' => 99999], 'id_categorie', "L'élément choisi pour catégorie n'existe pas."],
            'categorie non numerique' => [['id_categorie' => 'abc'], 'id_categorie', 'Le champ catégorie doit être un nombre entier.'],
        ];
    }

    #[DataProvider('creationsInvalides')]
    public function test_creation_invalide_retourne_422(array $attributs, string $champ, string $message): void
    {
        $this->assertInvalide($this->gestion('POST', self::URL, $this->donnees($attributs)), $champ, $message);
        $this->assertSame(0, Produit::count());
    }

    public function test_creation_avec_un_corps_vide_signale_tous_les_champs_obligatoires(): void
    {
        $this->gestion('POST', self::URL, [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom_commercial', 'type_produit', 'prix_achat', 'prix_vente', 'seuil_alerte',
                'ordonnance_obligatoire', 'id_categorie'])
            ->assertJsonMissingValidationErrors(['forme', 'dosage']);
    }

    // ==================================================================
    // Modification (RG18)
    // ==================================================================

    public function test_modification_partielle_retourne_la_meme_structure(): void
    {
        $produit = $this->produit();

        $reponse = $this->gestion('PUT', self::URL."/{$produit->id_produit}", ['prix_vente' => 27, 'seuil_alerte' => 20])
            ->assertOk()
            ->assertJsonPath('data.prix_vente', '27.00')
            ->assertJsonPath('data.seuil_alerte', 20)
            ->assertJsonPath('data.nom_commercial', 'Doliprane 1000 mg')
            ->assertJsonPath('data.prix_achat', '18.20');

        $reponse->assertExactJson(['message' => 'Produit mis à jour.', 'data' => $this->attendu($produit)]);
    }

    public function test_modification_de_la_categorie_du_type_et_de_l_ordonnance(): void
    {
        $produit = $this->produit();

        $this->gestion('PATCH', self::URL."/{$produit->id_produit}", [
            'id_categorie' => $this->hygiene->id_categorie, 'type_produit' => 'PARAPHARMACIE', 'ordonnance_obligatoire' => true,
        ])->assertOk()
            ->assertJsonPath('data.id_categorie', $this->hygiene->id_categorie)
            ->assertJsonPath('data.categorie.libelle', 'Hygiène')
            ->assertJsonPath('data.type_produit', 'PARAPHARMACIE')
            ->assertJsonPath('data.ordonnance_obligatoire', true);
    }

    public function test_modification_vide_la_forme_ou_ne_change_rien(): void
    {
        $produit = $this->produit();
        $url = self::URL."/{$produit->id_produit}";

        $this->gestion('PUT', $url, [])->assertOk()->assertJsonPath('data.forme', 'Comprimé');
        $this->gestion('PUT', $url, ['forme' => null, 'dosage' => ''])->assertOk()
            ->assertJsonPath('data.forme', null)->assertJsonPath('data.dosage', null);
    }

    public static function modificationsInvalides(): array
    {
        return [
            'nom null' => [['nom_commercial' => null], 'nom_commercial', 'Le champ nom commercial est obligatoire.'],
            'type inconnu' => [['type_produit' => 'X'], 'type_produit', 'La valeur du champ type de produit est invalide.'],
            'prix avec virgule' => [['prix_achat' => '18,20'], 'prix_achat', "Le champ prix d'achat doit être un nombre."],
            'prix negatif' => [['prix_vente' => -0.01], 'prix_vente', 'Le champ prix de vente doit être supérieur ou égal à 0.'],
            'seuil au dela de INT' => [['seuil_alerte' => 2147483648], 'seuil_alerte', "Le champ seuil d'alerte doit être inférieur ou égal à 2147483647."],
            'seuil null' => [['seuil_alerte' => null], 'seuil_alerte', "Le champ seuil d'alerte est obligatoire."],
            'ordonnance "true"' => [['ordonnance_obligatoire' => 'true'], 'ordonnance_obligatoire', 'Le champ ordonnance obligatoire doit être vrai ou faux.'],
            'categorie null' => [['id_categorie' => null], 'id_categorie', 'Le champ catégorie est obligatoire.'],
            'categorie inexistante' => [['id_categorie' => 99999], 'id_categorie', "L'élément choisi pour catégorie n'existe pas."],
        ];
    }

    #[DataProvider('modificationsInvalides')]
    public function test_modification_invalide_retourne_422(array $attributs, string $champ, string $message): void
    {
        $produit = $this->produit();
        $avant = (array) DB::table('produit')->where('id_produit', $produit->id_produit)->first();

        $this->assertInvalide($this->gestion('PUT', self::URL."/{$produit->id_produit}", $attributs), $champ, $message);
        $this->assertSame($avant, (array) DB::table('produit')->where('id_produit', $produit->id_produit)->first());
    }

    public function test_modification_d_un_produit_inconnu_retourne_404(): void
    {
        $this->gestion('PUT', self::URL.'/99999', ['prix_vente' => 1])->assertNotFound();
    }

    // ==================================================================
    // Suppression (RG18) — refusée si le produit est utilisé (RG17, RG47, RG78)
    // ==================================================================

    public function test_suppression_d_un_produit_libre(): void
    {
        $produit = $this->produit();

        $this->gestion('DELETE', self::URL."/{$produit->id_produit}")
            ->assertOk()
            ->assertExactJson(['message' => 'Produit supprimé.', 'data' => null]);
        $this->assertDatabaseMissing('produit', ['id_produit' => $produit->id_produit]);

        $this->gestion('DELETE', self::URL."/{$produit->id_produit}")->assertNotFound();
    }

    public static function utilisations(): array
    {
        return ['un lot' => ['lot'], 'une commande fournisseur' => ['commande_fournisseur'], 'une ligne de vente' => ['ligne']];
    }

    #[DataProvider('utilisations')]
    public function test_suppression_d_un_produit_utilise_retourne_409(string $utilisation): void
    {
        $produit = $this->produit();
        match ($utilisation) {
            'lot' => $this->lot($produit, 5),
            'commande_fournisseur' => $this->gestion('POST', '/api/v1/commandes-fournisseurs', [
                'date_cmd_fourn' => now()->toDateString(), 'qte_commandee' => 10, 'montant_cmd_fourn' => 182,
                'id_fournisseur' => $this->gestion('POST', '/api/v1/fournisseurs', ['raison_sociale' => 'Sothema'])->json('data.id_fournisseur'),
                'id_produit' => $produit->id_produit,
            ])->assertCreated(),
            'ligne' => $this->commande($produit),
        };
        $avant = (array) DB::table('produit')->where('id_produit', $produit->id_produit)->first();

        $this->gestion('DELETE', self::URL."/{$produit->id_produit}")
            ->assertStatus(409)
            ->assertExactJson(['message' => self::UTILISE, 'data' => null]);
        $this->assertSame($avant, (array) DB::table('produit')->where('id_produit', $produit->id_produit)->first());
    }

    public function test_suppression_d_un_produit_inconnu_retourne_404(): void
    {
        $this->gestion('DELETE', self::URL.'/99999')->assertNotFound();
    }

    // ==================================================================
    // Interactions avec les ventes et le stock
    // ==================================================================

    /** RG48 : la ligne garde le prix du moment de l'ajout ; une nouvelle ligne prend le prix actuel. */
    public function test_un_changement_de_prix_ne_modifie_pas_les_lignes_existantes(): void
    {
        $doliprane = $this->produit(['prix_vente' => 26.50]);
        $spasfon = $this->produit(['nom_commercial' => 'Spasfon', 'prix_vente' => 10]);
        $this->lot($doliprane, 5);
        $this->lot($spasfon, 5);
        $commande = $this->commande($doliprane);

        $this->gestion('PUT', self::URL."/{$doliprane->id_produit}", ['prix_vente' => 30])->assertOk();
        $this->gestion('PUT', self::URL."/{$spasfon->id_produit}", ['prix_vente' => 12])->assertOk();
        $this->vente('POST', "/api/v1/commandes/{$commande}/lignes", ['id_produit' => $spasfon->id_produit, 'qte_vendue' => 1])->assertCreated();

        $this->assertSame([$doliprane->id_produit => '26.50', $spasfon->id_produit => '12.00'], $this->prixDesLignes($commande));

        // Le montant calculé à la validation utilise les prix figés : 26.50 + 12.00.
        $this->vente('PATCH', "/api/v1/commandes/{$commande}/valider")
            ->assertOk()->assertJsonPath('data.montant_commande', '38.50');

        // Une nouvelle commande prend le prix actuel.
        $this->assertSame([$doliprane->id_produit => '30.00'], $this->prixDesLignes($this->commande($doliprane)));
    }

    /** RG72 : un produit devenu « sur ordonnance » bloque la validation d'une commande sans ordonnance. */
    public function test_un_produit_sur_ordonnance_bloque_la_validation_sans_ordonnance(): void
    {
        $libre = $this->produit(['nom_commercial' => 'Doliprane 1000 mg']);
        $amox = $this->produit(['nom_commercial' => 'Amoxicilline 1 g']);
        $this->lot($libre, 5);
        $this->lot($amox, 5);

        // Témoin : sans produit sur ordonnance, la validation réussit.
        $this->vente('PATCH', '/api/v1/commandes/'.$this->commande($libre).'/valider')->assertOk();

        $commande = $this->commande($amox);
        $this->gestion('PATCH', self::URL."/{$amox->id_produit}", ['ordonnance_obligatoire' => true])->assertOk();

        $this->vente('PATCH', "/api/v1/commandes/{$commande}/valider")
            ->assertStatus(422)
            ->assertExactJson(['message' => "Ordonnance obligatoire : au moins un produit de la commande l'exige", 'data' => null]);
        $this->vente('GET', "/api/v1/commandes/{$commande}")->assertOk()
            ->assertJsonPath('data.statut_commande', 'EN_ATTENTE')
            ->assertJsonPath('data.montant_commande', '0.00');
    }

    /** RG40 : stock faible quand le stock disponible (lots non périmés) est inférieur ou égal au seuil. */
    public function test_le_seuil_d_alerte_est_pris_en_compte_par_le_stock_faible(): void
    {
        $produit = $this->produit(['seuil_alerte' => 10]);
        $this->lot($produit, 11);
        $faibles = fn () => array_column($this->gestion('GET', '/api/v1/stock/faible')->assertOk()->json('data'), 'id_produit');

        $this->assertNotContains($produit->id_produit, $faibles()); // 11 > 10

        $this->gestion('PUT', self::URL."/{$produit->id_produit}", ['seuil_alerte' => 11])->assertOk();
        $this->gestion('GET', '/api/v1/stock/faible')->assertOk()->assertJsonFragment([
            'id_produit' => $produit->id_produit, 'nom_commercial' => 'Doliprane 1000 mg',
            'seuil_alerte' => 11, 'stock_disponible' => 11,
        ]); // 11 <= 11

        $this->gestion('PUT', self::URL."/{$produit->id_produit}", ['seuil_alerte' => 0])->assertOk();
        $this->assertNotContains($produit->id_produit, $faibles());
    }
}
