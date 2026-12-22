<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Declencheurs du MPD (section 4).
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        -- Heritage XT : totalite (creation automatique du sous-type)
        CREATE TRIGGER trg_personnel_ai AFTER INSERT ON personnel FOR EACH ROW
        BEGIN
          CASE NEW.role
            WHEN 'ADMINISTRATEUR' THEN INSERT INTO administrateur(cin) VALUES (NEW.cin);
            WHEN 'PHARMACIEN'     THEN INSERT INTO pharmacien(cin) VALUES (NEW.cin);
            WHEN 'PREPARATEUR'    THEN INSERT INTO preparateur(cin) VALUES (NEW.cin);
            WHEN 'GESTIONNAIRE'   THEN INSERT INTO gestionnaire_stock(cin) VALUES (NEW.cin);
          END CASE;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        -- Heritage XT : exclusion (le sous-type doit correspondre au role)
        CREATE TRIGGER trg_admin_bi BEFORE INSERT ON administrateur FOR EACH ROW
        BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'ADMINISTRATEUR' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_pharm_bi BEFORE INSERT ON pharmacien FOR EACH ROW
        BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'PHARMACIEN' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_prepa_bi BEFORE INSERT ON preparateur FOR EACH ROW
        BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'PREPARATEUR' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_gest_bi BEFORE INSERT ON gestionnaire_stock FOR EACH ROW
        BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'GESTIONNAIRE' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_personnel_bu BEFORE UPDATE ON personnel FOR EACH ROW
        BEGIN
          IF NEW.role <> OLD.role THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Changement de role : creer un nouveau compte'; END IF;
          -- RG : il reste toujours au moins un administrateur actif
          IF OLD.role='ADMINISTRATEUR' AND OLD.actif=1 AND NEW.actif=0
             AND NOT EXISTS (SELECT 1 FROM personnel WHERE role='ADMINISTRATEUR' AND actif=1 AND cin<>OLD.cin) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Il doit rester au moins un administrateur actif'; END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_personnel_bd BEFORE DELETE ON personnel FOR EACH ROW
        BEGIN IF OLD.role='ADMINISTRATEUR' AND OLD.actif=1
             AND NOT EXISTS (SELECT 1 FROM personnel WHERE role='ADMINISTRATEUR' AND actif=1 AND cin<>OLD.cin) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Il doit rester au moins un administrateur actif'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        -- Commande : creation toujours en attente
        CREATE TRIGGER trg_commande_bi BEFORE INSERT ON commande FOR EACH ROW
        BEGIN
          IF NEW.statut_commande <> 'EN_ATTENTE' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Une commande est creee EN_ATTENTE'; END IF;
          IF NEW.id_ordonnance IS NOT NULL AND NOT EXISTS (SELECT 1 FROM ordonnance o
               WHERE o.id_ordonnance=NEW.id_ordonnance AND o.id_client=NEW.id_client
                 AND o.statut_ordonnance='ACCEPTEE') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='I3/I4 : ordonnance non acceptee ou autre client'; END IF;
          IF NEW.id_ordonnance IS NOT NULL THEN
            IF (SELECT date_ordonnance FROM ordonnance WHERE id_ordonnance=NEW.id_ordonnance)
                 < CURRENT_DATE - INTERVAL 3 MONTH THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ordonnance perimee (plus de 3 mois)'; END IF;
            IF EXISTS (SELECT 1 FROM commande c WHERE c.id_ordonnance=NEW.id_ordonnance
                         AND c.statut_commande<>'ANNULEE' AND c.id_commande<>NEW.id_commande) THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ordonnance deja utilisee par une autre commande'; END IF;
          END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_commande_bu BEFORE UPDATE ON commande FOR EACH ROW
        BEGIN
          -- Cycle de vie : EN_ATTENTE -> VALIDEE -> PREPAREE -> REMISE (ANNULEE seulement avant validation)
          IF NEW.statut_commande <> OLD.statut_commande AND NOT (
               (OLD.statut_commande='EN_ATTENTE' AND NEW.statut_commande IN ('VALIDEE','ANNULEE'))
            OR (OLD.statut_commande='VALIDEE'    AND NEW.statut_commande='PREPAREE')
            OR (OLD.statut_commande='PREPAREE'   AND NEW.statut_commande='REMISE')) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Transition de statut interdite'; END IF;
          -- client et ordonnance figes des la validation
          IF OLD.statut_commande <> 'EN_ATTENTE' AND (NOT (NEW.id_ordonnance <=> OLD.id_ordonnance)
               OR NEW.id_client <> OLD.id_client) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Commande validee : non modifiable'; END IF;
          -- I3 et I4 : ordonnance acceptee et presentee par le client de la commande
          IF NEW.id_ordonnance IS NOT NULL AND NOT EXISTS (SELECT 1 FROM ordonnance o
               WHERE o.id_ordonnance=NEW.id_ordonnance AND o.id_client=NEW.id_client
                 AND o.statut_ordonnance='ACCEPTEE') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='I3/I4 : ordonnance non acceptee ou autre client'; END IF;
          IF NEW.id_ordonnance IS NOT NULL THEN
            IF (SELECT date_ordonnance FROM ordonnance WHERE id_ordonnance=NEW.id_ordonnance)
                 < CURRENT_DATE - INTERVAL 3 MONTH THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ordonnance perimee (plus de 3 mois)'; END IF;
            IF EXISTS (SELECT 1 FROM commande c WHERE c.id_ordonnance=NEW.id_ordonnance
                         AND c.statut_commande<>'ANNULEE' AND c.id_commande<>NEW.id_commande) THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ordonnance deja utilisee par une autre commande'; END IF;
          END IF;
          IF NEW.statut_commande = 'VALIDEE' AND OLD.statut_commande <> 'VALIDEE' THEN
            IF NEW.cin_pharmacien IS NULL THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Validation reservee a un pharmacien'; END IF;
            IF NOT EXISTS (SELECT 1 FROM ligne_commande WHERE id_commande=NEW.id_commande) THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='RG44 : commande sans ligne'; END IF;
            -- ordonnance obligatoire des qu'au moins un produit de la commande l'exige
            IF NEW.id_ordonnance IS NULL AND EXISTS (SELECT 1 FROM ligne_commande l
                 JOIN produit p USING (id_produit)
                 WHERE l.id_commande=NEW.id_commande AND p.ordonnance_obligatoire) THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ordonnance obligatoire : au moins un produit de la commande l''exige'; END IF;
            SET NEW.montant_commande = (SELECT SUM(qte_vendue*prix_unitaire)
                                        FROM ligne_commande WHERE id_commande=NEW.id_commande);
          END IF;
          -- Remise : tracee (date automatique + pharmacien qui remet), figee ensuite
          IF NEW.statut_commande = 'REMISE' AND OLD.statut_commande <> 'REMISE' THEN
            IF NEW.cin_pharmacien_remise IS NULL THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Remise reservee a un pharmacien'; END IF;
            IF NOT EXISTS (SELECT 1 FROM facture f WHERE f.id_commande=NEW.id_commande AND f.statut_facture='PAYEE') THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Remise impossible : facture payee requise'; END IF;
            SET NEW.date_remise = CURRENT_TIMESTAMP;
          ELSEIF NOT (NEW.cin_pharmacien_remise <=> OLD.cin_pharmacien_remise)
              OR NOT (NEW.date_remise <=> OLD.date_remise) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Remise : informations non modifiables'; END IF;
          IF NEW.statut_commande = 'PREPAREE' AND OLD.statut_commande <> 'PREPAREE' THEN
            IF EXISTS (SELECT 1 FROM ligne_commande l WHERE l.id_commande=NEW.id_commande AND NOT EXISTS
                 (SELECT 1 FROM preparer r WHERE r.id_commande=l.id_commande AND r.id_produit=l.id_produit)) THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Tous les produits doivent etre prepares'; END IF;
          END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        -- Preparation : seulement apres validation ; la commande passe PREPAREE quand tout est prepare
        CREATE TRIGGER trg_preparer_bi BEFORE INSERT ON preparer FOR EACH ROW
        BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=NEW.id_commande)<>'VALIDEE' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Preparation possible seulement pour une commande validee'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_preparer_ai AFTER INSERT ON preparer FOR EACH ROW
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM ligne_commande l WHERE l.id_commande=NEW.id_commande AND NOT EXISTS
               (SELECT 1 FROM preparer r WHERE r.id_commande=l.id_commande AND r.id_produit=l.id_produit)) THEN
            UPDATE commande SET statut_commande='PREPAREE' WHERE id_commande=NEW.id_commande;
          END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_preparer_bu BEFORE UPDATE ON preparer FOR EACH ROW
        BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Preparation non modifiable'; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_preparer_bd BEFORE DELETE ON preparer FOR EACH ROW
        BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Preparation non supprimable'; END
        SQL);

        DB::unprepared(<<<'SQL'
        -- Lignes figees apres validation
        CREATE TRIGGER trg_ligne_bi BEFORE INSERT ON ligne_commande FOR EACH ROW
        BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=NEW.id_commande)<>'EN_ATTENTE' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Commande cloturee'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_ligne_bu BEFORE UPDATE ON ligne_commande FOR EACH ROW
        BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=OLD.id_commande)<>'EN_ATTENTE'
              OR NEW.id_commande<>OLD.id_commande THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ligne non modifiable'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_ligne_bd BEFORE DELETE ON ligne_commande FOR EACH ROW
        BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=OLD.id_commande)<>'EN_ATTENTE' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Commande cloturee'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        -- I2 : facturer seulement une commande validee
        CREATE TRIGGER trg_facture_bi BEFORE INSERT ON facture FOR EACH ROW
        BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=NEW.id_commande) NOT IN ('VALIDEE','PREPAREE','REMISE') THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='I2 : commande non validee'; END IF;
          IF NEW.montant_ht <> (SELECT montant_commande FROM commande WHERE id_commande=NEW.id_commande) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Facture : montant HT different de la commande'; END IF;
          -- TVA : medicaments 0 %, parapharmacie 20 %
          IF NEW.tva <> COALESCE((SELECT ROUND(SUM(l.qte_vendue*l.prix_unitaire*0.20),2)
                FROM ligne_commande l JOIN produit p USING (id_produit)
                WHERE l.id_commande=NEW.id_commande AND p.type_produit='PARAPHARMACIE'),0) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Facture : TVA incorrecte (medicament 0 %, parapharmacie 20 %)'; END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_facture_bu BEFORE UPDATE ON facture FOR EACH ROW
        BEGIN IF NEW.id_commande<>OLD.id_commande OR NEW.montant_ht<>OLD.montant_ht OR NEW.tva<>OLD.tva
              OR NEW.montant_ttc<>OLD.montant_ttc THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Facture : montants non modifiables'; END IF; END
        SQL);

        DB::unprepared(<<<'SQL'
        -- I5 : le lot livre correspond au produit commande
        CREATE TRIGGER trg_lot_bi BEFORE INSERT ON lot_stock FOR EACH ROW
        BEGIN
          IF NEW.id_cmd_fourn IS NOT NULL AND NEW.id_produit <>
             (SELECT id_produit FROM commande_fournisseur WHERE id_cmd_fourn=NEW.id_cmd_fourn) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='I5 : produit different de la commande fournisseur'; END IF;
          IF NEW.id_cmd_fourn IS NOT NULL AND
             (SELECT statut_cmd_fourn FROM commande_fournisseur WHERE id_cmd_fourn=NEW.id_cmd_fourn)<>'EN_COURS' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Commande fournisseur deja livree ou annulee'; END IF;
          SET NEW.qte_actuelle = NEW.qte_initiale;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        -- Reception : mouvement ENTREE trace (le stock est deja pose par le lot) et commande fournisseur LIVREE
        CREATE TRIGGER trg_lot_ai AFTER INSERT ON lot_stock FOR EACH ROW
        BEGIN
          SET @pg_reception = 1;
          INSERT INTO mouvement_stock(type_mouvement,qte_mouvement,motif,id_lot,cin_gestionnaire)
          VALUES ('ENTREE', NEW.qte_initiale, 'Reception du lot', NEW.id_lot, NEW.cin_gestionnaire);
          SET @pg_reception = 0;
          IF NEW.id_cmd_fourn IS NOT NULL THEN
            UPDATE commande_fournisseur SET statut_cmd_fourn='LIVREE' WHERE id_cmd_fourn=NEW.id_cmd_fourn; END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        -- Mouvements : I6, I7 et mise a jour du stock (RG39)
        CREATE TRIGGER trg_mvt_bi BEFORE INSERT ON mouvement_stock FOR EACH ROW
        BEGIN
          IF NEW.id_commande IS NOT NULL THEN
            IF NEW.type_mouvement <> 'SORTIE' OR
               (SELECT statut_commande FROM commande WHERE id_commande=NEW.id_commande) <> 'VALIDEE' THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='I6 : sortie de vente sans commande validee'; END IF;
            IF NOT EXISTS (SELECT 1 FROM ligne_commande l JOIN lot_stock s ON s.id_produit=l.id_produit
                           WHERE l.id_commande=NEW.id_commande AND s.id_lot=NEW.id_lot) THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='I7 : lot hors commande'; END IF;
          END IF;
          IF NEW.type_mouvement='SORTIE' AND NEW.qte_mouvement >
             (SELECT qte_actuelle FROM lot_stock WHERE id_lot=NEW.id_lot) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stock insuffisant'; END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_mvt_ai AFTER INSERT ON mouvement_stock FOR EACH ROW
        BEGIN
          -- a la reception, le lot porte deja sa quantite : pas de double comptage
          IF COALESCE(@pg_reception,0) = 0 THEN
            UPDATE lot_stock SET qte_actuelle = qte_actuelle +
              IF(NEW.type_mouvement='ENTREE', 1, -1) * CAST(NEW.qte_mouvement AS SIGNED)
            WHERE id_lot=NEW.id_lot;
          END IF;
        END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_mvt_bu BEFORE UPDATE ON mouvement_stock FOR EACH ROW
        BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Mouvement non modifiable'; END
        SQL);

        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_mvt_bd BEFORE DELETE ON mouvement_stock FOR EACH ROW
        BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Mouvement non supprimable'; END
        SQL);

        DB::unprepared(<<<'SQL'
        -- RG52 : la validation sort le stock, lot le plus proche de la peremption d'abord
        CREATE TRIGGER trg_commande_au AFTER UPDATE ON commande FOR EACH ROW
        BEGIN
          DECLARE v_prod, v_reste, v_lot, v_dispo, v_prise INT;
          DECLARE fin BOOLEAN DEFAULT FALSE;
          DECLARE c CURSOR FOR SELECT id_produit, qte_vendue FROM ligne_commande WHERE id_commande=NEW.id_commande;
          DECLARE CONTINUE HANDLER FOR NOT FOUND SET fin = TRUE;
          IF NEW.statut_commande='VALIDEE' AND OLD.statut_commande<>'VALIDEE' THEN
            OPEN c;
            lignes: LOOP
              FETCH c INTO v_prod, v_reste;
              IF fin THEN LEAVE lignes; END IF;
              WHILE v_reste > 0 DO
                SET v_lot = NULL;
                SET v_lot = (SELECT id_lot FROM lot_stock WHERE id_produit=v_prod AND qte_actuelle>0
                             AND date_peremption > CURRENT_DATE ORDER BY date_peremption, id_lot LIMIT 1);
                IF v_lot IS NULL THEN
                  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stock insuffisant'; END IF;
                SET v_dispo = (SELECT qte_actuelle FROM lot_stock WHERE id_lot=v_lot);
                SET v_prise = LEAST(v_reste, v_dispo);
                INSERT INTO mouvement_stock(type_mouvement,qte_mouvement,motif,id_lot,id_commande)
                VALUES ('SORTIE', v_prise, 'Vente', v_lot, NEW.id_commande);
                SET v_reste = v_reste - v_prise;
              END WHILE;
            END LOOP;
            CLOSE c;
          END IF;
        END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_commande_au');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_mvt_bd');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_mvt_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_mvt_ai');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_mvt_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_lot_ai');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_lot_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_facture_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_facture_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_ligne_bd');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_ligne_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_ligne_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_preparer_bd');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_preparer_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_preparer_ai');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_preparer_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_commande_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_commande_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_personnel_bd');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_personnel_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_gest_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_prepa_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_pharm_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_admin_bi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_personnel_ai');
    }
};
