<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Fournisseur;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 08 — Fournisseurs (O08 : RG19 à RG22 ; §7.9).
 * Gestionnaire : création, modification, suppression ; pharmacien : lecture.
 * Décisions : raison sociale non unique (F1) ; suppression refusée dès qu'une commande
 * fournisseur existe, même annulée (F2) ; formats e-mail / téléphone inchangés (F3) ;
 * recherche limitée à la raison sociale (F4).
 */
class Etape08FournisseursTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/fournisseurs';

    private const UTILISE = "Opération impossible : cet élément est utilisé par d'autres données.";

    private const COMPLET = [
        'raison_sociale' => 'Sothema', 'contact' => 'Karima Bennis', 'tel_fournisseur' => '0522000000',
        'email_fournisseur' => 'commandes@sothema.ma', 'adresse_fournisseur' => 'Zone industrielle, Bouskoura',
    ];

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

    private function fournisseur(array $attributs = []): Fournisseur
    {
        return Fournisseur::create(array_merge(self::COMPLET, $attributs));
    }

    /** Structure exacte d'un fournisseur dans une réponse. */
    private function attendu(Fournisseur $fournisseur): array
    {
        $fournisseur->refresh();

        return [
            'id_fournisseur' => $fournisseur->id_fournisseur, 'raison_sociale' => $fournisseur->raison_sociale,
            'contact' => $fournisseur->contact, 'tel_fournisseur' => $fournisseur->tel_fournisseur,
            'email_fournisseur' => $fournisseur->email_fournisseur, 'adresse_fournisseur' => $fournisseur->adresse_fournisseur,
        ];
    }

    private function ligne(Fournisseur $fournisseur): array
    {
        return (array) DB::table('fournisseur')->where('id_fournisseur', $fournisseur->id_fournisseur)->first();
    }

    /** Commande fournisseur EN_COURS adressée à ce fournisseur (RG21, RG22). */
    private function commandeFournisseur(int $idFournisseur): TestResponse
    {
        $produit = Produit::create([
            'nom_commercial' => 'Amoxicilline 1 g', 'type_produit' => 'MEDICAMENT', 'prix_achat' => 30.75,
            'prix_vente' => 48.50, 'seuil_alerte' => 5, 'ordonnance_obligatoire' => true,
            'id_categorie' => Categorie::firstOrCreate(['libelle' => 'Antibiotiques'])->id_categorie,
        ]);

        return $this->gestion('POST', '/api/v1/commandes-fournisseurs', [
            'date_cmd_fourn' => now()->toDateString(), 'qte_commandee' => 20, 'montant_cmd_fourn' => 615,
            'id_fournisseur' => $idFournisseur, 'id_produit' => $produit->id_produit,
        ]);
    }

    private function assertInvalide(TestResponse $reponse, string $champ, string $message): void
    {
        $reponse->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath("errors.{$champ}", [$message]);
    }

    // ==================================================================
    // Lecture (gestionnaire et pharmacien, §7.9)
    // ==================================================================

    public static function lecteurs(): array
    {
        return ['gestionnaire' => ['gestionnaire'], 'pharmacien' => ['pharmacien']];
    }

    #[DataProvider('lecteurs')]
    public function test_liste_paginee_triee_par_raison_sociale(string $lecteur): void
    {
        $this->fournisseur(['raison_sociale' => 'Sothema']);
        $cooper = $this->fournisseur(['raison_sociale' => 'Cooper Pharma']);
        $this->fournisseur(['raison_sociale' => 'Laprophan']);

        $this->requete($this->{$lecteur}, 'GET', self::URL.'?par_page=2')
            ->assertOk()
            ->assertJsonPath('message', 'Liste des fournisseurs.')
            ->assertJsonPath('meta', ['page' => 1, 'par_page' => 2, 'total' => 3, 'derniere_page' => 2])
            ->assertJsonPath('data.0', $this->attendu($cooper))
            ->assertJsonPath('data.1.raison_sociale', 'Laprophan');

        $this->requete($this->{$lecteur}, 'GET', self::URL.'?par_page=2&page=2')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.raison_sociale', 'Sothema');
    }

    public function test_par_page_100_renvoie_tous_les_fournisseurs_pour_une_liste_deroulante(): void
    {
        foreach (range(1, 20) as $n) {
            $this->fournisseur(['raison_sociale' => "Fournisseur {$n}"]);
        }

        $this->requete($this->pharmacien, 'GET', self::URL.'?par_page=100')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'par_page' => 100, 'total' => 20, 'derniere_page' => 1]);
    }

    /** F4 : la recherche porte uniquement sur la raison sociale, sans tenir compte de la casse. */
    public static function recherches(): array
    {
        return [
            'debut du nom' => ['soth', ['Sothema']],
            'partie du nom, sans casse' => ['PHARMA', ['Cooper Pharma', 'Pharma 5']],
            'chiffre dans le nom' => ['5', ['Pharma 5']],
            'contact non cherche' => ['Karima', []],
            'e-mail non cherche' => ['commandes@', []],
            'aucun resultat' => ['Inconnu', []],
        ];
    }

    #[DataProvider('recherches')]
    public function test_recherche_par_raison_sociale(string $texte, array $noms): void
    {
        $this->fournisseur(['raison_sociale' => 'Sothema']);
        $this->fournisseur(['raison_sociale' => 'Cooper Pharma']);
        $this->fournisseur(['raison_sociale' => 'Pharma 5']);

        $data = $this->requete($this->pharmacien, 'GET', self::URL.'?q='.urlencode($texte))->assertOk()->json('data');

        $this->assertSame($noms, array_column($data, 'raison_sociale'));
    }

    #[DataProvider('lecteurs')]
    public function test_fiche_d_un_fournisseur(string $lecteur): void
    {
        $fournisseur = $this->fournisseur();

        $this->requete($this->{$lecteur}, 'GET', self::URL."/{$fournisseur->id_fournisseur}")
            ->assertOk()
            ->assertExactJson(['message' => 'Fournisseur.', 'data' => $this->attendu($fournisseur)]);
    }

    public function test_fiche_inconnue_ou_non_numerique_retourne_404(): void
    {
        $this->gestion('GET', self::URL.'/99999')->assertNotFound()->assertJsonPath('message', 'Ressource introuvable.');
        $this->gestion('GET', self::URL.'/abc')->assertNotFound();
    }

    // ==================================================================
    // Création (RG19, RG20)
    // ==================================================================

    public function test_creation_retourne_la_meme_structure_que_la_fiche_et_la_liste(): void
    {
        $reponse = $this->gestion('POST', self::URL, self::COMPLET)->assertCreated();

        $fournisseur = Fournisseur::findOrFail($reponse->json('data.id_fournisseur'));
        $reponse->assertExactJson(['message' => 'Fournisseur créé.', 'data' => $this->attendu($fournisseur)]);
        $this->assertDatabaseHas('fournisseur', self::COMPLET);
        $this->assertSame($reponse->json('data'), $this->gestion('GET', self::URL."/{$fournisseur->id_fournisseur}")->json('data'));
        $this->assertSame($reponse->json('data'), $this->gestion('GET', self::URL)->json('data.0'));
    }

    public function test_creation_minimale_avec_la_seule_raison_sociale(): void
    {
        $this->gestion('POST', self::URL, ['raison_sociale' => 'Cooper Pharma'])
            ->assertCreated()
            ->assertJsonPath('data.contact', null)
            ->assertJsonPath('data.tel_fournisseur', null)
            ->assertJsonPath('data.email_fournisseur', null)
            ->assertJsonPath('data.adresse_fournisseur', null);
    }

    public function test_les_champs_facultatifs_vides_deviennent_null(): void
    {
        $this->gestion('POST', self::URL, ['raison_sociale' => 'Laprophan', 'contact' => '', 'tel_fournisseur' => null,
            'email_fournisseur' => '', 'adresse_fournisseur' => '   '])
            ->assertCreated()
            ->assertJsonPath('data.contact', null)
            ->assertJsonPath('data.email_fournisseur', null)
            ->assertJsonPath('data.adresse_fournisseur', null);
    }

    public static function creationsAcceptees(): array
    {
        return [
            'raison sociale de 100 caracteres accentues' => [['raison_sociale' => str_repeat('é', 100)], 'raison_sociale', str_repeat('é', 100)],
            'contact de 100 caracteres' => [['contact' => str_repeat('a', 100)], 'contact', str_repeat('a', 100)],
            'adresse de 200 caracteres' => [['adresse_fournisseur' => str_repeat('a', 200)], 'adresse_fournisseur', str_repeat('a', 200)],
            // F3 (reporté à l'audit) : aucun format de téléphone, e-mail selon la RFC.
            'telephone libre' => [['tel_fournisseur' => '+212 5 22-00-00'], 'tel_fournisseur', '+212 5 22-00-00'],
            'telephone non numerique' => [['tel_fournisseur' => 'abc'], 'tel_fournisseur', 'abc'],
            'e-mail sans point dans le domaine' => [['email_fournisseur' => 'achats@sothema'], 'email_fournisseur', 'achats@sothema'],
        ];
    }

    #[DataProvider('creationsAcceptees')]
    public function test_creation_acceptee(array $attributs, string $champ, string $attendu): void
    {
        $this->gestion('POST', self::URL, array_merge(self::COMPLET, $attributs))
            ->assertCreated()
            ->assertJsonPath("data.{$champ}", $attendu);
    }

    /** F1 : la raison sociale n'est pas unique (ni dans le cahier ni dans la base). */
    public static function doublons(): array
    {
        return ['identique' => ['Sothema'], 'autre casse' => ['SOTHEMA'], 'espaces autour' => ['  Sothema  ']];
    }

    #[DataProvider('doublons')]
    public function test_deux_fournisseurs_peuvent_avoir_la_meme_raison_sociale(string $raisonSociale): void
    {
        $existant = $this->fournisseur(['raison_sociale' => 'Sothema']);

        $id = $this->gestion('POST', self::URL, ['raison_sociale' => $raisonSociale])->assertCreated()->json('data.id_fournisseur');

        $this->assertNotSame($existant->id_fournisseur, $id);
        $this->assertSame(2, Fournisseur::count());
    }

    public function test_creation_ignore_un_identifiant_impose(): void
    {
        $existant = $this->fournisseur();

        $id = $this->gestion('POST', self::URL, ['raison_sociale' => 'Nouveau', 'id_fournisseur' => $existant->id_fournisseur])
            ->assertCreated()->json('data.id_fournisseur');

        $this->assertNotSame($existant->id_fournisseur, $id);
        $this->assertSame('Sothema', $existant->refresh()->raison_sociale);
    }

    public static function creationsInvalides(): array
    {
        return [
            'raison sociale absente' => [['contact' => 'X'], 'raison_sociale', 'Le champ raison sociale est obligatoire.'],
            'raison sociale null' => [['raison_sociale' => null], 'raison_sociale', 'Le champ raison sociale est obligatoire.'],
            'raison sociale vide' => [['raison_sociale' => ''], 'raison_sociale', 'Le champ raison sociale est obligatoire.'],
            'raison sociale espaces' => [['raison_sociale' => '   '], 'raison_sociale', 'Le champ raison sociale est obligatoire.'],
            'raison sociale 101 caracteres' => [['raison_sociale' => str_repeat('a', 101)], 'raison_sociale',
                'Le champ raison sociale ne doit pas dépasser 100 caractères.'],
            'raison sociale nombre' => [['raison_sociale' => 123], 'raison_sociale', 'Le champ raison sociale doit être une chaîne de caractères.'],
            'contact 101 caracteres' => [['raison_sociale' => 'X', 'contact' => str_repeat('a', 101)], 'contact',
                'Le champ contact ne doit pas dépasser 100 caractères.'],
            'telephone 21 caracteres' => [['raison_sociale' => 'X', 'tel_fournisseur' => str_repeat('0', 21)], 'tel_fournisseur',
                'Le champ téléphone ne doit pas dépasser 20 caractères.'],
            'telephone envoye en nombre' => [['raison_sociale' => 'X', 'tel_fournisseur' => 522000000], 'tel_fournisseur',
                'Le champ téléphone doit être une chaîne de caractères.'],
            'e-mail invalide' => [['raison_sociale' => 'X', 'email_fournisseur' => 'pas-un-email'], 'email_fournisseur',
                'Le champ e-mail doit être une adresse e-mail valide.'],
            'e-mail 101 caracteres' => [['raison_sociale' => 'X', 'email_fournisseur' => str_repeat('a', 93).'@test.ma'], 'email_fournisseur',
                'Le champ e-mail ne doit pas dépasser 100 caractères.'],
            'adresse 201 caracteres' => [['raison_sociale' => 'X', 'adresse_fournisseur' => str_repeat('a', 201)], 'adresse_fournisseur',
                'Le champ adresse ne doit pas dépasser 200 caractères.'],
        ];
    }

    #[DataProvider('creationsInvalides')]
    public function test_creation_invalide_retourne_422(array $donnees, string $champ, string $message): void
    {
        $this->assertInvalide($this->gestion('POST', self::URL, $donnees), $champ, $message);
        $this->assertSame(0, Fournisseur::count());
    }

    // ==================================================================
    // Modification (RG20)
    // ==================================================================

    public function test_modification_partielle_retourne_la_meme_structure(): void
    {
        $fournisseur = $this->fournisseur();

        $this->gestion('PUT', self::URL."/{$fournisseur->id_fournisseur}", ['contact' => 'Youssef Amrani'])
            ->assertOk()
            ->assertJsonPath('data.contact', 'Youssef Amrani')
            ->assertJsonPath('data.raison_sociale', 'Sothema')
            ->assertExactJson(['message' => 'Fournisseur mis à jour.', 'data' => $this->attendu($fournisseur)]);
    }

    public function test_modification_par_patch_vide_un_champ_ou_ne_change_rien(): void
    {
        $fournisseur = $this->fournisseur();
        $url = self::URL."/{$fournisseur->id_fournisseur}";
        $avant = $this->ligne($fournisseur);

        $this->gestion('PUT', $url, [])->assertOk();
        $this->assertSame($avant, $this->ligne($fournisseur));

        $this->gestion('PATCH', $url, ['email_fournisseur' => null, 'tel_fournisseur' => '0522111111'])
            ->assertOk()
            ->assertJsonPath('data.email_fournisseur', null)
            ->assertJsonPath('data.tel_fournisseur', '0522111111')
            ->assertJsonPath('data.adresse_fournisseur', 'Zone industrielle, Bouskoura');
    }

    public function test_modification_vers_une_raison_sociale_existante_est_acceptee(): void
    {
        $this->fournisseur(['raison_sociale' => 'Cooper Pharma']);
        $fournisseur = $this->fournisseur();

        $this->gestion('PUT', self::URL."/{$fournisseur->id_fournisseur}", ['raison_sociale' => 'Cooper Pharma'])
            ->assertOk()->assertJsonPath('data.raison_sociale', 'Cooper Pharma');
    }

    public static function modificationsInvalides(): array
    {
        return [
            'raison sociale null' => [['raison_sociale' => null], 'raison_sociale', 'Le champ raison sociale est obligatoire.'],
            'raison sociale vide' => [['raison_sociale' => ''], 'raison_sociale', 'Le champ raison sociale est obligatoire.'],
            'e-mail invalide' => [['email_fournisseur' => 'x'], 'email_fournisseur', 'Le champ e-mail doit être une adresse e-mail valide.'],
            'adresse trop longue' => [['adresse_fournisseur' => str_repeat('a', 201)], 'adresse_fournisseur',
                'Le champ adresse ne doit pas dépasser 200 caractères.'],
        ];
    }

    #[DataProvider('modificationsInvalides')]
    public function test_modification_invalide_retourne_422(array $donnees, string $champ, string $message): void
    {
        $fournisseur = $this->fournisseur();
        $avant = $this->ligne($fournisseur);

        $this->assertInvalide($this->gestion('PUT', self::URL."/{$fournisseur->id_fournisseur}", $donnees), $champ, $message);
        $this->assertSame($avant, $this->ligne($fournisseur));
    }

    public function test_modification_d_un_fournisseur_inconnu_retourne_404(): void
    {
        $this->gestion('PUT', self::URL.'/99999', ['contact' => 'X'])->assertNotFound();
    }

    // ==================================================================
    // Suppression — refusée dès qu'une commande fournisseur existe (F2)
    // ==================================================================

    public function test_suppression_d_un_fournisseur_sans_commande(): void
    {
        $fournisseur = $this->fournisseur();

        $this->gestion('DELETE', self::URL."/{$fournisseur->id_fournisseur}")
            ->assertOk()
            ->assertExactJson(['message' => 'Fournisseur supprimé.', 'data' => null]);
        $this->assertDatabaseMissing('fournisseur', ['id_fournisseur' => $fournisseur->id_fournisseur]);

        $this->gestion('DELETE', self::URL."/{$fournisseur->id_fournisseur}")->assertNotFound();
    }

    public function test_suppression_refusee_avec_une_commande_en_cours_puis_annulee(): void
    {
        $fournisseur = $this->fournisseur();
        $idCommande = $this->commandeFournisseur($fournisseur->id_fournisseur)->assertCreated()->json('data.id_cmd_fourn');
        $avant = $this->ligne($fournisseur);

        $this->gestion('DELETE', self::URL."/{$fournisseur->id_fournisseur}")
            ->assertStatus(409)
            ->assertExactJson(['message' => self::UTILISE, 'data' => null]);

        $this->gestion('PATCH', "/api/v1/commandes-fournisseurs/{$idCommande}/annuler")
            ->assertOk()->assertJsonPath('data.statut_cmd_fourn', 'ANNULEE');

        // L'historique est conservé : même annulée, la commande empêche la suppression.
        $this->gestion('DELETE', self::URL."/{$fournisseur->id_fournisseur}")
            ->assertStatus(409)
            ->assertExactJson(['message' => self::UTILISE, 'data' => null]);
        $this->assertSame($avant, $this->ligne($fournisseur));
        $this->assertDatabaseHas('commande_fournisseur', ['id_cmd_fourn' => $idCommande, 'id_fournisseur' => $fournisseur->id_fournisseur]);
    }

    public function test_suppression_d_un_fournisseur_inconnu_retourne_404(): void
    {
        $this->gestion('DELETE', self::URL.'/99999')->assertNotFound();
    }

    // ==================================================================
    // Liens avec les commandes fournisseurs (RG21, RG22)
    // ==================================================================

    public function test_un_renommage_ne_modifie_pas_les_commandes_existantes(): void
    {
        $fournisseur = $this->fournisseur();
        $commande = $this->commandeFournisseur($fournisseur->id_fournisseur)->assertCreated()->json('data');
        $avant = (array) DB::table('commande_fournisseur')->where('id_cmd_fourn', $commande['id_cmd_fourn'])->first();

        $this->gestion('PUT', self::URL."/{$fournisseur->id_fournisseur}", ['raison_sociale' => 'Sothema SA'])->assertOk();

        $this->assertSame($avant, (array) DB::table('commande_fournisseur')->where('id_cmd_fourn', $commande['id_cmd_fourn'])->first());
        $this->gestion('GET', "/api/v1/commandes-fournisseurs/{$commande['id_cmd_fourn']}")
            ->assertOk()
            ->assertJsonPath('data.statut_cmd_fourn', 'EN_COURS')
            ->assertJsonPath('data.montant_cmd_fourn', '615.00')
            ->assertJsonPath('data.id_fournisseur', $fournisseur->id_fournisseur)
            ->assertJsonPath('data.fournisseur.raison_sociale', 'Sothema SA');
    }

    public function test_une_commande_vers_un_fournisseur_inexistant_est_refusee(): void
    {
        $fournisseur = $this->fournisseur();
        $id = $fournisseur->id_fournisseur;
        $this->gestion('DELETE', self::URL."/{$id}")->assertOk();

        $this->assertInvalide($this->commandeFournisseur($id), 'id_fournisseur', "L'élément choisi pour fournisseur n'existe pas.");
        $this->assertDatabaseCount('commande_fournisseur', 0);
    }

    // ==================================================================
    // Droits : le pharmacien ne modifie rien (matrice complète : étape 03)
    // ==================================================================

    public function test_les_ecritures_du_pharmacien_sont_refusees_sans_effet(): void
    {
        $fournisseur = $this->fournisseur();
        $avant = $this->ligne($fournisseur);
        $url = self::URL."/{$fournisseur->id_fournisseur}";

        foreach ([['POST', self::URL, ['raison_sociale' => 'Pirate']], ['PUT', $url, ['contact' => 'Pirate']], ['DELETE', $url, []]] as [$methode, $chemin, $corps]) {
            $this->requete($this->pharmacien, $methode, $chemin, $corps)
                ->assertForbidden()
                ->assertJsonPath('message', 'Accès refusé : cette action est réservée au rôle GESTIONNAIRE.');
        }

        $this->assertSame(1, Fournisseur::count());
        $this->assertSame($avant, $this->ligne($fournisseur));
    }
}
