<?php

namespace Tests\Concerns;

use App\Models\Personnel;

/**
 * Creation des donnees de test (§7.12 : tests/Concerns/CreeDonnees.php).
 *
 * Les donnees passent par les modeles et donc par les triggers du MPD :
 * aucune regle metier n'est contournee ni reimplementee ici.
 */
trait CreeDonnees
{
    /** Mot de passe en clair des membres crees par creerMembre(). */
    protected const MOT_DE_PASSE = 'Secret123';

    /**
     * Cree un membre du personnel (le trigger trg_personnel_ai cree sa fiche de role).
     */
    protected function creerMembre(string $role, bool $actif = true, array $attributs = []): Personnel
    {
        static $n = 0;
        $n++;

        return Personnel::create(array_merge([
            'cin' => 'T'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'nom_personnel' => 'Test',
            'prenom_personnel' => ucfirst(strtolower($role)),
            'date_naissance' => '1990-01-01',
            'ville' => 'Casablanca',
            'tel_personnel' => '0600000000',
            'email_personnel' => strtolower($role).$n.'@pharmagest.test',
            'mot_de_passe' => self::MOT_DE_PASSE,
            'actif' => $actif,
            'role' => $role,
        ], $attributs));
    }
}
