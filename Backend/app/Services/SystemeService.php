<?php

namespace App\Services;

use App\Models\Personnel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Informations du système pour l'administrateur (RG65, RG67, §7.9).
 *
 * Lecture seule. Ne renvoie aucune donnée sensible (clé de l'application, accès à la base,
 * jetons, mots de passe) ni aucune donnée des domaines fermés à l'administrateur par le §7.9
 * (catalogue, stock, clients, ordonnances, factures).
 */
class SystemeService
{
    /** Nombre de déclencheurs du schéma (cahier des charges §7.11). */
    public const DECLENCHEURS_ATTENDUS = 25;

    private const ROLES = ['ADMINISTRATEUR', 'PHARMACIEN', 'PREPARATEUR', 'GESTIONNAIRE'];

    private const STATUTS_COMMANDE = ['EN_ATTENTE', 'VALIDEE', 'PREPAREE', 'REMISE', 'ANNULEE'];

    /**
     * Sessions Sanctum encore valides, selon les mêmes critères que Laravel\Sanctum\Guard :
     * créées depuis moins de sanctum.expiration minutes, expires_at vide ou non dépassé,
     * et propriétaire existant ; ici en plus actif, sinon le middleware compte.actif refuse le jeton.
     *
     * @return Builder<PersonalAccessToken>
     */
    public function sessionsValides(): Builder
    {
        $expiration = (int) config('sanctum.expiration');

        return PersonalAccessToken::query()
            ->where('tokenable_type', (new Personnel)->getMorphClass())
            ->whereIn('tokenable_id', Personnel::query()->where('actif', true)->select('cin'))
            ->when($expiration > 0, fn ($q) => $q->where('created_at', '>', now()->subMinutes($expiration)))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
    }

    /** GET /systeme — application, base de données, sécurité. */
    public function informations(): array
    {
        $migrator = app('migrator');
        $fichiers = array_keys($migrator->getMigrationFiles(database_path('migrations')));
        $executees = $migrator->getRepository()->getRan();

        $versionServeur = (string) DB::scalar('SELECT VERSION()');
        preg_match('/^[\d.]+/', $versionServeur, $version);

        return [
            'application' => [
                'nom' => config('app.name'),
                'environnement' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'fuseau_horaire' => config('app.timezone'),
                'langue' => app()->getLocale(),
                'version_laravel' => app()->version(),
                'version_php' => PHP_VERSION,
            ],
            'base_de_donnees' => [
                'serveur' => str_contains($versionServeur, 'MariaDB') ? 'MariaDB' : 'MySQL',
                'version' => $version[0] ?? null,
                'migrations' => [
                    'executees' => count(array_intersect($fichiers, $executees)),
                    'en_attente' => count(array_diff($fichiers, $executees)),
                ],
                'declencheurs' => [
                    'presents' => (int) DB::scalar('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()'),
                    'attendus' => self::DECLENCHEURS_ATTENDUS,
                ],
                'contraintes_check' => (int) DB::scalar('SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()'),
                'vue_stock_faible' => (bool) DB::scalar(
                    "SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'v_stock_faible'"
                ),
            ],
            'securite' => [
                'duree_jetons_minutes' => (int) config('sanctum.expiration'),
                'sessions_valides' => $this->sessionsValides()->count(),
            ],
        ];
    }

    /** GET /systeme/comptes — membres par rôle et par statut (RG05, RG06, RG83). */
    public function comptes(): array
    {
        $lignes = DB::table('personnel')
            ->select('role', 'actif', DB::raw('COUNT(*) AS n'))
            ->groupBy('role', 'actif')
            ->get();

        $parRole = [];
        foreach (self::ROLES as $role) {
            $actifs = (int) $lignes->where('role', $role)->where('actif', 1)->sum('n');
            $inactifs = (int) $lignes->where('role', $role)->where('actif', 0)->sum('n');
            $parRole[$role] = ['total' => $actifs + $inactifs, 'actifs' => $actifs, 'inactifs' => $inactifs];
        }

        return [
            'par_role' => $parRole,
            'total' => array_sum(array_column($parRole, 'total')),
            'actifs' => array_sum(array_column($parRole, 'actifs')),
            'inactifs' => array_sum(array_column($parRole, 'inactifs')),
            'administrateurs_actifs' => $parRole['ADMINISTRATEUR']['actifs'],
            'sessions_valides' => $this->sessionsValides()->count(),
        ];
    }

    /**
     * GET /systeme/sessions — sessions valides avec leur échéance réelle :
     * la plus proche entre expires_at et created_at + sanctum.expiration.
     */
    public function listeSessions(int $parPage): LengthAwarePaginator
    {
        $expiration = (int) config('sanctum.expiration');

        $echeance = $expiration > 0
            ? DB::raw("LEAST(COALESCE(expires_at, created_at + INTERVAL {$expiration} MINUTE), created_at + INTERVAL {$expiration} MINUTE) AS expire_le")
            : DB::raw('expires_at AS expire_le');

        return $this->sessionsValides()
            ->select('personal_access_tokens.*', $echeance)
            ->with('tokenable')
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->paginate($parPage);
    }

    /** GET /systeme/commandes — nombre de commandes par statut, au total et aujourd'hui (§7.9 : consultation). */
    public function commandes(): array
    {
        $aujourdhui = now()->toDateString();

        $lignes = DB::table('commande')
            ->select('statut_commande', DB::raw('COUNT(*) AS total'),
                DB::raw('SUM(CASE WHEN DATE(date_commande) = ? THEN 1 ELSE 0 END) AS aujourdhui'))
            ->addBinding($aujourdhui, 'select')
            ->groupBy('statut_commande')
            ->get()
            ->keyBy('statut_commande');

        $parStatut = [];
        foreach (self::STATUTS_COMMANDE as $statut) {
            $parStatut[$statut] = [
                'total' => (int) ($lignes[$statut]->total ?? 0),
                'aujourdhui' => (int) ($lignes[$statut]->aujourdhui ?? 0),
            ];
        }

        return [
            'date_du_jour' => $aujourdhui,
            'par_statut' => $parStatut,
            'total' => array_sum(array_column($parStatut, 'total')),
            'aujourdhui' => array_sum(array_column($parStatut, 'aujourdhui')),
        ];
    }
}
