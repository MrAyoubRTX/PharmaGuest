<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 01 — Authentification (O02, RG01…) : login, me, logout et les 4 roles (§7.9).
 */
class Etape01AuthentificationTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN = '/api/v1/auth/login';

    private const ME = '/api/v1/auth/me';

    private const LOGOUT = '/api/v1/auth/logout';

    // ------------------------------------------------------------------
    // POST /auth/login
    // ------------------------------------------------------------------

    public function test_connexion_reussie_retourne_un_jeton_sanctum(): void
    {
        Carbon::setTestNow('2026-12-22 10:00:00');
        $membre = $this->creerMembre('PHARMACIEN');

        $reponse = $this->postJson(self::LOGIN, [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => self::MOT_DE_PASSE,
        ]);

        $reponse->assertOk()
            ->assertJsonPath('message', 'Connexion réussie.')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.personnel.cin', $membre->cin)
            ->assertJsonPath('data.personnel.role', 'PHARMACIEN')
            ->assertJsonMissingPath('data.personnel.mot_de_passe');

        // Format Sanctum : "<id>|pharmagest_<secret>"
        $this->assertMatchesRegularExpression('/^\d+\|pharmagest_\w+$/', $reponse->json('data.token'));

        // Expiration = maintenant + 480 minutes
        $this->assertTrue(Carbon::parse($reponse->json('data.expires_at'))->equalTo(now()->addMinutes(480)));

        // Un seul jeton, rattache au cin du membre (tokenable_id VARCHAR(12))
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => $membre->getMorphClass(),
            'tokenable_id' => $membre->cin,
            'name' => 'pharmagest-api',
        ]);
    }

    public function test_la_reponse_ne_contient_aucun_mot_de_passe_ni_hash(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');

        $contenu = $this->postJson(self::LOGIN, [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertOk()->getContent();

        $this->assertStringNotContainsString('mot_de_passe', $contenu);
        $this->assertStringNotContainsString('$2y$', $contenu);
        $this->assertStringNotContainsString(self::MOT_DE_PASSE, $contenu);
    }

    public function test_mauvais_mot_de_passe_refuse_sans_creer_de_jeton(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');

        $this->postJson(self::LOGIN, [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => 'MauvaisMotDePasse1',
        ])->assertStatus(401)
            ->assertExactJson(['message' => 'Identifiants incorrects.', 'data' => null]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_email_inconnu_donne_la_meme_reponse_que_mauvais_mot_de_passe(): void
    {
        $this->postJson(self::LOGIN, [
            'email_personnel' => 'inconnu@pharmagest.test',
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertStatus(401)
            ->assertExactJson(['message' => 'Identifiants incorrects.', 'data' => null]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_champs_manquants_retournent_422_en_francais(): void
    {
        $this->postJson(self::LOGIN, [])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors.email_personnel.0', "L'adresse e-mail est obligatoire.")
            ->assertJsonPath('errors.mot_de_passe.0', 'Le mot de passe est obligatoire.');
    }

    public function test_email_mal_forme_retourne_422(): void
    {
        $this->postJson(self::LOGIN, [
            'email_personnel' => 'pas-un-email',
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertStatus(422)
            ->assertJsonPath('errors.email_personnel.0', "L'adresse e-mail n'est pas valide.")
            ->assertJsonMissingPath('errors.mot_de_passe');
    }

    public function test_les_espaces_autour_de_l_email_sont_ignores(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');

        $this->postJson(self::LOGIN, [
            'email_personnel' => '  '.$membre->email_personnel.'  ',
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertOk();
    }

    public function test_limite_de_5_tentatives_par_minute(): void
    {
        $identifiants = ['email_personnel' => 'inconnu@pharmagest.test', 'mot_de_passe' => 'x'];

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(self::LOGIN, $identifiants)->assertStatus(401);
        }

        $reponse = $this->postJson(self::LOGIN, $identifiants)
            ->assertStatus(429)
            ->assertJsonPath('data', null)
            ->assertHeader('Retry-After');

        $this->assertStringStartsWith('Trop de tentatives. Réessayez dans', $reponse->json('message'));
    }

    // ------------------------------------------------------------------
    // GET /auth/me
    // ------------------------------------------------------------------

    public function test_me_retourne_le_membre_connecte_sans_mot_de_passe(): void
    {
        $membre = $this->creerMembre('GESTIONNAIRE');
        $jeton = $this->jetonPour($membre);

        $reponse = $this->getJson(self::ME, $this->avecJeton($jeton))
            ->assertOk()
            ->assertJsonPath('message', 'Membre connecté.')
            ->assertJsonPath('data.cin', $membre->cin)
            ->assertJsonPath('data.email_personnel', $membre->email_personnel)
            ->assertJsonPath('data.role', 'GESTIONNAIRE')
            ->assertJsonPath('data.actif', true)
            ->assertJsonMissingPath('data.mot_de_passe');

        $this->assertStringNotContainsString('$2y$', $reponse->getContent());
    }

    public function test_me_renvoie_les_accents_en_utf8_non_echappe(): void
    {
        $membre = $this->creerMembre('PHARMACIEN', true, [
            'prenom_personnel' => 'Hélène',
            'ville' => 'Fès',
        ]);

        $contenu = $this->getJson(self::ME, $this->avecJeton($this->jetonPour($membre)))
            ->assertOk()
            ->assertJsonPath('data.prenom_personnel', 'Hélène')
            ->getContent();

        $this->assertStringContainsString('Hélène', $contenu);
        $this->assertStringContainsString('Fès', $contenu);
        $this->assertStringNotContainsString('\u00e9', $contenu);
    }

    public function test_me_sans_jeton_retourne_401(): void
    {
        $this->getJson(self::ME)
            ->assertStatus(401)
            ->assertExactJson([
                'message' => 'Non authentifié : jeton absent, invalide ou expiré.',
                'data' => null,
            ]);
    }

    // ------------------------------------------------------------------
    // POST /auth/logout
    // ------------------------------------------------------------------

    public function test_deconnexion_supprime_le_jeton_courant(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $jeton = $this->jetonPour($membre);
        $idJeton = (int) strtok($jeton, '|');

        $this->postJson(self::LOGOUT, [], $this->avecJeton($jeton))
            ->assertOk()
            ->assertExactJson(['message' => 'Déconnexion réussie.', 'data' => null]);

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $idJeton]);

        $this->oublierAuth();
        $this->getJson(self::ME, $this->avecJeton($jeton))->assertStatus(401);
    }

    public function test_deconnexion_ne_revoque_que_le_jeton_utilise(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');
        $jetonA = $this->jetonPour($membre);
        $jetonB = $this->jetonPour($membre);
        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->postJson(self::LOGOUT, [], $this->avecJeton($jetonA))->assertOk();
        $this->oublierAuth();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->getJson(self::ME, $this->avecJeton($jetonA))->assertStatus(401);
        $this->oublierAuth();
        $this->getJson(self::ME, $this->avecJeton($jetonB))->assertOk();
    }

    public function test_deconnexion_sans_jeton_retourne_401(): void
    {
        $this->postJson(self::LOGOUT)
            ->assertStatus(401)
            ->assertJsonPath('message', 'Non authentifié : jeton absent, invalide ou expiré.');
    }

    // ------------------------------------------------------------------
    // Les 4 roles (§7.9)
    // ------------------------------------------------------------------

    /** role => [attribut de la fiche de role (RG69), route reservee a ce role] */
    public static function roles(): array
    {
        return [
            'administrateur' => ['ADMINISTRATEUR', 'date_nomination', '/api/v1/personnel'],
            'pharmacien' => ['PHARMACIEN', 'numero_inscription_ordre', '/api/v1/clients'],
            'preparateur' => ['PREPARATEUR', 'numero_diplome', '/api/v1/preparations'],
            'gestionnaire' => ['GESTIONNAIRE', 'depot_affecte', '/api/v1/stock/faible'],
        ];
    }

    #[DataProvider('roles')]
    public function test_connexion_par_role_avec_sa_fiche(string $role, string $attributFiche, string $route): void
    {
        $membre = $this->creerMembre($role);

        $this->postJson(self::LOGIN, [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertOk()
            ->assertJsonPath('data.personnel.role', $role)
            ->assertJsonStructure(['data' => ['personnel' => ['details_role' => [$attributFiche]]]]);
    }

    #[DataProvider('roles')]
    public function test_me_retourne_le_bon_role(string $role, string $attributFiche, string $route): void
    {
        $membre = $this->creerMembre($role);

        $this->getJson(self::ME, $this->avecJeton($this->jetonPour($membre)))
            ->assertOk()
            ->assertJsonPath('data.cin', $membre->cin)
            ->assertJsonPath('data.role', $role);
    }

    #[DataProvider('roles')]
    public function test_le_jeton_ouvre_une_route_reservee_au_role(string $role, string $attributFiche, string $route): void
    {
        $membre = $this->creerMembre($role);

        $this->getJson($route, $this->avecJeton($this->jetonPour($membre)))->assertOk();
    }
}
