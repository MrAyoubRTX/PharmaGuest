<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\Personnel;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 09 — Commandes fournisseurs (O09, O10 : RG21 à RG26, RG78, RG79, RG96 ; §7.6, §7.9).
 * Gestionnaire uniquement. Une commande porte sur un seul produit et ne livre qu'un lot ;
 * elle passe à LIVREE à la réception du lot (triggers trg_lot_bi / trg_lot_ai).
 * Décisions : montant libre, non calculé (O1) ; quantité reçue non comparée à la
 * quantité commandée (O2) ; pas de modification ni de suppression (405).
 */
class Etape09CommandesFournisseursTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/commandes-fournisseurs';

    private const CHAMPS = ['id_cmd_fourn', 'date_cmd_fourn', 'date_livraison_prevue', 'statut_cmd_fourn', 'montant_cmd_fourn',
        'qte_commandee', 'id_fournisseur', 'id_produit', 'cin_gestionnaire'];

    private const NON_ANNULABLE = 'Seule une commande fournisseur en cours peut être annulée.';

    private Personnel $gestionnaire;

    private string $jeton;

    private string $jetonAutre;

    private string $pharmacien;

    private string $administrateur;

    private Produit $amoxicilline;

    private Produit $doliprane;

    private Fournisseur $sothema;

    private Fournisseur $cooper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gestionnaire = $this->creerMembre('GESTIONNAIRE');
        $this->jeton = $this->jetonPour($this->gestionnaire);
        $this->jetonAutre = $this->jetonPour($this->creerMembre('GESTIONNAIRE'));
        $this->pharmacien = $this->jetonPour($this->creerMembre('PHARMACIEN'));
        $this->administrateur = $this->jetonPour($this->creerMembre('ADMINISTRATEUR'));

        $categorie = Categorie::create(['libelle' => 'Antibiotiques'])->id_categorie;
        $produit = fn (string $nom, float $achat) => Produit::create(['nom_commercial' => $nom, 'type_produit' => 'MEDICAMENT',
            'prix_achat' => $achat, 'prix_vente' => $achat * 1.5, 'seuil_alerte' => 5, 'ordonnance_obligatoire' => false,
            'id_categorie' => $categorie]);
        $this->amoxicilline = $produit('Amoxicilline 1 g', 30.75);
        $this->doliprane = $produit('Doliprane 1000 mg', 18.20);
        $this->sothema = Fournisseur::create(['raison_sociale' => 'Sothema']);
        $this->cooper = Fournisseur::create(['raison_sociale' => 'Cooper Pharma']);
    }

    private function requete(string $jeton, string $methode, string $url, array $donnees = []): TestResponse
    {
        $this->oublierAuth();

        return $this->json($methode, $url, $donnees, $this->avecJeton($jeton));
    }

    private function gestion(string $methode, string $url, array $donnees = []): TestResponse
    {
        return $this->requete($this->jeton, $methode, $url, $donnees);
    }

    private function donnees(array $attributs = []): array
    {
        return array_merge([
            'date_cmd_fourn' => now()->toDateString(), 'date_livraison_prevue' => now()->addDays(7)->toDateString(),
            'qte_commandee' => 20, 'montant_cmd_fourn' => 615, 'id_fournisseur' => $this->sothema->id_fournisseur,
            'id_produit' => $this->amoxicilline->id_produit,
        ], $attributs);
    }

    /** Commande créée par l'API (EN_COURS), renvoie son identifiant. */
    private function commander(array $attributs = []): int
    {
        return $this->gestion('POST', self::URL, $this->donnees($attributs))->assertCreated()->json('data.id_cmd_fourn');
    }

    /** Réception d'un lot (O10), éventuellement rattaché à une commande fournisseur. */
    private function recevoir(?int $idCommande, array $attributs = []): TestResponse
    {
        return $this->gestion('POST', '/api/v1/lots', array_merge([
            'numero_lot' => 'AMX-'.uniqid(), 'date_peremption' => now()->addYear()->toDateString(),
            'qte_initiale' => 20, 'id_produit' => $this->amoxicilline->id_produit, 'id_cmd_fourn' => $idCommande,
        ], $attributs));
    }

    private function ligne(int $id): array
    {
        return (array) DB::table('commande_fournisseur')->where('id_cmd_fourn', $id)->first();
    }

    private function assertInvalide(TestResponse $reponse, string $champ, string $message): void
    {
        $reponse->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath("errors.{$champ}", [$message]);
        $this->assertStringNotContainsString('SQLSTATE', $reponse->getContent());
    }

    /** Structure détaillée commune à la création, la fiche et l'annulation (C3). */
    private function assertStructureDetaillee(array $data): void
    {
        $this->assertSame([...self::CHAMPS, 'fournisseur', 'produit', 'lots'], array_keys($data));
        $this->assertSame($data['id_fournisseur'], $data['fournisseur']['id_fournisseur']);
        $this->assertSame($data['id_produit'], $data['produit']['id_produit']);
        $this->assertIsArray($data['lots']);
    }

    // ==================================================================
    // Lecture (gestionnaire, RG26)
    // ==================================================================

    public function test_liste_paginee_du_plus_recent_au_plus_ancien_sans_les_lots(): void
    {
        $ancienne = $this->commander(['date_cmd_fourn' => '2026-01-10', 'date_livraison_prevue' => null]);
        $recente1 = $this->commander();
        $recente2 = $this->commander();

        $reponse = $this->gestion('GET', self::URL.'?par_page=2')
            ->assertOk()
            ->assertJsonPath('message', 'Liste des commandes fournisseurs.')
            ->assertJsonPath('meta', ['page' => 1, 'par_page' => 2, 'total' => 3, 'derniere_page' => 2]);

        // Date décroissante, puis identifiant décroissant.
        $this->assertSame([$recente2, $recente1], array_column($reponse->json('data'), 'id_cmd_fourn'));
        $this->gestion('GET', self::URL.'?par_page=2&page=2')->assertOk()->assertJsonPath('data.0.id_cmd_fourn', $ancienne);

        // Structure légère : fournisseur et produit, sans lots.
        $premiere = $reponse->json('data.0');
        $this->assertSame([...self::CHAMPS, 'fournisseur', 'produit'], array_keys($premiere));
        $this->assertArrayNotHasKey('lots', $premiere);
    }

    public static function filtres(): array
    {
        return [
            'en cours' => ['statut=EN_COURS', ['encours_sothema', 'encours_cooper']],
            'livrees' => ['statut=LIVREE', ['livree']],
            'annulees' => ['statut=ANNULEE', ['annulee']],
            'par fournisseur' => ['id_fournisseur=COOPER', ['encours_cooper']],
            'par produit' => ['id_produit=DOLIPRANE', ['encours_cooper']],
            'combines' => ['statut=EN_COURS&id_produit=AMOX', ['encours_sothema']],
            'statut invalide => liste vide' => ['statut=XYZ', []],
        ];
    }

    #[DataProvider('filtres')]
    public function test_filtres_de_la_liste(string $requete, array $attendues): void
    {
        $ids = [
            'livree' => $this->commander(),
            'annulee' => $this->commander(),
            'encours_sothema' => $this->commander(),
            'encours_cooper' => $this->commander(['id_fournisseur' => $this->cooper->id_fournisseur, 'id_produit' => $this->doliprane->id_produit]),
        ];
        $this->recevoir($ids['livree'])->assertCreated();
        $this->gestion('PATCH', self::URL."/{$ids['annulee']}/annuler")->assertOk();

        $requete = strtr($requete, ['COOPER' => $this->cooper->id_fournisseur, 'DOLIPRANE' => $this->doliprane->id_produit,
            'AMOX' => $this->amoxicilline->id_produit]);
        $data = $this->gestion('GET', self::URL.'?'.$requete)->assertOk()->json('data');

        $attendus = array_map(fn (string $cle) => $ids[$cle], $attendues);
        rsort($attendus);
        $this->assertSame($attendus, array_column($data, 'id_cmd_fourn'));
    }

    public function test_fiche_avec_fournisseur_produit_et_lots(): void
    {
        $id = $this->commander();
        $idLot = $this->recevoir($id)->assertCreated()->json('data.id_lot');

        $data = $this->gestion('GET', self::URL."/{$id}")->assertOk()->assertJsonPath('message', 'Commande fournisseur.')->json('data');

        $this->assertStructureDetaillee($data);
        $this->assertSame('Sothema', $data['fournisseur']['raison_sociale']);
        $this->assertSame('Amoxicilline 1 g', $data['produit']['nom_commercial']);
        $this->assertSame([$idLot], array_column($data['lots'], 'id_lot'));
    }

    public function test_un_autre_gestionnaire_consulte_la_commande(): void
    {
        $id = $this->commander();

        $this->requete($this->jetonAutre, 'GET', self::URL."/{$id}")->assertOk()
            ->assertJsonPath('data.cin_gestionnaire', $this->gestionnaire->cin);
    }

    public function test_fiche_inconnue_ou_non_numerique_retourne_404(): void
    {
        $this->gestion('GET', self::URL.'/99999')->assertNotFound()->assertJsonPath('message', 'Ressource introuvable.');
        $this->gestion('GET', self::URL.'/abc')->assertNotFound();
    }

    // ==================================================================
    // Création (O09 : RG23, RG25, RG78)
    // ==================================================================

    public function test_creation_en_cours_par_le_gestionnaire_connecte_avec_la_structure_de_la_fiche(): void
    {
        $reponse = $this->gestion('POST', self::URL, $this->donnees())
            ->assertCreated()
            ->assertJsonPath('message', 'Commande fournisseur créée.')
            ->assertJsonPath('data.statut_cmd_fourn', 'EN_COURS')
            ->assertJsonPath('data.date_cmd_fourn', now()->toDateString())
            ->assertJsonPath('data.date_livraison_prevue', now()->addDays(7)->toDateString())
            ->assertJsonPath('data.montant_cmd_fourn', '615.00')
            ->assertJsonPath('data.qte_commandee', 20)
            ->assertJsonPath('data.cin_gestionnaire', $this->gestionnaire->cin)
            ->assertJsonPath('data.lots', []);

        $data = $reponse->json('data');
        $this->assertStructureDetaillee($data);
        $this->assertSame($data, $this->gestion('GET', self::URL."/{$data['id_cmd_fourn']}")->json('data'));
    }

    public function test_creation_sans_dates_prend_la_date_du_jour(): void
    {
        $donnees = $this->donnees();
        unset($donnees['date_cmd_fourn'], $donnees['date_livraison_prevue']);

        $this->gestion('POST', self::URL, $donnees)
            ->assertCreated()
            ->assertJsonPath('data.date_cmd_fourn', now()->toDateString())
            ->assertJsonPath('data.date_livraison_prevue', null);
    }

    public static function creationsAcceptees(): array
    {
        return [
            'date passee' => [['date_cmd_fourn' => '2025-01-15', 'date_livraison_prevue' => '2025-01-20'], 'date_cmd_fourn', '2025-01-15'],
            'livraison le jour meme' => [['date_livraison_prevue' => 'AUJOURDHUI'], 'date_livraison_prevue', 'AUJOURDHUI'],
            'livraison vide devient null' => [['date_livraison_prevue' => ''], 'date_livraison_prevue', null],
            'quantite en chaine' => [['qte_commandee' => '20'], 'qte_commandee', 20],
            'quantite maximale INT' => [['qte_commandee' => 2147483647], 'qte_commandee', 2147483647],
            // O1 : montant libre, sans calcul ni contrôle par rapport au prix d'achat.
            'montant nul' => [['montant_cmd_fourn' => 0], 'montant_cmd_fourn', '0.00'],
            'montant sans rapport avec le prix d achat' => [['montant_cmd_fourn' => 1], 'montant_cmd_fourn', '1.00'],
            'montant en chaine' => [['montant_cmd_fourn' => '615.5'], 'montant_cmd_fourn', '615.50'],
            'montant maximal' => [['montant_cmd_fourn' => 99999999.99], 'montant_cmd_fourn', '99999999.99'],
        ];
    }

    #[DataProvider('creationsAcceptees')]
    public function test_creation_acceptee(array $attributs, string $champ, mixed $attendu): void
    {
        $attributs = array_map(fn ($v) => $v === 'AUJOURDHUI' ? now()->toDateString() : $v, $attributs);
        $attendu = $attendu === 'AUJOURDHUI' ? now()->toDateString() : $attendu;

        $this->gestion('POST', self::URL, $this->donnees($attributs))
            ->assertCreated()
            ->assertJsonPath("data.{$champ}", $attendu);
    }

    public function test_creation_ignore_statut_gestionnaire_et_identifiant_imposes(): void
    {
        $existante = $this->commander();

        $data = $this->gestion('POST', self::URL, $this->donnees([
            'statut_cmd_fourn' => 'LIVREE', 'cin_gestionnaire' => 'ZZ999999', 'id_cmd_fourn' => $existante,
        ]))->assertCreated()->json('data');

        $this->assertSame('EN_COURS', $data['statut_cmd_fourn']);
        $this->assertSame($this->gestionnaire->cin, $data['cin_gestionnaire']);
        $this->assertNotSame($existante, $data['id_cmd_fourn']);
        $this->assertSame(2, CommandeFournisseur::count());
    }

    public static function creationsInvalides(): array
    {
        return [
            'date null' => [['date_cmd_fourn' => null], 'date_cmd_fourn', 'Le champ date de commande est obligatoire.'],
            'date invalide' => [['date_cmd_fourn' => '2026-02-30'], 'date_cmd_fourn', 'Le champ date de commande doit être une date valide.'],
            'date future' => [['date_cmd_fourn' => 'DEMAIN', 'date_livraison_prevue' => null], 'date_cmd_fourn',
                "Le champ date de commande doit être une date antérieure ou égale à aujourd'hui."],
            'livraison avant la commande' => [['date_livraison_prevue' => 'HIER'], 'date_livraison_prevue',
                'Le champ date de livraison prévue doit être une date postérieure ou égale à la date de commande.'],
            'quantite absente' => [['qte_commandee' => null], 'qte_commandee', 'Le champ quantité commandée est obligatoire.'],
            'quantite nulle' => [['qte_commandee' => 0], 'qte_commandee', 'Le champ quantité commandée doit être supérieur ou égal à 1.'],
            'quantite negative' => [['qte_commandee' => -5], 'qte_commandee', 'Le champ quantité commandée doit être supérieur ou égal à 1.'],
            'quantite decimale' => [['qte_commandee' => 1.5], 'qte_commandee', 'Le champ quantité commandée doit être un nombre entier.'],
            // C1 (CF1) : au-delà de la colonne INT, erreur SQL 1264 (réponse 500).
            'quantite au dela de INT' => [['qte_commandee' => 2147483648], 'qte_commandee',
                'Le champ quantité commandée doit être inférieur ou égal à 2147483647.'],
            'montant absent' => [['montant_cmd_fourn' => null], 'montant_cmd_fourn', 'Le champ montant est obligatoire.'],
            // C2 (CF2) : un seul message (avant : « doit être un nombre » + « au plus 2 décimales »).
            'montant avec virgule' => [['montant_cmd_fourn' => '615,00'], 'montant_cmd_fourn', 'Le champ montant doit être un nombre.'],
            'montant 3 decimales' => [['montant_cmd_fourn' => 1.234], 'montant_cmd_fourn', 'Le champ montant doit avoir au plus 2 décimales.'],
            'montant negatif' => [['montant_cmd_fourn' => -1], 'montant_cmd_fourn', 'Le champ montant doit être supérieur ou égal à 0.'],
            'montant trop grand' => [['montant_cmd_fourn' => 100000000], 'montant_cmd_fourn', 'Le champ montant doit être inférieur ou égal à 99999999.99.'],
            'fournisseur absent' => [['id_fournisseur' => null], 'id_fournisseur', 'Le champ fournisseur est obligatoire.'],
            'fournisseur inexistant' => [['id_fournisseur' => 99999], 'id_fournisseur', "L'élément choisi pour fournisseur n'existe pas."],
            'produit absent' => [['id_produit' => null], 'id_produit', 'Le champ produit est obligatoire.'],
            'produit inexistant' => [['id_produit' => 99999], 'id_produit', "L'élément choisi pour produit n'existe pas."],
            'produit non numerique' => [['id_produit' => 'abc'], 'id_produit', 'Le champ produit doit être un nombre entier.'],
            // RG78 : un seul produit par commande.
            'plusieurs produits' => [['id_produit' => 'TABLEAU'], 'id_produit', 'Le champ produit doit être un nombre entier.'],
        ];
    }

    #[DataProvider('creationsInvalides')]
    public function test_creation_invalide_retourne_422(array $attributs, string $champ, string $message): void
    {
        $remplacer = fn ($v) => match ($v) {
            'DEMAIN' => now()->addDay()->toDateString(),
            'HIER' => now()->subDay()->toDateString(),
            'TABLEAU' => [$this->amoxicilline->id_produit, $this->doliprane->id_produit],
            default => $v,
        };

        $this->assertInvalide($this->gestion('POST', self::URL, $this->donnees(array_map($remplacer, $attributs))), $champ, $message);
        $this->assertSame(0, CommandeFournisseur::count());
    }

    // ==================================================================
    // Annulation (RG26) — seulement EN_COURS
    // ==================================================================

    public function test_annulation_d_une_commande_en_cours_avec_la_structure_de_la_fiche(): void
    {
        $id = $this->commander();

        $data = $this->gestion('PATCH', self::URL."/{$id}/annuler")
            ->assertOk()
            ->assertJsonPath('message', 'Commande fournisseur annulée.')
            ->assertJsonPath('data.statut_cmd_fourn', 'ANNULEE')
            ->assertJsonPath('data.fournisseur.raison_sociale', 'Sothema')
            ->assertJsonPath('data.produit.nom_commercial', 'Amoxicilline 1 g')
            ->assertJsonPath('data.lots', [])
            ->json('data');

        $this->assertStructureDetaillee($data);
        $this->assertSame($data, $this->gestion('GET', self::URL."/{$id}")->json('data'));
    }

    public function test_un_autre_gestionnaire_peut_annuler(): void
    {
        $id = $this->commander();

        $this->requete($this->jetonAutre, 'PATCH', self::URL."/{$id}/annuler")->assertOk()
            ->assertJsonPath('data.statut_cmd_fourn', 'ANNULEE')
            ->assertJsonPath('data.cin_gestionnaire', $this->gestionnaire->cin);
    }

    public static function nonAnnulables(): array
    {
        return ['deja annulee' => ['ANNULEE'], 'livree' => ['LIVREE']];
    }

    #[DataProvider('nonAnnulables')]
    public function test_annulation_refusee_hors_en_cours(string $statut): void
    {
        $id = $this->commander();
        $statut === 'LIVREE'
            ? $this->recevoir($id)->assertCreated()
            : $this->gestion('PATCH', self::URL."/{$id}/annuler")->assertOk();
        $avant = $this->ligne($id);

        $this->gestion('PATCH', self::URL."/{$id}/annuler")
            ->assertStatus(422)
            ->assertExactJson(['message' => self::NON_ANNULABLE, 'data' => null]);
        $this->assertSame($avant, $this->ligne($id));
        $this->assertSame($statut, $avant['statut_cmd_fourn']);
    }

    public function test_annulation_d_une_commande_inconnue_retourne_404(): void
    {
        $this->gestion('PATCH', self::URL.'/99999/annuler')->assertNotFound();
    }

    // ==================================================================
    // Pas de modification ni de suppression (405)
    // ==================================================================

    public static function methodesAbsentes(): array
    {
        return ['PUT' => ['PUT'], 'PATCH' => ['PATCH'], 'DELETE' => ['DELETE']];
    }

    #[DataProvider('methodesAbsentes')]
    public function test_une_commande_ne_se_modifie_ni_ne_se_supprime(string $methode): void
    {
        $id = $this->commander();
        $avant = $this->ligne($id);

        $this->gestion($methode, self::URL."/{$id}", ['qte_commandee' => 5])
            ->assertStatus(405)
            ->assertJsonPath('message', 'Méthode HTTP non autorisée pour cette adresse.');
        $this->assertSame($avant, $this->ligne($id));
    }

    // ==================================================================
    // Réception d'un lot (O10 : RG79, RG96)
    // ==================================================================

    public function test_la_reception_livre_la_commande_cree_le_lot_le_mouvement_et_le_stock(): void
    {
        $id = $this->commander(['qte_commandee' => 20]);

        $lot = $this->recevoir($id, ['numero_lot' => 'AMX-2026-01', 'qte_initiale' => 20])
            ->assertCreated()
            ->assertJsonPath('message', 'Lot réceptionné.')
            ->assertJsonPath('data.id_cmd_fourn', $id)
            ->assertJsonPath('data.qte_initiale', 20)
            ->assertJsonPath('data.qte_actuelle', 20)
            ->json('data');

        $this->assertSame('LIVREE', $this->ligne($id)['statut_cmd_fourn']);
        $this->assertDatabaseHas('mouvement_stock', ['id_lot' => $lot['id_lot'], 'type_mouvement' => 'ENTREE',
            'qte_mouvement' => 20, 'motif' => 'Reception du lot', 'cin_gestionnaire' => $this->gestionnaire->cin]);
        $this->assertSame(20, (int) DB::table('lot_stock')->where('id_produit', $this->amoxicilline->id_produit)->sum('qte_actuelle'));

        $this->gestion('GET', self::URL."/{$id}")->assertOk()
            ->assertJsonPath('data.statut_cmd_fourn', 'LIVREE')
            ->assertJsonPath('data.lots.0.numero_lot', 'AMX-2026-01');
        $this->gestion('GET', self::URL.'?statut=LIVREE')->assertOk()->assertJsonPath('data.0.id_cmd_fourn', $id);
    }

    public static function receptionsRefusees(): array
    {
        return [
            'deuxieme lot sur une commande livree' => ['LIVREE', 'AMOX', 'Commande fournisseur deja livree ou annulee'],
            'lot sur une commande annulee' => ['ANNULEE', 'AMOX', 'Commande fournisseur deja livree ou annulee'],
            'lot d un autre produit (I5)' => ['EN_COURS', 'DOLIPRANE', 'I5 : produit different de la commande fournisseur'],
        ];
    }

    #[DataProvider('receptionsRefusees')]
    public function test_reception_refusee(string $etat, string $produit, string $message): void
    {
        $id = $this->commander();
        match ($etat) {
            'LIVREE' => $this->recevoir($id)->assertCreated(),
            'ANNULEE' => $this->gestion('PATCH', self::URL."/{$id}/annuler")->assertOk(),
            default => null,
        };
        $avant = $this->ligne($id);
        $lots = DB::table('lot_stock')->count();
        $mouvements = DB::table('mouvement_stock')->count();

        $idProduit = $produit === 'AMOX' ? $this->amoxicilline->id_produit : $this->doliprane->id_produit;
        $this->recevoir($id, ['id_produit' => $idProduit])
            ->assertStatus(422)
            ->assertExactJson(['message' => $message, 'data' => null]);

        $this->assertSame($avant, $this->ligne($id));
        $this->assertSame($lots, DB::table('lot_stock')->count());
        $this->assertSame($mouvements, DB::table('mouvement_stock')->count());
    }

    /** O2 (comportement conservé) : la quantité reçue n'est pas comparée à la quantité commandée. */
    public static function quantitesRecues(): array
    {
        return ['livraison partielle' => [15], 'livraison excedentaire' => [50]];
    }

    #[DataProvider('quantitesRecues')]
    public function test_une_quantite_recue_differente_est_acceptee(int $quantite): void
    {
        $id = $this->commander(['qte_commandee' => 20]);

        $this->recevoir($id, ['qte_initiale' => $quantite])->assertCreated()->assertJsonPath('data.qte_actuelle', $quantite);

        $commande = $this->ligne($id);
        $this->assertSame('LIVREE', $commande['statut_cmd_fourn']);
        $this->assertSame(20, (int) $commande['qte_commandee']);
        $this->assertDatabaseHas('mouvement_stock', ['type_mouvement' => 'ENTREE', 'qte_mouvement' => $quantite]);
    }

    // ==================================================================
    // Droits : gestionnaire uniquement (§7.9 ; matrice complète : étape 03)
    // ==================================================================

    public static function autresRoles(): array
    {
        return ['pharmacien' => ['pharmacien'], 'administrateur' => ['administrateur']];
    }

    #[DataProvider('autresRoles')]
    public function test_les_autres_roles_sont_refuses_sans_effet(string $role): void
    {
        $id = $this->commander();
        $avant = $this->ligne($id);
        $message = 'Accès refusé : cette action est réservée au rôle GESTIONNAIRE.';

        foreach ([['GET', self::URL], ['GET', self::URL."/{$id}"], ['POST', self::URL], ['PATCH', self::URL."/{$id}/annuler"]] as [$methode, $url]) {
            $this->requete($this->{$role}, $methode, $url, $methode === 'POST' ? $this->donnees() : [])
                ->assertForbidden()
                ->assertExactJson(['message' => $message, 'data' => null]);
        }

        $this->assertSame(1, CommandeFournisseur::count());
        $this->assertSame($avant, $this->ligne($id));
    }
}
