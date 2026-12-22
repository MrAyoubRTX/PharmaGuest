<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Etape 02 — Jetons et comptes inactifs : expiration (480 min, expires_at), revocation,
 * refus des comptes desactives a la connexion et sur les jetons deja emis (RG06, compte.actif).
 */
class Etape02JetonsEtComptesInactifsTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Expiration et revocation des jetons Sanctum
    // ------------------------------------------------------------------

    private const ME = '/api/v1/auth/me';

    public function test_jeton_valide_jusqu_a_480_minutes(): void
    {
        $jeton = $this->jetonPour($this->creerMembre('PHARMACIEN'));

        $this->travel(479)->minutes();

        $this->getJson(self::ME, $this->avecJeton($jeton))->assertOk();
    }

    public function test_jeton_expire_apres_480_minutes(): void
    {
        $jeton = $this->jetonPour($this->creerMembre('PHARMACIEN'));

        $this->travel(481)->minutes();

        $this->getJson(self::ME, $this->avecJeton($jeton))
            ->assertStatus(401)
            ->assertJsonPath('message', 'Non authentifié : jeton absent, invalide ou expiré.');
    }

    public function test_jeton_sans_expires_at_expire_quand_meme_apres_480_minutes(): void
    {
        // Seul le critere sanctum.expiration (created_at + 480 min) s'applique ici
        $membre = $this->creerMembre('PHARMACIEN');
        $jeton = $membre->createToken('pharmagest-api')->plainTextToken;
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $membre->cin, 'expires_at' => null]);

        $this->travel(479)->minutes();
        $this->getJson(self::ME, $this->avecJeton($jeton))->assertOk();
        $this->oublierAuth();

        $this->travel(2)->minutes();
        $this->getJson(self::ME, $this->avecJeton($jeton))->assertStatus(401);
    }

    public function test_jeton_refuse_des_que_expires_at_est_depasse(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $jeton = $membre->createToken('pharmagest-api', ['*'], now()->addMinutes(10))->plainTextToken;

        $this->getJson(self::ME, $this->avecJeton($jeton))->assertOk();
        $this->oublierAuth();

        // 11 minutes : bien avant les 480 minutes, mais expires_at est passe
        $this->travel(11)->minutes();

        $this->getJson(self::ME, $this->avecJeton($jeton))->assertStatus(401);
    }

    public function test_bon_identifiant_mais_secret_faux_refuse(): void
    {
        $jeton = $this->jetonPour($this->creerMembre('PHARMACIEN'));
        $id = strtok($jeton, '|');

        $this->getJson(self::ME, $this->avecJeton($id.'|pharmagest_'.str_repeat('x', 40)))
            ->assertStatus(401);
    }

    public function test_jeton_mal_forme_refuse(): void
    {
        $this->creerMembre('PHARMACIEN');

        foreach (['abc', '|', 'pharmagest_secret', 'abc|pharmagest_secret'] as $faux) {
            $this->oublierAuth();
            $this->getJson(self::ME, $this->avecJeton($faux))->assertStatus(401);
        }
    }

    public function test_jeton_supprime_en_base_refuse(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $jeton = $this->jetonPour($membre);

        $membre->tokens()->delete();

        $this->getJson(self::ME, $this->avecJeton($jeton))->assertStatus(401);
    }

    public function test_reinitialisation_du_mot_de_passe_revoque_les_jetons(): void
    {
        $admin = $this->creerMembre('ADMINISTRATEUR');
        $jetonAdmin = $this->jetonPour($admin);
        $membre = $this->creerMembre('PHARMACIEN');
        $jeton = $this->jetonPour($membre);

        $this->putJson("/api/v1/personnel/{$membre->cin}/mot-de-passe", [
            'mot_de_passe' => 'Nouveau123',
            'mot_de_passe_confirmation' => 'Nouveau123',
        ], $this->avecJeton($jetonAdmin))
            ->assertOk()
            ->assertJsonPath('message', 'Mot de passe réinitialisé.');
        $this->oublierAuth();

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $membre->cin]);
        $this->getJson(self::ME, $this->avecJeton($jeton))->assertStatus(401);

        // L'ancien mot de passe ne marche plus, le nouveau oui
        $this->postJson('/api/v1/auth/login', [
            'email_personnel' => $membre->email_personnel, 'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertStatus(401);
        $this->postJson('/api/v1/auth/login', [
            'email_personnel' => $membre->email_personnel, 'mot_de_passe' => 'Nouveau123',
        ])->assertOk();
    }

    public function test_les_jetons_sont_rattaches_a_personnel_et_jamais_a_users(): void
    {
        $this->jetonPour($this->creerMembre('PHARMACIEN'));

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_type' => (new Personnel)->getMorphClass()]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_type' => (new User)->getMorphClass()]);
    }

    // ------------------------------------------------------------------
    // Comptes inactifs (middleware compte.actif)
    // ------------------------------------------------------------------

    private const MESSAGE = 'Ce compte est désactivé. Contactez un administrateur.';

    public function test_connexion_refusee_pour_un_compte_inactif(): void
    {
        $membre = $this->creerMembre('PHARMACIEN', false);

        $this->postJson('/api/v1/auth/login', [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertStatus(403)
            ->assertExactJson(['message' => self::MESSAGE, 'data' => null]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_compte_inactif_avec_mauvais_mot_de_passe_ne_revele_pas_son_etat(): void
    {
        $membre = $this->creerMembre('PHARMACIEN', false);

        $this->postJson('/api/v1/auth/login', [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => 'MauvaisMotDePasse1',
        ])->assertStatus(401)
            ->assertJsonPath('message', 'Identifiants incorrects.');
    }

    public function test_jeton_refuse_et_supprime_si_le_compte_est_desactive_apres_connexion(): void
    {
        $membre = $this->creerMembre('PHARMACIEN');
        $jeton = $this->jetonPour($membre);

        // Desactivation directe en base (hors API) : le jeton existe encore
        $membre->update(['actif' => false]);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->getJson('/api/v1/auth/me', $this->avecJeton($jeton))
            ->assertStatus(403)
            ->assertExactJson(['message' => self::MESSAGE, 'data' => null]);

        // compte.actif a supprime le jeton presente
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_desactivation_par_l_administrateur_revoque_tous_les_jetons(): void
    {
        $admin = $this->creerMembre('ADMINISTRATEUR');
        $jetonAdmin = $this->jetonPour($admin);
        $membre = $this->creerMembre('PREPARATEUR');
        $jeton1 = $this->jetonPour($membre);
        $jeton2 = $this->jetonPour($membre);

        $this->patchJson("/api/v1/personnel/{$membre->cin}/desactiver", [], $this->avecJeton($jetonAdmin))
            ->assertOk()
            ->assertJsonPath('message', 'Compte désactivé.')
            ->assertJsonPath('data.actif', false);

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $membre->cin]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $admin->cin]);

        foreach ([$jeton1, $jeton2] as $jeton) {
            $this->oublierAuth();
            $this->getJson('/api/v1/auth/me', $this->avecJeton($jeton))->assertStatus(401);
        }
    }

    public function test_un_compte_reactive_peut_se_reconnecter(): void
    {
        $admin = $this->creerMembre('ADMINISTRATEUR');
        $jetonAdmin = $this->jetonPour($admin);
        $membre = $this->creerMembre('GESTIONNAIRE', false);

        $this->patchJson("/api/v1/personnel/{$membre->cin}/activer", [], $this->avecJeton($jetonAdmin))
            ->assertOk()
            ->assertJsonPath('message', 'Compte activé.')
            ->assertJsonPath('data.actif', true);
        $this->oublierAuth();

        $this->getJson('/api/v1/auth/me', $this->avecJeton($this->jetonPour($membre)))
            ->assertOk()
            ->assertJsonPath('data.cin', $membre->cin);
    }
}
