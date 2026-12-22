<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifie que la suite tourne sur la base isolee pharmagest_test,
 * avec les objets SQL du MPD (les regles metier sont portees par la base).
 */
class BaseDeTestTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_suite_utilise_la_base_pharmagest_test(): void
    {
        $this->assertSame('pharmagest_test', DB::selectOne('SELECT DATABASE() AS nom')->nom);
    }

    public function test_les_objets_sql_du_mpd_sont_presents(): void
    {
        $schema = 'pharmagest_test';

        $this->assertSame(25, (int) DB::selectOne(
            'SELECT COUNT(*) AS n FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?', [$schema]
        )->n);

        $this->assertSame(12, (int) DB::selectOne(
            'SELECT COUNT(*) AS n FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ?', [$schema]
        )->n);

        $this->assertSame(1, (int) DB::selectOne(
            "SELECT COUNT(*) AS n FROM information_schema.VIEWS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'v_stock_faible'", [$schema]
        )->n);
    }

    public function test_le_trigger_cree_la_fiche_du_role(): void
    {
        $membre = $this->creerMembre('PREPARATEUR');

        $this->assertDatabaseHas('preparateur', ['cin' => $membre->cin]);
        $this->assertDatabaseMissing('pharmacien', ['cin' => $membre->cin]);
    }
}
