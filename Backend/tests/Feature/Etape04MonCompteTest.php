<?php

namespace Tests\Feature;

use App\Models\Personnel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 04 — Mon compte : consulter et modifier son compte (O03 : RG85, RG87),
 * changer son mot de passe (O04 : RG86).
 */
class Etape04MonCompteTest extends TestCase
{
    use RefreshDatabase;

    private const COMPTE = '/api/v1/mon-compte';

    private const MOT_DE_PASSE_URL = '/api/v1/mon-compte/mot-de-passe';

    private const NOUVEAU = 'Nouveau456';

    /** Aucune reponse ne doit contenir le mot de passe, son hash ou le mot de passe en clair. */
    private function assertSansMotDePasse(TestResponse $reponse): void
    {
        $contenu = $reponse->getContent();

        $this->assertStringNotContainsString('"mot_de_passe"', $contenu);
        $this->assertStringNotContainsString('$2y$', $contenu);
        $this->assertStringNotContainsString(self::MOT_DE_PASSE, $contenu);
        $this->assertStringNotContainsString(self::NOUVEAU, $contenu);
    }

    private function hashEnBase(Personnel $membre): string
    {
        return Personnel::query()->whereKey($membre->cin)->value('mot_de_passe');
    }

    // ==================================================================
    // Consulter son compte (RG85, §7.9 : les 4 roles)
    // ==================================================================

    public static function roles(): array
    {
        return [
            'administrateur' => ['ADMINISTRATEUR'],
            'pharmacien' => ['PHARMACIEN'],
            'preparateur' => ['PREPARATEUR'],
            'gestionnaire' => ['GESTIONNAIRE'],
        ];
    }

    #[DataProvider('roles')]
    public function test_chaque_role_consulte_son_propre_compte(string $role): void
    {
        $membre = $this->creerMembre($role);
        $this->creerMembre('PHARMACIEN'); // un autre membre, qui ne doit pas apparaitre

        $reponse = $this->getJson(self::COMPTE, $this->avecJeton($this->jetonPour($membre)))
            ->assertOk()
            ->assertJsonPath('message', 'Mon compte.')
            ->assertJsonPath('data.cin', $membre->cin)
            ->assertJsonPath('data.email_personnel', $membre->email_personnel)
            ->assertJsonPath('data.role', $role)
            ->assertJsonMissingPath('data.mot_de_passe');

        $this->assertSansMotDePasse($reponse);
    }

    public function test_consultation_sans_jeton_retourne_401(): void
    {
        $this->getJson(self::COMPTE)
            ->assertStatus(401)
            ->assertJsonPath('message', 'Non authentifié : jeton absent, invalide ou expiré.');
    }

    public function test_consultation_avec_compte_desactive_retourne_403(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $jeton = $this->jetonPour($membre);
        $membre->update(['actif' => false]);

        $this->getJson(self::COMPTE, $this->avecJeton($jeton))
            ->assertStatus(403)
            ->assertExactJson(['message' => 'Ce compte est désactivé. Contactez un administrateur.', 'data' => null]);
    }

    // ==================================================================
    // O03 — Modifier son compte (RG85, RG87)
    // ==================================================================

    public function test_modification_des_quatre_champs_autorises(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');

        $reponse = $this->putJson(self::COMPTE, [
            'email_personnel' => 'nouvel.email@pharmagest.test',
            'tel_personnel' => '0611223344',
            'adresse_personnel' => 'Rue Ibn Sīnā, n°5, Fès',
            'date_naissance' => '1985-06-15',
        ], $this->avecJeton($this->jetonPour($membre)))
            ->assertOk()
            ->assertJsonPath('message', 'Compte mis à jour.')
            ->assertJsonPath('data.email_personnel', 'nouvel.email@pharmagest.test')
            ->assertJsonPath('data.tel_personnel', '0611223344')
            ->assertJsonPath('data.adresse_personnel', 'Rue Ibn Sīnā, n°5, Fès')
            // RG87 : role et statut inchanges
            ->assertJsonPath('data.role', 'PHARMACIEN')
            ->assertJsonPath('data.actif', true);

        $this->assertSansMotDePasse($reponse);
        $this->assertDatabaseHas('personnel', [
            'cin' => $membre->cin,
            'email_personnel' => 'nouvel.email@pharmagest.test',
            'tel_personnel' => '0611223344',
            'adresse_personnel' => 'Rue Ibn Sīnā, n°5, Fès',
            'date_naissance' => '1985-06-15',
            'role' => 'PHARMACIEN',
            'actif' => true,
        ]);
    }

