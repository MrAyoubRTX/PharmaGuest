<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Fournisseur;
use App\Models\Personnel;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 10 — Lots et mouvements de stock (O10, O11 : RG27 à RG39, RG79, RG82, RG96 ; I5, XT ; §7.6, §7.9).
 * Gestionnaire uniquement. La base pose qte_actuelle, crée le mouvement ENTREE de réception,
 * met à jour le lot à chaque mouvement et refuse une sortie supérieure au stock.
 * Comportements conservés : lot déjà périmé accepté, ENTREE manuelle sur lot périmé,
 * motif libre, quantité reçue non comparée à la quantité commandée (O2).
 */
class Etape10LotsMouvementsTest extends TestCase
{
    use RefreshDatabase;

    private const MAX = 2147483647;

    private const CHAMPS_LOT = ['id_lot', 'numero_lot', 'date_reception', 'date_peremption', 'qte_initiale', 'qte_actuelle',
        'id_produit', 'cin_gestionnaire', 'id_cmd_fourn'];

    private const CHAMPS_MVT = ['id_mouvement', 'type_mouvement', 'qte_mouvement', 'date_mouvement', 'motif', 'id_lot',
        'cin_gestionnaire', 'id_commande'];

    private Personnel $gestionnaire;

    private string $jeton;

    private string $jetonAutre;

    private string $pharmacien;

    private string $administrateur;

    private string $preparateur;

    private Produit $amoxicilline;

    private Produit $doliprane;

    private int $fournisseur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gestionnaire = $this->creerMembre('GESTIONNAIRE');
        $this->jeton = $this->jetonPour($this->gestionnaire);
        $this->jetonAutre = $this->jetonPour($this->creerMembre('GESTIONNAIRE'));
        $this->pharmacien = $this->jetonPour($this->creerMembre('PHARMACIEN'));
        $this->administrateur = $this->jetonPour($this->creerMembre('ADMINISTRATEUR'));
        $this->preparateur = $this->jetonPour($this->creerMembre('PREPARATEUR'));

