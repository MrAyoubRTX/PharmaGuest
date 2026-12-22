<?php

namespace Tests\Feature;

use App\Models\Personnel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 05 — Comptes du personnel (administrateur) :
 * consulter, créer (O01 : RG01 à RG05, RG69), modifier (RG05), activer / désactiver
 * (O06 : RG06, RG83, RG84) et réinitialiser un mot de passe (O05 : RG88).
 * Le dernier administrateur actif est protégé par le trigger trg_personnel_bu.
 */
class Etape05PersonnelTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/personnel';

    private const NOUVEAU = 'Nouveau456';

    private const DERNIER_ADMIN = 'Il doit rester au moins un administrateur actif';

    private Personnel $admin;

    private string $jeton;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->creerMembre('ADMINISTRATEUR');
        $this->jeton = $this->jetonPour($this->admin);
    }

    /** Requête JSON de l'administrateur connecté. */
    private function admin(string $methode, string $url, array $donnees = []): TestResponse
    {
        $this->oublierAuth();

        return $this->json($methode, $url, $donnees, $this->avecJeton($this->jeton));
    }

    /** Corps complet et valide d'une création de compte. */
    private function donneesCreation(string $role, array $attributs = []): array
    {
        static $n = 0;
        $n++;

        return array_merge([
            'cin' => 'K'.(1000 + $n),
            'nom_personnel' => 'Alaoui',
            'prenom_personnel' => 'Imane',
            'date_naissance' => '1995-04-12',
            'ville' => 'Rabat',
            'adresse_personnel' => '12 rue des Orangers',
            'tel_personnel' => '0612345678',
            'email_personnel' => "creation{$n}@pharmagest.test",
            'mot_de_passe' => self::MOT_DE_PASSE,
            'mot_de_passe_confirmation' => self::MOT_DE_PASSE,
            'role' => $role,
        ], $attributs);
    }

    /** Ligne brute du membre en base, pour vérifier qu'un refus n'a rien changé. */
    private function ligne(string $cin): array
    {
        return (array) DB::table('personnel')->where('cin', $cin)->first();
    }

    private function assertSansMotDePasse(TestResponse $reponse): void
    {
        $contenu = $reponse->getContent();
        $this->assertStringNotContainsString('"mot_de_passe"', $contenu);
        $this->assertStringNotContainsString('$2y$', $contenu);
        $this->assertStringNotContainsString(self::MOT_DE_PASSE, $contenu);
        $this->assertStringNotContainsString(self::NOUVEAU, $contenu);
    }

    private function assertInvalide(TestResponse $reponse, string $champ, ?string $message = null): void
    {
        $reponse->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonValidationErrors([$champ]);
        if ($message !== null) {
            $reponse->assertJsonPath("errors.{$champ}.0", $message);
        }
    }

    /** Attribut propre à chaque rôle (RG69) et table de sa fiche. */
    public static function rolesEtDetails(): array
    {
        return [
            'administrateur' => ['ADMINISTRATEUR', 'date_nomination', '2024-09-01', 'administrateur'],
            'pharmacien' => ['PHARMACIEN', 'numero_inscription_ordre', 'ORD-2024-118', 'pharmacien'],
            'preparateur' => ['PREPARATEUR', 'numero_diplome', 'DIP-55120', 'preparateur'],
            'gestionnaire' => ['GESTIONNAIRE', 'depot_affecte', 'Dépôt central', 'gestionnaire_stock'],
        ];
    }

    /** Pour chaque rôle, un attribut d'un autre rôle, avec une valeur, null et "" (défaut A5). */
    public static function champsDUnAutreRole(): array
    {
        $cas = [];
        $etrangers = [
            'ADMINISTRATEUR' => ['numero_inscription_ordre', "Le champ numéro d'inscription à l'Ordre concerne uniquement le rôle pharmacien."],
            'PHARMACIEN' => ['date_nomination', 'Le champ date de nomination concerne uniquement le rôle administrateur.'],
            'PREPARATEUR' => ['depot_affecte', 'Le champ dépôt affecté concerne uniquement le rôle gestionnaire de stock.'],
            'GESTIONNAIRE' => ['numero_diplome', 'Le champ numéro de diplôme concerne uniquement le rôle préparateur.'],
        ];
        foreach ($etrangers as $role => [$champ, $message]) {
            foreach (['valeur' => $champ === 'date_nomination' ? '2024-01-01' : 'X1', 'null' => null, 'vide' => ''] as $nom => $valeur) {
                $cas[strtolower($role)." + {$champ} {$nom}"] = [$role, $champ, $valeur, $message];
            }
        }

        return $cas;
    }

    // ==================================================================
    // Consulter le personnel (RG05)
    // ==================================================================

    public function test_liste_paginee_triee_par_nom_sans_mot_de_passe(): void
    {
        $this->creerMembre('PHARMACIEN', true, ['nom_personnel' => 'Zahiri']);
        $this->creerMembre('PREPARATEUR', true, ['nom_personnel' => 'Bennani']);

        $reponse = $this->admin('GET', self::URL.'?par_page=2')
            ->assertOk()
            ->assertJsonPath('message', 'Liste du personnel.')
            ->assertJsonPath('meta', ['page' => 1, 'par_page' => 2, 'total' => 3, 'derniere_page' => 2])
            ->assertJsonPath('data.0.nom_personnel', 'Bennani')
            ->assertJsonPath('data.1.nom_personnel', 'Test');

        $this->assertSansMotDePasse($reponse);
    }

    public function test_liste_filtree_par_role_statut_et_recherche(): void
    {
        $pharmacien = $this->creerMembre('PHARMACIEN');
        $inactif = $this->creerMembre('PREPARATEUR', false);

        $this->admin('GET', self::URL.'?role=PHARMACIEN')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.cin', $pharmacien->cin);
        $this->admin('GET', self::URL.'?actif=0')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.cin', $inactif->cin);
        $this->admin('GET', self::URL.'?q='.$pharmacien->email_personnel)
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.cin', $pharmacien->cin);
    }

    #[DataProvider('rolesEtDetails')]
    public function test_fiche_affiche_l_attribut_du_role(string $role, string $champ): void
    {
        $membre = $role === 'ADMINISTRATEUR' ? $this->admin : $this->creerMembre($role);

        $reponse = $this->admin('GET', self::URL."/{$membre->cin}")
            ->assertOk()
            ->assertJsonPath('message', 'Membre du personnel.')
            ->assertJsonPath('data.cin', $membre->cin)
            ->assertJsonPath('data.role', $role)
            ->assertJsonPath('data.details_role', [$champ => null]);

        $this->assertSansMotDePasse($reponse);
    }

    public function test_fiche_d_un_cin_inconnu_retourne_404(): void
    {
        $this->admin('GET', self::URL.'/ZZ999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Ressource introuvable.');
    }

    // ==================================================================
    // O01 — Créer un compte (RG01 à RG05, RG69)
    // ==================================================================

    #[DataProvider('rolesEtDetails')]
    public function test_creation_d_un_compte_pour_chaque_role(string $role, string $champ, string $valeur, string $table): void
    {
        $donnees = $this->donneesCreation($role, [$champ => $valeur]);

        $reponse = $this->admin('POST', self::URL, $donnees)
            ->assertCreated()
            ->assertJsonPath('message', 'Compte créé.')
            ->assertJsonPath('data.cin', $donnees['cin'])
            ->assertJsonPath('data.role', $role)
            ->assertJsonPath('data.actif', true)
            ->assertJsonPath('data.photo', null)
            ->assertJsonPath('data.details_role', [$champ => $valeur]);
        $this->assertNotNull($reponse->json('data.date_creation'));
        $this->assertSansMotDePasse($reponse);

        // Fiche du rôle créée par trg_personnel_ai, puis complétée (héritage XT).
        $this->assertSame($valeur, DB::table($table)->where('cin', $donnees['cin'])->value($champ));
        $hash = Personnel::query()->whereKey($donnees['cin'])->value('mot_de_passe');
        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertTrue(Hash::check(self::MOT_DE_PASSE, $hash));
    }

    public function test_creation_sans_attribut_de_role_cree_une_fiche_vide(): void
    {
        $donnees = $this->donneesCreation('PREPARATEUR');

        $this->admin('POST', self::URL, $donnees)
            ->assertCreated()
            ->assertJsonPath('data.details_role', ['numero_diplome' => null]);
        $this->assertDatabaseHas('preparateur', ['cin' => $donnees['cin'], 'numero_diplome' => null]);
    }

    public function test_le_nouveau_compte_peut_se_connecter(): void
    {
        $donnees = $this->donneesCreation('GESTIONNAIRE');
        $this->admin('POST', self::URL, $donnees)->assertCreated();

        $this->oublierAuth();
        $this->postJson('/api/v1/auth/login', [
            'email_personnel' => $donnees['email_personnel'], 'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertOk()->assertJsonPath('data.personnel.role', 'GESTIONNAIRE');
    }

    public function test_creation_normalise_le_cin(): void
    {
        $this->admin('POST', self::URL, $this->donneesCreation('PHARMACIEN', ['cin' => '  ab12345 ']))
            ->assertCreated()
            ->assertJsonPath('data.cin', 'AB12345');
    }

    public static function creationsInvalides(): array
    {
        return [
            'cin absent' => [['cin' => null], 'cin', 'Le champ CIN est obligatoire.'],
            'cin mal forme' => [['cin' => '123456'], 'cin', 'Le format du champ CIN est invalide.'],
            'nom absent' => [['nom_personnel' => ''], 'nom_personnel', 'Le champ nom est obligatoire.'],
            'prenom absent' => [['prenom_personnel' => null], 'prenom_personnel', 'Le champ prénom est obligatoire.'],
            'date de naissance future' => [['date_naissance' => '2099-01-01'], 'date_naissance',
                "Le champ date de naissance doit être une date antérieure à aujourd'hui."],
            'date de naissance invalide' => [['date_naissance' => 'demain'], 'date_naissance', 'Le champ date de naissance doit être une date valide.'],
            'ville absente' => [['ville' => ''], 'ville', 'Le champ ville est obligatoire.'],
            'telephone trop long' => [['tel_personnel' => str_repeat('0', 21)], 'tel_personnel',
                'Le champ téléphone ne doit pas dépasser 20 caractères.'],
            'email invalide' => [['email_personnel' => 'pas-un-email'], 'email_personnel',
                'Le champ e-mail doit être une adresse e-mail valide.'],
            'mot de passe trop court' => [['mot_de_passe' => 'Ab1', 'mot_de_passe_confirmation' => 'Ab1'], 'mot_de_passe',
                'Le champ mot de passe doit contenir au moins 8 caractères.'],
            'mot de passe sans majuscule' => [['mot_de_passe' => 'secret123', 'mot_de_passe_confirmation' => 'secret123'], 'mot_de_passe',
                'Le champ mot de passe doit contenir au moins une majuscule et une minuscule.'],
            'mot de passe sans chiffre' => [['mot_de_passe' => 'SecretSecret', 'mot_de_passe_confirmation' => 'SecretSecret'], 'mot_de_passe',
                'Le champ mot de passe doit contenir au moins un chiffre.'],
            'confirmation differente' => [['mot_de_passe_confirmation' => 'Autre1234'], 'mot_de_passe',
                'La confirmation du champ mot de passe ne correspond pas.'],
            'role absent' => [['role' => ''], 'role', 'Le champ rôle est obligatoire.'],
            'role inconnu' => [['role' => 'CAISSIER'], 'role', 'La valeur du champ rôle est invalide.'],
            'date de nomination invalide' => [['role' => 'ADMINISTRATEUR', 'date_nomination' => 'abc'], 'date_nomination',
                'Le champ date de nomination doit être une date valide.'],
        ];
    }

    #[DataProvider('creationsInvalides')]
    public function test_creation_invalide_retourne_422(array $modification, string $champ, string $message): void
    {
        $this->assertInvalide($this->admin('POST', self::URL, $this->donneesCreation('PHARMACIEN', $modification)), $champ, $message);
        $this->assertSame(1, Personnel::count());
    }

    public function test_creation_avec_cin_email_ou_numero_d_ordre_deja_utilises_retourne_422(): void
    {
        $existant = $this->creerMembre('PHARMACIEN');
        DB::table('pharmacien')->where('cin', $existant->cin)->update(['numero_inscription_ordre' => 'ORD-1']);

        $this->assertInvalide($this->admin('POST', self::URL, $this->donneesCreation('PHARMACIEN', ['cin' => $existant->cin])),
            'cin', 'Cette valeur de CIN est déjà utilisée.');
        $this->assertInvalide($this->admin('POST', self::URL, $this->donneesCreation('PHARMACIEN', ['email_personnel' => $existant->email_personnel])),
            'email_personnel', "Cette valeur de e-mail est déjà utilisée.");
        $this->assertInvalide($this->admin('POST', self::URL, $this->donneesCreation('PHARMACIEN', ['numero_inscription_ordre' => 'ORD-1'])),
            'numero_inscription_ordre', "Cette valeur de numéro d'inscription à l'Ordre est déjà utilisée.");
        $this->assertSame(2, Personnel::count());
    }

    /** actif, photo et date_creation ne s'envoient pas à la création, quelle que soit la valeur. */
    public static function champsInterditsCreation(): array
    {
        return [
            'actif vrai' => ['actif', true, 'statut'],
            'actif faux' => ['actif', false, 'statut'],
            'actif null' => ['actif', null, 'statut'],
            'actif vide' => ['actif', '', 'statut'],
            'photo' => ['photo', 'photo.png', 'photo'],
            'photo null' => ['photo', null, 'photo'],
            'photo vide' => ['photo', '', 'photo'],
            'date de creation' => ['date_creation', '2020-01-01 10:00:00', 'date de création'],
            'date de creation null' => ['date_creation', null, 'date de création'],
            'date de creation vide' => ['date_creation', '', 'date de création'],
        ];
    }

    #[DataProvider('champsInterditsCreation')]
    public function test_creation_avec_champ_interdit_retourne_422(string $champ, mixed $valeur, string $libelle): void
    {
        $this->assertInvalide($this->admin('POST', self::URL, $this->donneesCreation('PREPARATEUR', [$champ => $valeur])),
            $champ, "Le champ {$libelle} ne peut pas être envoyé à la création du compte.");
        $this->assertSame(1, Personnel::count());
    }

    #[DataProvider('champsDUnAutreRole')]
    public function test_creation_avec_attribut_d_un_autre_role_retourne_422(string $role, string $champ, mixed $valeur, string $message): void
    {
        $this->assertInvalide($this->admin('POST', self::URL, $this->donneesCreation($role, [$champ => $valeur])), $champ, $message);
        $this->assertSame(1, Personnel::count());
    }

    // ==================================================================
    // Modifier un compte (RG05) — CIN, rôle, statut et mot de passe exclus
    // ==================================================================

    public function test_modification_partielle_conserve_les_autres_champs(): void
    {
        $membre = $this->creerMembre('PHARMACIEN', true, ['adresse_personnel' => '5 avenue Hassan II']);
        $avant = $this->ligne($membre->cin);

        $reponse = $this->admin('PUT', self::URL."/{$membre->cin}", ['nom_personnel' => 'Berrada', 'tel_personnel' => '0700000001'])
            ->assertOk()
            ->assertJsonPath('message', 'Compte mis à jour.')
            ->assertJsonPath('data.nom_personnel', 'Berrada')
            ->assertJsonPath('data.tel_personnel', '0700000001')
            ->assertJsonPath('data.adresse_personnel', '5 avenue Hassan II')
            ->assertJsonPath('data.role', 'PHARMACIEN')
            ->assertJsonPath('data.actif', true);
        $this->assertSansMotDePasse($reponse);

        $apres = $this->ligne($membre->cin);
        $this->assertSame(array_diff_key($avant, array_flip(['nom_personnel', 'tel_personnel'])),
            array_diff_key($apres, array_flip(['nom_personnel', 'tel_personnel'])));
    }

    public function test_modification_efface_l_adresse_et_accepte_son_propre_email(): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE', true, ['adresse_personnel' => 'Ancienne adresse']);

        $this->admin('PUT', self::URL."/{$membre->cin}", ['adresse_personnel' => null, 'email_personnel' => $membre->email_personnel])
            ->assertOk()
            ->assertJsonPath('data.adresse_personnel', null)
            ->assertJsonPath('data.email_personnel', $membre->email_personnel);
    }

    #[DataProvider('rolesEtDetails')]
    public function test_modification_de_l_attribut_du_role(string $role, string $champ, string $valeur, string $table): void
    {
        $membre = $role === 'ADMINISTRATEUR' ? $this->creerMembre('ADMINISTRATEUR') : $this->creerMembre($role);

        $this->admin('PUT', self::URL."/{$membre->cin}", [$champ => $valeur])
            ->assertOk()
            ->assertJsonPath('data.details_role', [$champ => $valeur]);
        $this->assertSame($valeur, DB::table($table)->where('cin', $membre->cin)->value($champ));

        // Son propre attribut peut être vidé.
        $this->admin('PUT', self::URL."/{$membre->cin}", [$champ => null])
            ->assertOk()
            ->assertJsonPath('data.details_role', [$champ => null]);
    }

    public function test_modification_avec_email_ou_numero_d_ordre_d_un_autre_membre_retourne_422(): void
    {
        $autre = $this->creerMembre('PHARMACIEN');
        DB::table('pharmacien')->where('cin', $autre->cin)->update(['numero_inscription_ordre' => 'ORD-9']);
        $membre = $this->creerMembre('PHARMACIEN');

        $this->assertInvalide($this->admin('PUT', self::URL."/{$membre->cin}", ['email_personnel' => $autre->email_personnel]),
            'email_personnel', 'Cette valeur de e-mail est déjà utilisée.');
        $this->assertInvalide($this->admin('PUT', self::URL."/{$membre->cin}", ['numero_inscription_ordre' => 'ORD-9']),
            'numero_inscription_ordre', "Cette valeur de numéro d'inscription à l'Ordre est déjà utilisée.");
    }

    public static function modificationsInvalides(): array
    {
        return [
            'nom null' => [['nom_personnel' => null], 'nom_personnel', 'Le champ nom est obligatoire.'],
            'nom vide' => [['nom_personnel' => ''], 'nom_personnel', 'Le champ nom est obligatoire.'],
            'ville vide' => [['ville' => ''], 'ville', 'Le champ ville est obligatoire.'],
            'date de naissance future' => [['date_naissance' => '2099-01-01'], 'date_naissance',
                "Le champ date de naissance doit être une date antérieure à aujourd'hui."],
            'email invalide' => [['email_personnel' => 'invalide'], 'email_personnel', 'Le champ e-mail doit être une adresse e-mail valide.'],
            'telephone trop long' => [['tel_personnel' => str_repeat('1', 21)], 'tel_personnel',
                'Le champ téléphone ne doit pas dépasser 20 caractères.'],
        ];
    }

    #[DataProvider('modificationsInvalides')]
    public function test_modification_invalide_retourne_422(array $donnees, string $champ, string $message): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $avant = $this->ligne($membre->cin);

        $this->assertInvalide($this->admin('PUT', self::URL."/{$membre->cin}", $donnees), $champ, $message);
        $this->assertSame($avant, $this->ligne($membre->cin));
    }

    /**
     * Défaut A4 : ces champs étaient refusés seulement avec une valeur ; null ou "" atteignaient
     * la base (erreur SQL 1048, réponse 500). Ils sont désormais refusés dès qu'ils sont présents.
     */
    public static function champsInterditsModification(): array
    {
        $cas = [];
        $champs = [
            'cin' => ['CIN', 'XY123456'],
            'role' => ['rôle', 'PHARMACIEN'],
            'actif' => ['statut', false],
            'mot_de_passe' => ['mot de passe', 'Nouveau456'],
            'photo' => ['photo', 'photo.png'],
            'date_creation' => ['date de création', '2020-01-01 10:00:00'],
        ];
        foreach ($champs as $champ => [$libelle, $valeur]) {
            foreach (['valeur' => $valeur, 'null' => null, 'vide' => ''] as $nom => $v) {
                $cas["{$champ} {$nom}"] = [$champ, $v, $libelle];
            }
        }

        return $cas;
    }

    #[DataProvider('champsInterditsModification')]
    public function test_modification_avec_champ_interdit_retourne_422_jamais_500(string $champ, mixed $valeur, string $libelle): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $avant = $this->ligne($membre->cin);

        $reponse = $this->admin('PUT', self::URL."/{$membre->cin}", ['nom_personnel' => 'Nouveau', $champ => $valeur]);

        $this->assertInvalide($reponse, $champ, "Le champ {$libelle} ne peut pas être modifié ici.");
        $this->assertStringNotContainsString('SQLSTATE', $reponse->getContent());
        $this->assertSame($avant, $this->ligne($membre->cin));
    }

    #[DataProvider('champsDUnAutreRole')]
    public function test_modification_avec_attribut_d_un_autre_role_retourne_422_jamais_500(string $role, string $champ, mixed $valeur, string $message): void
    {
        $membre = $this->creerMembre($role);
        $avant = $this->ligne($membre->cin);

        $reponse = $this->admin('PUT', self::URL."/{$membre->cin}", [$champ => $valeur]);

        $this->assertInvalide($reponse, $champ, $message);
        $this->assertStringNotContainsString('SQLSTATE', $reponse->getContent());
        $this->assertSame($avant, $this->ligne($membre->cin));
    }

    public function test_modification_d_un_cin_inconnu_retourne_404(): void
    {
        $this->admin('PUT', self::URL.'/ZZ999999', ['nom_personnel' => 'X'])->assertNotFound();
    }

    // ==================================================================
    // O06 — Activer / désactiver (RG06, RG83, RG84)
    // ==================================================================

    public function test_desactivation_revoque_les_jetons_et_bloque_la_connexion(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $jetonMembre = $this->jetonPour($membre);

        $this->admin('PATCH', self::URL."/{$membre->cin}/desactiver")
            ->assertOk()
            ->assertJsonPath('message', 'Compte désactivé.')
            ->assertJsonPath('data.actif', false);

        $this->assertSame(0, $membre->tokens()->count());
        $this->oublierAuth();
        $this->getJson('/api/v1/auth/me', $this->avecJeton($jetonMembre))->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email_personnel' => $membre->email_personnel, 'mot_de_passe' => self::MOT_DE_PASSE])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Ce compte est désactivé. Contactez un administrateur.');
    }

    public function test_activation_permet_de_se_reconnecter(): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE', false);

        $this->admin('PATCH', self::URL."/{$membre->cin}/activer")
            ->assertOk()
            ->assertJsonPath('message', 'Compte activé.')
            ->assertJsonPath('data.actif', true);

        $this->jetonPour($membre); // la connexion réussit
    }

    public function test_activer_ou_desactiver_deux_fois_est_sans_effet(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');

        $this->admin('PATCH', self::URL."/{$membre->cin}/activer")->assertOk()->assertJsonPath('data.actif', true);
        $this->admin('PATCH', self::URL."/{$membre->cin}/desactiver")->assertOk();
        $this->admin('PATCH', self::URL."/{$membre->cin}/desactiver")->assertOk()->assertJsonPath('data.actif', false);
    }

    public function test_le_seul_administrateur_ne_peut_pas_se_desactiver(): void
    {
        $this->admin('PATCH', self::URL."/{$this->admin->cin}/desactiver")
            ->assertStatus(422)
            ->assertExactJson(['message' => self::DERNIER_ADMIN, 'data' => null]);

        $this->assertTrue(Personnel::find($this->admin->cin)->actif);
        $this->assertSame(1, $this->admin->tokens()->count());
        $this->admin('GET', '/api/v1/auth/me')->assertOk();
    }

    public function test_les_administrateurs_inactifs_ne_comptent_pas(): void
    {
        $this->creerMembre('ADMINISTRATEUR', false);

        $this->admin('PATCH', self::URL."/{$this->admin->cin}/desactiver")
            ->assertStatus(422)
            ->assertJsonPath('message', self::DERNIER_ADMIN);
        $this->assertTrue(Personnel::find($this->admin->cin)->actif);
    }

    public function test_un_administrateur_en_desactive_un_autre_tant_qu_il_en_reste_un(): void
    {
        $autre = $this->creerMembre('ADMINISTRATEUR');

        $this->admin('PATCH', self::URL."/{$autre->cin}/desactiver")->assertOk()->assertJsonPath('data.actif', false);

        // Il ne reste plus que l'administrateur connecté : il est protégé.
        $this->admin('PATCH', self::URL."/{$this->admin->cin}/desactiver")->assertStatus(422)->assertJsonPath('message', self::DERNIER_ADMIN);
    }

    public function test_un_administrateur_peut_se_desactiver_si_un_autre_reste_actif(): void
    {
        $autre = $this->creerMembre('ADMINISTRATEUR');

        $this->admin('PATCH', self::URL."/{$this->admin->cin}/desactiver")->assertOk()->assertJsonPath('data.actif', false);

        // Ses jetons sont révoqués ; l'autre administrateur (RG84 : mêmes droits) le réactive.
        $this->admin('GET', '/api/v1/auth/me')->assertStatus(401);
        $jetonAutre = $this->jetonPour($autre);
        $this->oublierAuth();
        $this->patchJson(self::URL."/{$this->admin->cin}/activer", [], $this->avecJeton($jetonAutre))
            ->assertOk()->assertJsonPath('data.actif', true);
    }

    public function test_activer_ou_desactiver_un_cin_inconnu_retourne_404(): void
    {
        $this->admin('PATCH', self::URL.'/ZZ999999/desactiver')->assertNotFound();
        $this->admin('PATCH', self::URL.'/ZZ999999/activer')->assertNotFound();
    }

    // ==================================================================
    // O05 — Réinitialiser un mot de passe (RG88)
    // ==================================================================

    public function test_reinitialisation_remplace_le_mot_de_passe_et_revoque_les_jetons(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $jetonMembre = $this->jetonPour($membre);
        $ancienHash = Personnel::query()->whereKey($membre->cin)->value('mot_de_passe');

        $reponse = $this->admin('PUT', self::URL."/{$membre->cin}/mot-de-passe", [
            'mot_de_passe' => self::NOUVEAU, 'mot_de_passe_confirmation' => self::NOUVEAU,
        ])->assertOk()->assertExactJson(['message' => 'Mot de passe réinitialisé.', 'data' => null]);
        $this->assertSansMotDePasse($reponse);

        $hash = Personnel::query()->whereKey($membre->cin)->value('mot_de_passe');
        $this->assertNotSame($ancienHash, $hash);
        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertTrue(Hash::check(self::NOUVEAU, $hash));
        $this->assertSame(0, $membre->tokens()->count());

        $this->oublierAuth();
        $this->getJson('/api/v1/auth/me', $this->avecJeton($jetonMembre))->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email_personnel' => $membre->email_personnel, 'mot_de_passe' => self::MOT_DE_PASSE])
            ->assertStatus(401)->assertJsonPath('message', 'Identifiants incorrects.');
        $this->postJson('/api/v1/auth/login', ['email_personnel' => $membre->email_personnel, 'mot_de_passe' => self::NOUVEAU])
            ->assertOk();
    }

    public function test_reinitialisation_d_un_compte_inactif_le_laisse_inactif(): void
    {
        $membre = $this->creerMembre('PREPARATEUR', false);

        $this->admin('PUT', self::URL."/{$membre->cin}/mot-de-passe", [
            'mot_de_passe' => self::NOUVEAU, 'mot_de_passe_confirmation' => self::NOUVEAU,
        ])->assertOk();

        $this->assertFalse(Personnel::find($membre->cin)->actif);
    }

    public static function reinitialisationsInvalides(): array
    {
        return [
            'vide' => [['mot_de_passe' => '', 'mot_de_passe_confirmation' => ''], 'Le champ nouveau mot de passe est obligatoire.'],
            'sans confirmation' => [['mot_de_passe' => 'Nouveau456'], 'La confirmation du champ nouveau mot de passe ne correspond pas.'],
            'confirmation differente' => [['mot_de_passe' => 'Nouveau456', 'mot_de_passe_confirmation' => 'Nouveau457'],
                'La confirmation du champ nouveau mot de passe ne correspond pas.'],
            'trop court' => [['mot_de_passe' => 'Ab1', 'mot_de_passe_confirmation' => 'Ab1'],
                'Le champ nouveau mot de passe doit contenir au moins 8 caractères.'],
            'sans majuscule' => [['mot_de_passe' => 'nouveau456', 'mot_de_passe_confirmation' => 'nouveau456'],
                'Le champ nouveau mot de passe doit contenir au moins une majuscule et une minuscule.'],
            'sans chiffre' => [['mot_de_passe' => 'NouveauMdp', 'mot_de_passe_confirmation' => 'NouveauMdp'],
                'Le champ nouveau mot de passe doit contenir au moins un chiffre.'],
        ];
    }

    #[DataProvider('reinitialisationsInvalides')]
    public function test_reinitialisation_invalide_retourne_422(array $donnees, string $message): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE');
        $jetonMembre = $this->jetonPour($membre);
        $ancienHash = Personnel::query()->whereKey($membre->cin)->value('mot_de_passe');

        $this->assertInvalide($this->admin('PUT', self::URL."/{$membre->cin}/mot-de-passe", $donnees), 'mot_de_passe', $message);

        $this->assertSame($ancienHash, Personnel::query()->whereKey($membre->cin)->value('mot_de_passe'));
        $this->oublierAuth();
        $this->getJson('/api/v1/auth/me', $this->avecJeton($jetonMembre))->assertOk();
    }

    // ==================================================================
    // Correction centrale des messages D1 à D3 (ApiFormRequest), tous modules
    // ==================================================================

    /** [rôle, url, corps, champ, message attendu] — seules les phrases changent, pas les règles. */
    public static function messagesCorriges(): array
    {
        $demain = now()->addDay()->toDateString();

        return [
            'D1 lot : reception future' => ['GESTIONNAIRE', '/api/v1/lots', ['date_reception' => $demain], 'date_reception',
                "Le champ date de réception doit être une date antérieure ou égale à aujourd'hui."],
            'D3 lot : peremption avant reception' => ['GESTIONNAIRE', '/api/v1/lots',
                ['date_reception' => '2026-01-10', 'date_peremption' => '2026-01-01'], 'date_peremption',
                'Le champ date de péremption doit être une date postérieure à la date de réception.'],
            'D1 commande fournisseur : date future' => ['GESTIONNAIRE', '/api/v1/commandes-fournisseurs', ['date_cmd_fourn' => $demain],
                'date_cmd_fourn', "Le champ date de commande doit être une date antérieure ou égale à aujourd'hui."],
            'D3 commande fournisseur : livraison avant commande' => ['GESTIONNAIRE', '/api/v1/commandes-fournisseurs',
                ['date_cmd_fourn' => '2026-01-10', 'date_livraison_prevue' => '2026-01-01'], 'date_livraison_prevue',
                'Le champ date de livraison prévue doit être une date postérieure ou égale à la date de commande.'],
            'D2 commande fournisseur : 3 decimales' => ['GESTIONNAIRE', '/api/v1/commandes-fournisseurs', ['montant_cmd_fourn' => 10.125],
                'montant_cmd_fourn', 'Le champ montant doit avoir au plus 2 décimales.'],
            'D2 produit : 3 decimales' => ['GESTIONNAIRE', '/api/v1/produits', ['prix_vente' => 12.345], 'prix_vente',
                'Le champ prix de vente doit avoir au plus 2 décimales.'],
            'D1 ordonnance : date future' => ['PHARMACIEN', '/api/v1/ordonnances', ['date_ordonnance' => $demain], 'date_ordonnance',
                "Le champ date de l'ordonnance doit être une date antérieure ou égale à aujourd'hui."],
        ];
    }

    #[DataProvider('messagesCorriges')]
    public function test_messages_de_date_et_de_decimales_en_francais(string $role, string $url, array $corps, string $champ, string $message): void
    {
        $jeton = $this->jetonPour($this->creerMembre($role));
        $this->oublierAuth();

        $reponse = $this->postJson($url, $corps, $this->avecJeton($jeton));

        $this->assertInvalide($reponse, $champ, $message);
        $this->assertStringNotContainsString('today', $reponse->getContent());
        $this->assertStringNotContainsString('0-2', $reponse->getContent());
    }

    public function test_reinitialisation_d_un_cin_inconnu_retourne_404(): void
    {
        $this->admin('PUT', self::URL.'/ZZ999999/mot-de-passe', [
            'mot_de_passe' => self::NOUVEAU, 'mot_de_passe_confirmation' => self::NOUVEAU,
        ])->assertNotFound();
    }
}