    public function test_modification_partielle_conserve_les_autres_champs(): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE', true, ['adresse_personnel' => 'Ancienne adresse']);

        $this->putJson(self::COMPTE, ['tel_personnel' => '0699999999'], $this->avecJeton($this->jetonPour($membre)))
            ->assertOk();

        $this->assertDatabaseHas('personnel', [
            'cin' => $membre->cin,
            'tel_personnel' => '0699999999',
            'email_personnel' => $membre->email_personnel,
            'adresse_personnel' => 'Ancienne adresse',
            'date_naissance' => '1990-01-01',
        ]);
    }

    public function test_l_adresse_peut_etre_videe(): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE', true, ['adresse_personnel' => 'Ancienne adresse']);

        $this->putJson(self::COMPTE, ['adresse_personnel' => null], $this->avecJeton($this->jetonPour($membre)))
            ->assertOk()
            ->assertJsonPath('data.adresse_personnel', null);

        $this->assertDatabaseHas('personnel', ['cin' => $membre->cin, 'adresse_personnel' => null]);
    }

    public function test_renvoyer_son_propre_email_est_accepte(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');

        $this->putJson(self::COMPTE, ['email_personnel' => $membre->email_personnel], $this->avecJeton($this->jetonPour($membre)))
            ->assertOk();
    }

    public function test_seul_le_compte_connecte_est_modifie(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $autre = $this->creerMembre('PREPARATEUR');
        $avant = Personnel::find($autre->cin)->getAttributes();

        $this->putJson(self::COMPTE, ['tel_personnel' => '0655555555'], $this->avecJeton($this->jetonPour($membre)))
            ->assertOk();

        $this->assertSame($avant, Personnel::find($autre->cin)->getAttributes());
    }

    /** [donnees envoyees, champ en erreur, message attendu (null = present suffit)] */
    public static function donneesInvalides(): array
    {
        return [
            'email invalide' => [['email_personnel' => 'pas-un-email'], 'email_personnel', 'Le champ e-mail doit être une adresse e-mail valide.'],
            'email trop long' => [['email_personnel' => str_repeat('a', 93).'@test.ma'],'email_personnel', 'Le champ e-mail ne doit pas dépasser 100 caractères.'],
            'email vide' => [['email_personnel' => ''], 'email_personnel', 'Le champ e-mail est obligatoire.'],
            'telephone trop long' => [['tel_personnel' => str_repeat('0', 21)], 'tel_personnel', 'Le champ téléphone ne doit pas dépasser 20 caractères.'],
            'telephone vide' => [['tel_personnel' => ''], 'tel_personnel', 'Le champ téléphone est obligatoire.'],
            'date de naissance invalide' => [['date_naissance' => '31-31-2000'], 'date_naissance', 'Le champ date de naissance doit être une date valide.'],
            'date de naissance aujourd hui' => [['date_naissance' => 'AUJOURDHUI'], 'date_naissance', "La date de naissance doit être antérieure à aujourd'hui."],
            'date de naissance future' => [['date_naissance' => '2099-01-01'], 'date_naissance', "La date de naissance doit être antérieure à aujourd'hui."],
        ];
    }

    #[DataProvider('donneesInvalides')]
    public function test_donnees_invalides_retournent_422(array $donnees, string $champ, ?string $message): void
    {
        if (($donnees['date_naissance'] ?? null) === 'AUJOURDHUI') {
            $donnees['date_naissance'] = now()->toDateString();
        }

        $membre = $this->creerMembre('PHARMACIEN');
        $avant = Personnel::find($membre->cin)->getAttributes();

        $reponse = $this->putJson(self::COMPTE, $donnees, $this->avecJeton($this->jetonPour($membre)))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath('data', null)
            ->assertJsonValidationErrors([$champ]);

        if ($message !== null) {
            $reponse->assertJsonPath("errors.{$champ}.0", $message);
        }

        $this->assertSame($avant, Personnel::find($membre->cin)->getAttributes());
    }

    public function test_email_deja_utilise_par_un_autre_membre_retourne_422(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $autre = $this->creerMembre('PREPARATEUR');

        $this->putJson(self::COMPTE, ['email_personnel' => $autre->email_personnel], $this->avecJeton($this->jetonPour($membre)))
            ->assertStatus(422)
            ->assertJsonPath('errors.email_personnel.0', 'Cette valeur de e-mail est déjà utilisée.');

        $this->assertDatabaseHas('personnel', ['cin' => $membre->cin, 'email_personnel' => $membre->email_personnel]);
    }

    /** [champ interdit, valeur, libelle francais] — RG87 et champs hors RG85 */
    public static function champsInterdits(): array
    {
        return [
            'role (RG87)' => ['role', 'ADMINISTRATEUR', 'rôle'],
            'statut (RG87)' => ['actif', false, 'statut'],
            'mot de passe (O04)' => ['mot_de_passe', 'Piratage123', 'mot de passe'],
            'cin' => ['cin', 'X999999', 'CIN'],
            'nom' => ['nom_personnel', 'Autre', 'nom'],
            'prenom' => ['prenom_personnel', 'Autre', 'prénom'],
            'ville' => ['ville', 'Rabat', 'ville'],
            'photo' => ['photo', 'photo.jpg', 'photo'],
            'date de creation' => ['date_creation', '2020-01-01 00:00:00', 'date de création'],
        ];
    }

    #[DataProvider('champsInterdits')]
    public function test_champ_interdit_retourne_422_sans_rien_modifier(string $champ, mixed $valeur, string $libelle): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $avant = Personnel::find($membre->cin)->getAttributes();

        // Le champ interdit est accompagne d'un champ autorise : rien ne doit etre enregistre
        $this->putJson(self::COMPTE, [$champ => $valeur, 'tel_personnel' => '0677777777'], $this->avecJeton($this->jetonPour($membre)))
            ->assertStatus(422)
            ->assertJsonPath("errors.{$champ}.0", "Le champ {$libelle} ne peut pas être modifié ici.")
            ->assertJsonMissingValidationErrors(['tel_personnel']);

        $this->assertSame($avant, Personnel::find($membre->cin)->getAttributes());
    }

    /**
     * Un champ interdit envoye VIDE ne doit pas non plus passer : avec la regle « prohibited »,
     * "" ou null etaient acceptes puis enregistres (photo effacee, ou erreur SQL 500 sur NOT NULL).
     */
    public static function champsInterditsVides(): array
    {
        return [
            'mot de passe vide' => ['mot_de_passe', '', 'mot de passe'],
            'mot de passe null' => ['mot_de_passe', null, 'mot de passe'],
            'role null' => ['role', null, 'rôle'],
            'statut null' => ['actif', null, 'statut'],
            'cin vide' => ['cin', '', 'CIN'],
            'nom null' => ['nom_personnel', null, 'nom'],
            'photo null (colonne nullable)' => ['photo', null, 'photo'],
            'date de creation null' => ['date_creation', null, 'date de création'],
        ];
    }

    #[DataProvider('champsInterditsVides')]
    public function test_champ_interdit_vide_retourne_422_sans_rien_modifier(string $champ, mixed $valeur, string $libelle): void
    {
        $membre = $this->creerMembre('PHARMACIEN', true, ['photo' => 'profil.jpg']);
        $avant = Personnel::find($membre->cin)->getAttributes();

        $this->putJson(self::COMPTE, [$champ => $valeur], $this->avecJeton($this->jetonPour($membre)))
            ->assertStatus(422)
            ->assertJsonPath("errors.{$champ}.0", "Le champ {$libelle} ne peut pas être modifié ici.");

        $this->assertSame($avant, Personnel::find($membre->cin)->getAttributes());
    }

    public function test_modification_sans_jeton_retourne_401(): void
    {
        $this->putJson(self::COMPTE, ['tel_personnel' => '0600000001'])->assertStatus(401);
    }

    // ==================================================================
    // O04 — Changer son mot de passe (RG86)
    // ==================================================================

    private function changer(string $jeton, array $donnees = []): TestResponse
    {
        return $this->putJson(self::MOT_DE_PASSE_URL, array_merge([
            'ancien_mot_de_passe' => self::MOT_DE_PASSE,
            'nouveau_mot_de_passe' => self::NOUVEAU,
            'nouveau_mot_de_passe_confirmation' => self::NOUVEAU,
        ], $donnees), $this->avecJeton($jeton));
    }

    public function test_changement_de_mot_de_passe_reussi(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');

        $reponse = $this->changer($this->jetonPour($membre))
            ->assertOk()
            ->assertExactJson(['message' => 'Mot de passe modifié.', 'data' => null]);
        $this->assertSansMotDePasse($reponse);
        $this->oublierAuth();

        // Stocke sous forme de hash bcrypt, jamais en clair
        $hash = $this->hashEnBase($membre);
        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertTrue(Hash::check(self::NOUVEAU, $hash));

        // L'ancien mot de passe ne fonctionne plus, le nouveau oui
        $this->postJson('/api/v1/auth/login', ['email_personnel' => $membre->email_personnel, 'mot_de_passe' => self::MOT_DE_PASSE])
            ->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email_personnel' => $membre->email_personnel, 'mot_de_passe' => self::NOUVEAU])
            ->assertOk();
    }

    public function test_le_jeton_courant_reste_valide_et_les_autres_sont_revoques(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $autreMembre = $this->creerMembre('PREPARATEUR');
        $courant = $this->jetonPour($membre);
        $autre1 = $this->jetonPour($membre);
        $autre2 = $this->jetonPour($membre);
        $jetonAutreMembre = $this->jetonPour($autreMembre);

        $this->changer($courant)->assertOk();

        // En base : seul le jeton courant du membre subsiste ; l'autre membre n'est pas touche
        $this->assertSame([(int) strtok($courant, '|')], $membre->tokens()->pluck('id')->all());
        $this->assertSame(1, $autreMembre->tokens()->count());

        $this->oublierAuth();
        $this->getJson(self::COMPTE, $this->avecJeton($courant))->assertOk();

        foreach ([$autre1, $autre2] as $revoque) {
            $this->oublierAuth();
            $this->getJson(self::COMPTE, $this->avecJeton($revoque))->assertStatus(401);
        }

        $this->oublierAuth();
        $this->getJson(self::COMPTE, $this->avecJeton($jetonAutreMembre))->assertOk();
    }

    /** [donnees remplacees, champ en erreur, message attendu (null = present suffit)] */
    public static function motsDePasseInvalides(): array
    {
        return [
            'ancien incorrect' => [['ancien_mot_de_passe' => 'Faux12345'], 'ancien_mot_de_passe', "L'ancien mot de passe est incorrect."],
            'confirmation differente' => [['nouveau_mot_de_passe_confirmation' => 'Autre4567'], 'nouveau_mot_de_passe', 'La confirmation du champ nouveau mot de passe ne correspond pas.'],
            'identique a l ancien' => [['nouveau_mot_de_passe' => self::MOT_DE_PASSE, 'nouveau_mot_de_passe_confirmation' => self::MOT_DE_PASSE], 'nouveau_mot_de_passe', 'Le champ nouveau mot de passe doit être différent de ancien mot de passe.'],
            'moins de 8 caracteres' => [['nouveau_mot_de_passe' => 'Ab1', 'nouveau_mot_de_passe_confirmation' => 'Ab1'], 'nouveau_mot_de_passe', 'Le champ nouveau mot de passe doit contenir au moins 8 caractères.'],
            'sans majuscule' => [['nouveau_mot_de_passe' => 'nouveau456', 'nouveau_mot_de_passe_confirmation' => 'nouveau456'], 'nouveau_mot_de_passe', 'Le champ nouveau mot de passe doit contenir au moins une majuscule et une minuscule.'],
            'sans chiffre' => [['nouveau_mot_de_passe' => 'NouveauMdp', 'nouveau_mot_de_passe_confirmation' => 'NouveauMdp'], 'nouveau_mot_de_passe', 'Le champ nouveau mot de passe doit contenir au moins un chiffre.'],
            'ancien manquant' => [['ancien_mot_de_passe' => null], 'ancien_mot_de_passe', 'Le champ ancien mot de passe est obligatoire.'],
            'nouveau manquant' => [['nouveau_mot_de_passe' => null], 'nouveau_mot_de_passe', 'Le champ nouveau mot de passe est obligatoire.'],
        ];
    }

    #[DataProvider('motsDePasseInvalides')]
    public function test_mot_de_passe_invalide_retourne_422_sans_changement(array $donnees, string $champ, ?string $message): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE');
        $jeton = $this->jetonPour($membre);
        $this->jetonPour($membre); // un 2e jeton, qui ne doit pas etre revoque en cas d'echec
        $hashAvant = $this->hashEnBase($membre);

        $reponse = $this->changer($jeton, $donnees)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonValidationErrors([$champ]);

        if ($message !== null) {
            $reponse->assertJsonPath("errors.{$champ}.0", $message);
        }

        $this->assertSansMotDePasse($reponse);
        $this->assertSame($hashAvant, $this->hashEnBase($membre));
        $this->assertSame(2, $membre->tokens()->count());
    }

    public function test_changement_de_mot_de_passe_sans_jeton_retourne_401(): void
    {
        $this->putJson(self::MOT_DE_PASSE_URL, [
            'ancien_mot_de_passe' => self::MOT_DE_PASSE,
            'nouveau_mot_de_passe' => self::NOUVEAU,
            'nouveau_mot_de_passe_confirmation' => self::NOUVEAU,
        ])->assertStatus(401);
    }
}
