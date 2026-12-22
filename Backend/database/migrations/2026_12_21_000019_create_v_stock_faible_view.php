<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Vue : stocks faibles (RG40).
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
        CREATE VIEW v_stock_faible AS
        SELECT p.id_produit, p.nom_commercial, p.seuil_alerte,
               COALESCE(SUM(IF(l.date_peremption > CURRENT_DATE, l.qte_actuelle, 0)),0) AS stock_disponible
        FROM produit p LEFT JOIN lot_stock l USING (id_produit)
        GROUP BY p.id_produit, p.nom_commercial, p.seuil_alerte
        HAVING stock_disponible <= p.seuil_alerte
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_stock_faible');
    }
};
