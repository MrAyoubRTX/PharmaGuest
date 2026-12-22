<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Etape 03 — Acces par role : 403 par role (§7.9), 401 sans jeton, 404/405, en-tetes de securite.
 */
class Etape03AccesParRoleTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['ADMINISTRATEUR', 'PHARMACIEN', 'PREPARATEUR', 'GESTIONNAIRE'];

    /** [methode, url, roles autorises] — extrait de routes/api.php */
    private const ROUTES = [
        ['GET', '/api/v1/personnel', ['ADMINISTRATEUR']],
        ['GET', '/api/v1/systeme', ['ADMINISTRATEUR']],
        ['GET', '/api/v1/stock/faible', ['GESTIONNAIRE']],
        ['GET', '/api/v1/clients', ['PHARMACIEN']],
        ['POST', '/api/v1/commandes', ['PHARMACIEN']],
        ['GET', '/api/v1/preparations', ['PREPARATEUR']],
        ['GET', '/api/v1/commandes', ['ADMINISTRATEUR', 'PHARMACIEN', 'PREPARATEUR']],
    ];

    /** Chaque couple (route, role non autorise). */
    public static function accesInterdits(): array
    {
        $cas = [];

        foreach (self::ROUTES as [$methode, $url, $autorises]) {
            foreach (array_diff(self::ROLES, $autorises) as $role) {
                $cas["{$role} sur {$methode} {$url}"] = [$methode, $url, $role, $autorises];
            }
        }

        return $cas;
    }

    #[DataProvider('accesInterdits')]
    public function test_role_non_autorise_recoit_403(string $methode, string $url, string $role, array $autorises): void
    {
        $jeton = $this->jetonPour($this->creerMembre($role));

        $this->json($methode, $url, [], $this->avecJeton($jeton))
            ->assertStatus(403)
            ->assertExactJson([
                'message' => 'Accès refusé : cette action est réservée au rôle '.implode(' ou ', $autorises).'.',
                'data' => null,
            ]);
    }

    public function test_un_refus_403_ne_cree_ni_ne_modifie_rien(): void
    {
        $jeton = $this->jetonPour($this->creerMembre('PREPARATEUR'));

        $this->postJson('/api/v1/commandes', ['id_client' => 1], $this->avecJeton($jeton))->assertStatus(403);

        $this->assertDatabaseCount('commande', 0);
    }

    public static function routesProtegees(): array
    {
        return array_combine(
            array_map(fn ($r) => "{$r[0]} {$r[1]}", self::ROUTES),
            array_map(fn ($r) => [$r[0], $r[1]], self::ROUTES),
        );
    }

    #[DataProvider('routesProtegees')]
    public function test_route_protegee_sans_jeton_recoit_401(string $methode, string $url): void
    {
        $this->json($methode, $url)
            ->assertStatus(401)
            ->assertJsonPath('message', 'Non authentifié : jeton absent, invalide ou expiré.');
    }

    public function test_401_en_json_meme_sans_en_tete_accept(): void
    {
        // Non-regression : redirectGuestsTo(null) evite l'erreur 500 "Route [login] not defined"
        $this->get('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', 'Non authentifié : jeton absent, invalide ou expiré.');
    }

    public function test_route_inconnue_retourne_404(): void
    {
        $this->getJson('/api/v1/route-inexistante')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Ressource introuvable.');
    }

    public function test_mauvaise_methode_http_retourne_405(): void
    {
        $this->getJson('/api/v1/auth/login')
            ->assertStatus(405)
            ->assertJsonPath('message', 'Méthode HTTP non autorisée pour cette adresse.');
    }

    public function test_en_tetes_de_securite_presents_sur_401_et_403(): void
    {
        $jeton = $this->jetonPour($this->creerMembre('PREPARATEUR'));

        $reponses = [
            '401' => $this->getJson('/api/v1/auth/me'),
            '403' => $this->getJson('/api/v1/personnel', $this->avecJeton($jeton)),
        ];

        foreach ($reponses as $statut => $reponse) {
            $reponse->assertStatus((int) $statut)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'no-referrer');

            $this->assertStringContainsString('no-store', $reponse->headers->get('Cache-Control'));
        }
    }
}
