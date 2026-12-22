<?php

namespace Tests;

use App\Models\Personnel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\CreeDonnees;

abstract class TestCase extends BaseTestCase
{
    use CreeDonnees;

    /** Seule base autorisee pour les tests (jamais "pharmagest"). */
    public const BASE_DE_TEST = 'pharmagest_test';

    /**
     * migrate:fresh supprime aussi la vue v_stock_faible (sinon la migration 000019
     * echoue au 2e lancement : Laravel ne supprime que les tables).
     */
    protected bool $dropViews = true;

    /**
     * Garde-fou execute AVANT tout trait de base de donnees (RefreshDatabase, DatabaseMigrations...).
     *
     * Place ici et non dans beforeRefreshingDatabase() : RefreshDatabase declare sa propre
     * beforeRefreshingDatabase() vide, et une methode de trait masque celle de la classe parente.
     */
    protected function setUpTraits()
    {
        $this->verifierBaseDeTest();

        return parent::setUpTraits();
    }

    /**
     * Verifie la configuration puis la base reellement connectee.
     */
    protected function verifierBaseDeTest(): void
    {
        $connexion = config('database.default');
        $base = config("database.connections.{$connexion}.database");

        if (! in_array($connexion, ['mysql', 'mariadb'], true) || $base !== self::BASE_DE_TEST) {
            throw new RuntimeException(
                "Garde-fou : tests interdits sur [{$connexion}:{$base}]. Base attendue : ".self::BASE_DE_TEST.
                ' (verifier .env.testing et phpunit.xml, puis lancer php artisan config:clear).'
            );
        }

        $reelle = DB::connection($connexion)->selectOne('SELECT DATABASE() AS nom')->nom;

        if ($reelle !== self::BASE_DE_TEST) {
            throw new RuntimeException("Garde-fou : connexion reelle sur [{$reelle}], migration annulee.");
        }
    }

    /**
     * Connecte un membre via l'API et retourne son jeton en clair.
     */
    protected function jetonPour(Personnel $membre): string
    {
        $jeton = $this->postJson('/api/v1/auth/login', [
            'email_personnel' => $membre->email_personnel,
            'mot_de_passe' => self::MOT_DE_PASSE,
        ])->assertOk()->json('data.token');

        $this->oublierAuth();

        return $jeton;
    }

    /**
     * Vide l'utilisateur memorise par les guards entre deux requetes d'un meme test
     * (sinon un appel apres logout reutiliserait l'utilisateur deja resolu).
     */
    protected function oublierAuth(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /** En-tetes d'une requete authentifiee. */
    protected function avecJeton(string $jeton): array
    {
        return ['Authorization' => 'Bearer '.$jeton, 'Accept' => 'application/json'];
    }
}