        $categorie = Categorie::create(['libelle' => 'Antibiotiques'])->id_categorie;
        $produit = fn (string $nom) => Produit::create(['nom_commercial' => $nom, 'type_produit' => 'MEDICAMENT',
            'prix_achat' => 30.75, 'prix_vente' => 48.50, 'seuil_alerte' => 5, 'ordonnance_obligatoire' => false,
            'id_categorie' => $categorie]);
        $this->amoxicilline = $produit('Amoxicilline 1 g');
        $this->doliprane = $produit('Doliprane 1000 mg');
        $this->fournisseur = Fournisseur::create(['raison_sociale' => 'Sothema'])->id_fournisseur;
    }

    private function requete(string $jeton, string $methode, string $url, array $donnees = []): TestResponse
    {
        $this->oublierAuth();

        return $this->json($methode, '/api/v1'.$url, $donnees, $this->avecJeton($jeton));
    }

    private function gestion(string $methode, string $url, array $donnees = []): TestResponse
    {
        return $this->requete($this->jeton, $methode, $url, $donnees);
    }

    private function donneesLot(array $attributs = []): array
    {
        return array_merge(['numero_lot' => 'AMX-'.uniqid(), 'date_peremption' => now()->addYear()->toDateString(),
            'qte_initiale' => 20, 'id_produit' => $this->amoxicilline->id_produit], $attributs);
    }

    private function recevoir(array $attributs = []): TestResponse
    {
        return $this->gestion('POST', '/lots', $this->donneesLot($attributs));
    }

    /** Lot réceptionné par l'API, renvoie son identifiant. */
    private function lot(array $attributs = []): int
    {
        return $this->recevoir($attributs)->assertCreated()->json('data.id_lot');
    }

    private function commande(array $attributs = []): int
    {
        return $this->gestion('POST', '/commandes-fournisseurs', array_merge(['qte_commandee' => 20, 'montant_cmd_fourn' => 615,
            'id_fournisseur' => $this->fournisseur, 'id_produit' => $this->amoxicilline->id_produit], $attributs))
            ->assertCreated()->json('data.id_cmd_fourn');
    }

    private function donneesMvt(int $idLot, array $attributs = []): array
    {
        return array_merge(['type_mouvement' => 'SORTIE', 'qte_mouvement' => 5, 'motif' => 'Casse', 'id_lot' => $idLot], $attributs);
    }

    private function mouvement(int $idLot, array $attributs = []): TestResponse
    {
        return $this->gestion('POST', '/mouvements', $this->donneesMvt($idLot, $attributs));
    }

    private function stock(int $idLot): int
    {
        return (int) DB::table('lot_stock')->where('id_lot', $idLot)->value('qte_actuelle');
    }

    /** RG39 : la quantité actuelle est toujours la somme des entrées moins les sorties. */
    private function assertStockCoherent(int $idLot, int $attendu): void
    {
        $solde = (int) DB::table('mouvement_stock')->where('id_lot', $idLot)
            ->selectRaw("COALESCE(SUM(IF(type_mouvement = 'ENTREE', qte_mouvement, -qte_mouvement)), 0) AS solde")->value('solde');

        $this->assertSame($attendu, $this->stock($idLot));
        $this->assertSame($attendu, $solde);
    }

    private function assertInvalide(TestResponse $reponse, string $champ, string $message): void
    {
        $reponse->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath("errors.{$champ}", [$message]);
        $this->assertStringNotContainsString('SQLSTATE', $reponse->getContent());
    }

    /** @return array{lots:int, mouvements:int} */
    private function comptes(): array
    {
        return ['lots' => DB::table('lot_stock')->count(), 'mouvements' => DB::table('mouvement_stock')->count()];
    }

    // ==================================================================
    // Réception d'un lot (O10)
    // ==================================================================

    public function test_reception_cree_le_lot_et_le_mouvement_entree(): void
    {
        $data = $this->recevoir(['numero_lot' => 'AMX-2026-01', 'qte_initiale' => 20])
            ->assertCreated()
            ->assertJsonPath('message', 'Lot réceptionné.')
            ->assertJsonPath('data.date_reception', now()->toDateString())
            ->assertJsonPath('data.qte_initiale', 20)
            ->assertJsonPath('data.qte_actuelle', 20)
            ->assertJsonPath('data.cin_gestionnaire', $this->gestionnaire->cin)
            ->assertJsonPath('data.id_cmd_fourn', null)
            ->assertJsonPath('data.produit.nom_commercial', 'Amoxicilline 1 g')
            ->assertJsonPath('data.mouvements.0.type_mouvement', 'ENTREE')
            ->assertJsonPath('data.mouvements.0.qte_mouvement', 20)
            ->assertJsonPath('data.mouvements.0.motif', 'Reception du lot')
            ->json('data');

        $this->assertSame([...self::CHAMPS_LOT, 'produit', 'mouvements'], array_keys($data));
        $this->assertCount(1, $data['mouvements']);
        $this->assertStockCoherent($data['id_lot'], 20);
        $this->assertSame($data, $this->gestion('GET', "/lots/{$data['id_lot']}")->assertOk()->assertJsonPath('message', 'Lot.')->json('data'));
    }

    public function test_reception_ignore_quantite_actuelle_gestionnaire_et_identifiant_imposes(): void
    {
        $existant = $this->lot();

        $data = $this->recevoir(['qte_actuelle' => 999, 'cin_gestionnaire' => 'ZZ999999', 'id_lot' => $existant])
            ->assertCreated()->json('data');

        $this->assertSame(20, $data['qte_actuelle']);
        $this->assertSame($this->gestionnaire->cin, $data['cin_gestionnaire']);
        $this->assertNotSame($existant, $data['id_lot']);
    }

    public static function lotsAcceptes(): array
    {
        return [
            'quantite en chaine' => [['qte_initiale' => '20'], 'qte_initiale', 20],
            'quantite maximale INT' => [['qte_initiale' => 2147483647], 'qte_actuelle', 2147483647],
            'numero de 30 caracteres' => [['numero_lot' => str_repeat('B', 30)], 'numero_lot', str_repeat('B', 30)],
            'reception passee' => [['date_reception' => '2025-01-15'], 'date_reception', '2025-01-15'],
            'peremption le lendemain de la reception' => [['date_peremption' => 'DEMAIN'], 'date_peremption', 'DEMAIN'],
            'commande vide devient null' => [['id_cmd_fourn' => ''], 'id_cmd_fourn', null],
            // Comportement conservé : un lot déjà périmé peut être enregistré (régularisation de stock).
            'lot deja perime' => [['date_reception' => '2025-01-01', 'date_peremption' => '2025-06-01'], 'date_peremption', '2025-06-01'],
        ];
    }

    #[DataProvider('lotsAcceptes')]
    public function test_reception_acceptee(array $attributs, string $champ, mixed $attendu): void
    {
        $demain = now()->addDay()->toDateString();
        $attributs = array_map(fn ($v) => $v === 'DEMAIN' ? $demain : $v, $attributs);

        $this->recevoir($attributs)->assertCreated()->assertJsonPath("data.{$champ}", $attendu === 'DEMAIN' ? $demain : $attendu);
    }

    public function test_numero_de_lot_non_unique(): void
    {
        $this->lot(['numero_lot' => 'AMX-001']);
        $this->recevoir(['numero_lot' => 'AMX-001'])->assertCreated();

        $this->assertSame(2, DB::table('lot_stock')->where('numero_lot', 'AMX-001')->count());
    }

    public static function lotsInvalides(): array
    {
        return [
            'numero absent' => [['numero_lot' => null], 'numero_lot', 'Le champ numéro de lot est obligatoire.'],
            'numero espaces' => [['numero_lot' => '   '], 'numero_lot', 'Le champ numéro de lot est obligatoire.'],
            'numero 31 caracteres' => [['numero_lot' => str_repeat('A', 31)], 'numero_lot', 'Le champ numéro de lot ne doit pas dépasser 30 caractères.'],
            'numero entier' => [['numero_lot' => 123], 'numero_lot', 'Le champ numéro de lot doit être une chaîne de caractères.'],
            'quantite absente' => [['qte_initiale' => null], 'qte_initiale', 'Le champ quantité initiale est obligatoire.'],
            'quantite nulle' => [['qte_initiale' => 0], 'qte_initiale', 'Le champ quantité initiale doit être supérieur ou égal à 1.'],
            'quantite negative' => [['qte_initiale' => -5], 'qte_initiale', 'Le champ quantité initiale doit être supérieur ou égal à 1.'],
            'quantite decimale' => [['qte_initiale' => 1.5], 'qte_initiale', 'Le champ quantité initiale doit être un nombre entier.'],
            'quantite texte' => [['qte_initiale' => 'abc'], 'qte_initiale', 'Le champ quantité initiale doit être un nombre entier.'],
            // C1 (L1) : au-delà de la colonne INT, erreur SQL 1264 (réponse 500).
            'quantite au dela de INT' => [['qte_initiale' => 2147483648], 'qte_initiale',
                'Le champ quantité initiale doit être inférieur ou égal à 2147483647.'],
            'reception future' => [['date_reception' => 'DEMAIN'], 'date_reception',
                "Le champ date de réception doit être une date antérieure ou égale à aujourd'hui."],
            'reception null' => [['date_reception' => null], 'date_reception', 'Le champ date de réception est obligatoire.'],
            // C4 (L2) : « bail », un seul message pour une date invalide.
            'reception invalide' => [['date_reception' => '2026-02-30'], 'date_reception', 'Le champ date de réception doit être une date valide.'],
            'peremption absente' => [['date_peremption' => null], 'date_peremption', 'Le champ date de péremption est obligatoire.'],
            'peremption invalide' => [['date_peremption' => '2026-02-30'], 'date_peremption', 'Le champ date de péremption doit être une date valide.'],
            'peremption format francais' => [['date_peremption' => '22/12/2027'], 'date_peremption', 'Le champ date de péremption doit être une date valide.'],
            'peremption egale a la reception' => [['date_peremption' => 'AUJOURDHUI'], 'date_peremption',
                'Le champ date de péremption doit être une date postérieure à la date de réception.'],
            'peremption avant la reception' => [['date_reception' => '2026-01-10', 'date_peremption' => '2026-01-09'], 'date_peremption',
                'Le champ date de péremption doit être une date postérieure à la date de réception.'],
            'produit absent' => [['id_produit' => null], 'id_produit', 'Le champ produit est obligatoire.'],
            'produit inexistant' => [['id_produit' => 99999], 'id_produit', "L'élément choisi pour produit n'existe pas."],
            'commande inexistante' => [['id_cmd_fourn' => 99999], 'id_cmd_fourn', "L'élément choisi pour commande fournisseur n'existe pas."],
            'commande texte' => [['id_cmd_fourn' => 'abc'], 'id_cmd_fourn', 'Le champ commande fournisseur doit être un nombre entier.'],
        ];
    }

    #[DataProvider('lotsInvalides')]
    public function test_reception_invalide_retourne_422_sans_effet(array $attributs, string $champ, string $message): void
    {
        $attributs = array_map(fn ($v) => match ($v) {
            'DEMAIN' => now()->addDay()->toDateString(),
            'AUJOURDHUI' => now()->toDateString(),
            default => $v,
        }, $attributs);

        $this->assertInvalide($this->recevoir($attributs), $champ, $message);
        $this->assertSame(['lots' => 0, 'mouvements' => 0], $this->comptes());
    }

    // ==================================================================
    // Réception liée à une commande fournisseur (RG79, RG96, I5, C7, O2)
    // ==================================================================

    public function test_reception_d_une_commande_la_passe_a_livree(): void
    {
        $commande = $this->commande();

        $idLot = $this->recevoir(['id_cmd_fourn' => $commande])->assertCreated()->assertJsonPath('data.id_cmd_fourn', $commande)->json('data.id_lot');

        $this->assertSame('LIVREE', DB::table('commande_fournisseur')->where('id_cmd_fourn', $commande)->value('statut_cmd_fourn'));
        $this->assertStockCoherent($idLot, 20);
        $this->gestion('GET', "/commandes-fournisseurs/{$commande}")->assertJsonPath('data.lots.0.id_lot', $idLot);
    }

    public function test_c7_reception_avant_la_date_de_commande_refusee(): void
    {
        $dateCommande = now()->subDays(10)->toDateString();
        $commande = $this->commande(['date_cmd_fourn' => $dateCommande]);

        $this->assertInvalide($this->recevoir(['id_cmd_fourn' => $commande, 'date_reception' => now()->subDays(11)->toDateString()]),
            'date_reception', "Le champ date de réception doit être une date postérieure ou égale à la date de la commande fournisseur ({$dateCommande}).");

        $this->assertSame(['lots' => 0, 'mouvements' => 0], $this->comptes());
        $this->assertSame('EN_COURS', DB::table('commande_fournisseur')->where('id_cmd_fourn', $commande)->value('statut_cmd_fourn'));
    }

    public function test_c7_reception_le_jour_de_la_commande_acceptee(): void
    {
        $dateCommande = now()->subDays(10)->toDateString();
        $commande = $this->commande(['date_cmd_fourn' => $dateCommande]);

        $this->recevoir(['id_cmd_fourn' => $commande, 'date_reception' => $dateCommande])->assertCreated()
            ->assertJsonPath('data.date_reception', $dateCommande);
    }

    public function test_c7_ne_s_applique_pas_sans_commande(): void
    {
        $this->commande();

        $this->recevoir(['date_reception' => '2020-01-15'])->assertCreated();
    }

    public static function receptionsRefusees(): array
    {
        return [
            'commande deja livree' => ['LIVREE', 'AMOX', 'Commande fournisseur deja livree ou annulee'],
            'commande annulee' => ['ANNULEE', 'AMOX', 'Commande fournisseur deja livree ou annulee'],
            'autre produit (I5)' => ['EN_COURS', 'DOLIPRANE', 'I5 : produit different de la commande fournisseur'],
        ];
    }

    #[DataProvider('receptionsRefusees')]
    public function test_reception_refusee_par_la_base(string $etat, string $produit, string $message): void
    {
        $commande = $this->commande();
        match ($etat) {
            'LIVREE' => $this->lot(['id_cmd_fourn' => $commande]),
            'ANNULEE' => $this->gestion('PATCH', "/commandes-fournisseurs/{$commande}/annuler")->assertOk(),
            default => null,
        };
        $avant = $this->comptes();

        $idProduit = $produit === 'AMOX' ? $this->amoxicilline->id_produit : $this->doliprane->id_produit;
        $this->recevoir(['id_cmd_fourn' => $commande, 'id_produit' => $idProduit])
            ->assertStatus(422)
            ->assertExactJson(['message' => $message, 'data' => null]);

        $this->assertSame($avant, $this->comptes());
    }

    public function test_quantite_initiale_trop_grande_sur_commande_laisse_la_commande_en_cours(): void
    {
        $commande = $this->commande();

        $this->assertInvalide($this->recevoir(['id_cmd_fourn' => $commande, 'qte_initiale' => 2147483648]), 'qte_initiale',
            'Le champ quantité initiale doit être inférieur ou égal à 2147483647.');
        $this->assertSame('EN_COURS', DB::table('commande_fournisseur')->where('id_cmd_fourn', $commande)->value('statut_cmd_fourn'));
    }

    /** O2 (conservé) : la quantité reçue n'est pas comparée à la quantité commandée. */
    public function test_o2_quantite_recue_libre(): void
    {
        $commande = $this->commande(['qte_commandee' => 20]);

        $this->recevoir(['id_cmd_fourn' => $commande, 'qte_initiale' => self::MAX])->assertCreated()->assertJsonPath('data.qte_actuelle', self::MAX);
        $this->assertSame('LIVREE', DB::table('commande_fournisseur')->where('id_cmd_fourn', $commande)->value('statut_cmd_fourn'));
    }

    public function test_un_autre_gestionnaire_receptionne_la_commande(): void
    {
        $commande = $this->commande();

        $this->requete($this->jetonAutre, 'POST', '/lots', $this->donneesLot(['id_cmd_fourn' => $commande]))->assertCreated()
            ->assertJsonPath('data.cin_gestionnaire', fn ($cin) => $cin !== $this->gestionnaire->cin);
    }

    // ==================================================================
    // Mouvements manuels (O11 : RG33 à RG39, RG82)
    // ==================================================================

    public function test_sortie_puis_entree_mettent_a_jour_le_lot(): void
    {
        $idLot = $this->lot(['qte_initiale' => 20]);

        $this->mouvement($idLot, ['qte_mouvement' => 5, 'motif' => 'Casse'])->assertCreated()
            ->assertJsonPath('message', 'Mouvement enregistré.')
            ->assertJsonPath('data.type_mouvement', 'SORTIE')
            ->assertJsonPath('data.lot.qte_actuelle', 15);
        $this->assertStockCoherent($idLot, 15);

        // Une entrée peut porter le stock au-delà de la quantité initiale (correction d'inventaire).
        $this->mouvement($idLot, ['type_mouvement' => 'ENTREE', 'qte_mouvement' => 10, 'motif' => 'Correction inventaire'])->assertCreated()
            ->assertJsonPath('data.lot.qte_actuelle', 25);
        $this->assertStockCoherent($idLot, 25);

        $this->mouvement($idLot, ['qte_mouvement' => 25, 'motif' => 'Perte'])->assertCreated()->assertJsonPath('data.lot.qte_actuelle', 0);
        $this->assertStockCoherent($idLot, 0);
    }

    public function test_reponse_de_creation_identique_a_la_fiche_avec_lot_produit(): void
    {
        $idLot = $this->lot();

        $data = $this->mouvement($idLot)->assertCreated()->json('data');

        // C5 (R1) : le lot est renvoyé avec son produit, comme dans la fiche et la liste.
        $this->assertSame([...self::CHAMPS_MVT, 'lot'], array_keys($data));
        $this->assertSame([...self::CHAMPS_LOT, 'produit'], array_keys($data['lot']));
        $this->assertSame('Amoxicilline 1 g', $data['lot']['produit']['nom_commercial']);
        $this->assertSame($this->gestionnaire->cin, $data['cin_gestionnaire']);
        $this->assertNull($data['id_commande']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', $data['date_mouvement']);

        $this->assertSame($data, $this->gestion('GET', "/mouvements/{$data['id_mouvement']}")->assertOk()->assertJsonPath('message', 'Mouvement.')->json('data'));
        $this->assertSame($data, $this->gestion('GET', "/mouvements?id_lot={$idLot}&type_mouvement=SORTIE")->json('data.0'));
    }

    public static function sortiesRefusees(): array
    {
        return ['superieure au stock' => [20, 21], 'lot vide' => [0, 1]];
    }

    #[DataProvider('sortiesRefusees')]
    public function test_sortie_superieure_au_stock_refusee_sans_effet(int $stock, int $sortie): void
    {
        $idLot = $this->lot(['qte_initiale' => 20]);
        if ($stock === 0) {
            $this->mouvement($idLot, ['qte_mouvement' => 20])->assertCreated();
        }
        $avant = $this->comptes();

        $this->mouvement($idLot, ['qte_mouvement' => $sortie])
            ->assertStatus(422)
            ->assertExactJson(['message' => 'Stock insuffisant', 'data' => null]);

        $this->assertSame($avant, $this->comptes());
        $this->assertStockCoherent($idLot, $stock);
    }

    public function test_sortie_de_la_quantite_maximale(): void
    {
        $idLot = $this->lot(['qte_initiale' => self::MAX]);

        $this->mouvement($idLot, ['qte_mouvement' => self::MAX])->assertCreated()->assertJsonPath('data.lot.qte_actuelle', 0);
        $this->assertStockCoherent($idLot, 0);
    }

    /** C3 (MV2) : une entrée ne peut pas porter le stock au-delà de la colonne INT. */
    public static function entreesTropGrandes(): array
    {
        return [
            'lot a 20, entree maximale' => [20, self::MAX, self::MAX - 20],
            'lot plein, entree de 1' => [self::MAX, 1, 0],
        ];
    }

    #[DataProvider('entreesTropGrandes')]
    public function test_c3_entree_depassant_la_capacite_du_lot_refusee(int $initiale, int $entree, int $possible): void
    {
        $idLot = $this->lot(['qte_initiale' => $initiale]);

        $this->assertInvalide($this->mouvement($idLot, ['type_mouvement' => 'ENTREE', 'qte_mouvement' => $entree]), 'qte_mouvement',
            "Le champ quantité ne peut pas dépasser {$possible} pour ce lot : sa quantité actuelle ne peut excéder 2147483647.");

        $this->assertSame(1, DB::table('mouvement_stock')->where('id_lot', $idLot)->count());
        $this->assertStockCoherent($idLot, $initiale);
    }

    public function test_c3_entree_jusqu_a_la_capacite_exacte_acceptee(): void
    {
        $idLot = $this->lot(['qte_initiale' => 20]);

        $this->mouvement($idLot, ['type_mouvement' => 'ENTREE', 'qte_mouvement' => self::MAX - 20])->assertCreated()
            ->assertJsonPath('data.lot.qte_actuelle', self::MAX);
        $this->assertStockCoherent($idLot, self::MAX);
    }

    public function test_c3_ne_concerne_pas_les_sorties(): void
    {
        $idLot = $this->lot(['qte_initiale' => self::MAX]);

        // Une sortie trop grande reste refusée par la base, pas par le contrôle de capacité.
        $this->mouvement($idLot, ['qte_mouvement' => self::MAX])->assertCreated();
        $this->mouvement($idLot, ['qte_mouvement' => 1])->assertStatus(422)->assertJsonPath('message', 'Stock insuffisant');
    }

    public static function mouvementsInvalides(): array
    {
        return [
            'type absent' => [['type_mouvement' => null], 'type_mouvement', 'Le champ type de mouvement est obligatoire.'],
            'type inconnu' => [['type_mouvement' => 'AJUSTEMENT'], 'type_mouvement', 'La valeur du champ type de mouvement est invalide.'],
            'type en minuscules' => [['type_mouvement' => 'entree'], 'type_mouvement', 'La valeur du champ type de mouvement est invalide.'],
            'quantite absente' => [['qte_mouvement' => null], 'qte_mouvement', 'Le champ quantité est obligatoire.'],
            'quantite nulle' => [['qte_mouvement' => 0], 'qte_mouvement', 'Le champ quantité doit être supérieur ou égal à 1.'],
            'quantite negative' => [['qte_mouvement' => -3], 'qte_mouvement', 'Le champ quantité doit être supérieur ou égal à 1.'],
            'quantite decimale' => [['qte_mouvement' => 1.5], 'qte_mouvement', 'Le champ quantité doit être un nombre entier.'],
            'quantite texte' => [['qte_mouvement' => 'abc'], 'qte_mouvement', 'Le champ quantité doit être un nombre entier.'],
            // C2 (MV1) : au-delà de la colonne INT, erreur SQL 1264 (réponse 500).
            'sortie au dela de INT' => [['qte_mouvement' => 2147483648], 'qte_mouvement', 'Le champ quantité doit être inférieur ou égal à 2147483647.'],
            'entree au dela de INT' => [['type_mouvement' => 'ENTREE', 'qte_mouvement' => 2147483648], 'qte_mouvement',
                'Le champ quantité doit être inférieur ou égal à 2147483647.'],
            'motif absent' => [['motif' => null], 'motif', 'Le champ motif est obligatoire.'],
            'motif espaces' => [['motif' => '   '], 'motif', 'Le champ motif est obligatoire.'],
            'motif 201 caracteres' => [['motif' => str_repeat('m', 201)], 'motif', 'Le champ motif ne doit pas dépasser 200 caractères.'],
            'lot absent' => [['id_lot' => null], 'id_lot', 'Le champ lot est obligatoire.'],
            'lot inexistant' => [['id_lot' => 99999], 'id_lot', "L'élément choisi pour lot n'existe pas."],
        ];
    }

    #[DataProvider('mouvementsInvalides')]
    public function test_mouvement_invalide_retourne_422_sans_effet(array $attributs, string $champ, string $message): void
    {
        $idLot = $this->lot();

        $this->assertInvalide($this->gestion('POST', '/mouvements', $this->donneesMvt($idLot, $attributs)), $champ, $message);
        $this->assertSame(1, DB::table('mouvement_stock')->count());
        $this->assertStockCoherent($idLot, 20);
    }

    public function test_mouvement_ignore_commande_gestionnaire_et_date_imposes(): void
    {
        $idLot = $this->lot();

        $this->mouvement($idLot, ['type_mouvement' => 'ENTREE', 'qte_mouvement' => 1, 'id_commande' => 1,
            'cin_gestionnaire' => 'ZZ999999', 'date_mouvement' => '2020-01-01 00:00:00'])
            ->assertCreated()
            ->assertJsonPath('data.id_commande', null)
            ->assertJsonPath('data.cin_gestionnaire', $this->gestionnaire->cin)
            ->assertJsonPath('data.date_mouvement', fn ($date) => str_starts_with($date, now()->toDateString()));
    }

    public static function mouvementsConserves(): array
    {
        return [
            'motif de 200 caracteres' => ['ENTREE', 1, str_repeat('m', 200)],
            'motif libre identique a la reception' => ['ENTREE', 1, 'Reception du lot'],
            'quantite en chaine' => ['ENTREE', '3', 'Correction'],
        ];
    }

    #[DataProvider('mouvementsConserves')]
    public function test_mouvement_accepte(string $type, int|string $quantite, string $motif): void
    {
        $idLot = $this->lot();

        $this->mouvement($idLot, ['type_mouvement' => $type, 'qte_mouvement' => $quantite, 'motif' => $motif])
            ->assertCreated()->assertJsonPath('data.motif', $motif)->assertJsonPath('data.qte_mouvement', (int) $quantite);
        $this->assertStockCoherent($idLot, 20 + (int) $quantite);
    }

    /** Comportement conservé : entrée et sortie manuelles possibles sur un lot périmé. */
    public function test_mouvements_manuels_sur_un_lot_perime(): void
    {
        $idLot = $this->lot(['date_reception' => '2025-01-01', 'date_peremption' => '2025-06-01']);

        $this->mouvement($idLot, ['type_mouvement' => 'ENTREE', 'qte_mouvement' => 2, 'motif' => 'Correction'])->assertCreated();
        $this->mouvement($idLot, ['qte_mouvement' => 22, 'motif' => 'Destruction périmé'])->assertCreated();
        $this->assertStockCoherent($idLot, 0);
    }

    public function test_un_autre_gestionnaire_saisit_un_mouvement(): void
    {
        $idLot = $this->lot();

        $this->requete($this->jetonAutre, 'POST', '/mouvements', $this->donneesMvt($idLot))->assertCreated()
            ->assertJsonPath('data.cin_gestionnaire', fn ($cin) => $cin !== $this->gestionnaire->cin);
        $this->assertStockCoherent($idLot, 15);
    }

    // ==================================================================
    // Listes, tri et filtres
    // ==================================================================

    public function test_liste_des_lots_triee_par_peremption_puis_identifiant(): void
    {
        $tard = $this->lot(['date_peremption' => '2028-06-01']);
        $memeDate1 = $this->lot(['date_peremption' => '2027-03-01']);
        $memeDate2 = $this->lot(['date_peremption' => '2027-03-01']);
        $tot = $this->lot(['date_peremption' => '2027-01-01']);

        $reponse = $this->gestion('GET', '/lots?par_page=2')->assertOk()
            ->assertJsonPath('message', 'Liste des lots.')
            ->assertJsonPath('meta', ['page' => 1, 'par_page' => 2, 'total' => 4, 'derniere_page' => 2]);
        $page2 = $this->gestion('GET', '/lots?par_page=2&page=2')->json('data');

        // C6 (R4) : ordre stable, même pour deux lots de même date de péremption.
        $this->assertSame([$tot, $memeDate1, $memeDate2, $tard], [...array_column($reponse->json('data'), 'id_lot'), ...array_column($page2, 'id_lot')]);
        $this->assertSame([...self::CHAMPS_LOT, 'produit'], array_keys($reponse->json('data.0')));
    }

    public static function filtresLots(): array
    {
        return [
            'par produit' => ['id_produit=DOLIPRANE', ['doliprane']],
            'produit texte => vide' => ['id_produit=abc', []],
            // Comportement actuel : « disponible » ne regarde que la quantité (périmés inclus, revu à l'étape 11).
            'disponibles (perimes inclus)' => ['disponible=1', ['perime', 'doliprane', 'amox']],
            'sans filtre' => ['', ['perime', 'vide', 'doliprane', 'amox']],
        ];
    }

    #[DataProvider('filtresLots')]
    public function test_filtres_de_la_liste_des_lots(string $requete, array $attendus): void
    {
        $ids = [
            'perime' => $this->lot(['date_reception' => '2025-01-01', 'date_peremption' => '2025-06-01']),
            'vide' => $this->lot(['date_peremption' => '2026-01-01', 'date_reception' => '2025-01-01']),
            'doliprane' => $this->lot(['id_produit' => $this->doliprane->id_produit, 'date_peremption' => '2027-01-01']),
            'amox' => $this->lot(['date_peremption' => '2028-01-01']),
        ];
        $this->mouvement($ids['vide'], ['qte_mouvement' => 20])->assertCreated();

        $requete = str_replace('DOLIPRANE', (string) $this->doliprane->id_produit, $requete);
        $data = $this->gestion('GET', '/lots?'.$requete)->assertOk()->json('data');

        $this->assertSame(array_map(fn ($cle) => $ids[$cle], $attendus), array_column($data, 'id_lot'));
    }

    public static function filtresMouvements(): array
    {
        return [
            'par lot' => ['id_lot=L2', ['sortie_l2', 'reception_l2']],
            'sorties' => ['type_mouvement=SORTIE', ['sortie_l2']],
            'entrees' => ['type_mouvement=ENTREE', ['entree_l1', 'reception_l2', 'reception_l1']],
            'type inconnu => vide' => ['type_mouvement=XYZ', []],
            // « manuel » conserve les réceptions : elles sont saisies par un gestionnaire (XT).
            'origine manuel' => ['origine=manuel', ['sortie_l2', 'entree_l1', 'reception_l2', 'reception_l1']],
            'origine vente' => ['origine=vente', []],
            'origine inconnue => vide' => ['origine=xyz', []],
            'origine inconnue combinee => vide' => ['origine=MANUEL&type_mouvement=SORTIE', []],
        ];
    }

    #[DataProvider('filtresMouvements')]
    public function test_filtres_et_tri_de_la_liste_des_mouvements(string $requete, array $attendus): void
    {
        $l1 = $this->lot();
        $l2 = $this->lot();
        $ids = [
            'reception_l1' => DB::table('mouvement_stock')->where('id_lot', $l1)->value('id_mouvement'),
            'reception_l2' => DB::table('mouvement_stock')->where('id_lot', $l2)->value('id_mouvement'),
            'entree_l1' => $this->mouvement($l1, ['type_mouvement' => 'ENTREE', 'qte_mouvement' => 1])->json('data.id_mouvement'),
            'sortie_l2' => $this->mouvement($l2)->json('data.id_mouvement'),
        ];

        $data = $this->gestion('GET', '/mouvements?'.str_replace('L2', (string) $l2, $requete))->assertOk()
            ->assertJsonPath('message', 'Liste des mouvements.')->json('data');

        // Du plus récent au plus ancien (date, puis identifiant décroissants).
        $this->assertSame(array_map(fn ($cle) => $ids[$cle], $attendus), array_column($data, 'id_mouvement'));
    }

    // ==================================================================
    // Ni modification ni suppression ; 404 ; droits (§7.9)
    // ==================================================================

    public static function methodesAbsentes(): array
    {
        return [
            'PUT lot' => ['PUT', 'lots'], 'PATCH lot' => ['PATCH', 'lots'], 'DELETE lot' => ['DELETE', 'lots'],
            'PUT mouvement' => ['PUT', 'mouvements'], 'PATCH mouvement' => ['PATCH', 'mouvements'], 'DELETE mouvement' => ['DELETE', 'mouvements'],
        ];
    }

    #[DataProvider('methodesAbsentes')]
    public function test_lots_et_mouvements_ne_se_modifient_ni_ne_se_suppriment(string $methode, string $ressource): void
    {
        $idLot = $this->lot();
        $id = $ressource === 'lots' ? $idLot : DB::table('mouvement_stock')->where('id_lot', $idLot)->value('id_mouvement');

        $this->gestion($methode, "/{$ressource}/{$id}", ['qte_initiale' => 5, 'qte_mouvement' => 5])
            ->assertStatus(405)
            ->assertJsonPath('message', 'Méthode HTTP non autorisée pour cette adresse.');
        $this->assertSame(['lots' => 1, 'mouvements' => 1], $this->comptes());
        $this->assertStockCoherent($idLot, 20);
    }

    public function test_un_produit_avec_des_lots_ne_se_supprime_pas(): void
    {
        $this->lot();

        $this->gestion('DELETE', "/produits/{$this->amoxicilline->id_produit}")->assertStatus(409)
            ->assertJsonPath('message', "Opération impossible : cet élément est utilisé par d'autres données.");
    }

    public static function introuvables(): array
    {
        return ['lot inconnu' => ['/lots/99999'], 'lot texte' => ['/lots/abc'], 'mouvement inconnu' => ['/mouvements/99999']];
    }

    #[DataProvider('introuvables')]
    public function test_ressource_introuvable_retourne_404(string $url): void
    {
        $this->gestion('GET', $url)->assertNotFound()->assertJsonPath('message', 'Ressource introuvable.');
    }

    public static function autresRoles(): array
    {
        return ['pharmacien' => ['pharmacien'], 'administrateur' => ['administrateur'], 'preparateur' => ['preparateur']];
    }

    #[DataProvider('autresRoles')]
    public function test_les_autres_roles_sont_refuses_sans_effet(string $role): void
    {
        $idLot = $this->lot();
        $idMvt = DB::table('mouvement_stock')->value('id_mouvement');
        $message = 'Accès refusé : cette action est réservée au rôle GESTIONNAIRE.';

        foreach ([['GET', '/lots'], ['GET', "/lots/{$idLot}"], ['POST', '/lots'], ['GET', '/mouvements'], ['GET', "/mouvements/{$idMvt}"], ['POST', '/mouvements']] as [$methode, $url]) {
            $corps = match ($url) { '/lots' => $this->donneesLot(), '/mouvements' => $this->donneesMvt($idLot), default => [] };
            $this->requete($this->{$role}, $methode, $url, $methode === 'POST' ? $corps : [])
                ->assertForbidden()
                ->assertExactJson(['message' => $message, 'data' => null]);
        }

        $this->assertSame(['lots' => 1, 'mouvements' => 1], $this->comptes());
        $this->assertStockCoherent($idLot, 20);
    }
}
