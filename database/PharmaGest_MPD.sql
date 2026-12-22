-- ============================================================
--  PharmaGest - Modele physique (MPD)  |  MySQL 8 / MariaDB
--  16 tables + contraintes du MCD Merise/2
--  Attention : ce script supprime la base pharmagest si elle existe.
-- ============================================================
DROP DATABASE IF EXISTS pharmagest;
CREATE DATABASE pharmagest CHARACTER SET utf8mb4;
USE pharmagest;

-- ========== 1. PERSONNEL (heritage XT) ==========
CREATE TABLE personnel (
  cin              VARCHAR(12)  PRIMARY KEY,
  nom_personnel    VARCHAR(50)  NOT NULL,
  prenom_personnel VARCHAR(50)  NOT NULL,
  date_naissance   DATE         NOT NULL,
  ville            VARCHAR(50)  NOT NULL,
  adresse_personnel VARCHAR(200) NULL,
  tel_personnel    VARCHAR(20)  NOT NULL,
  email_personnel  VARCHAR(100) NOT NULL UNIQUE,
  mot_de_passe     VARCHAR(255) NOT NULL,   -- mot de passe hache
  date_creation    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actif            BOOLEAN      NOT NULL DEFAULT TRUE,
  photo            VARCHAR(255) NULL,
  role             ENUM('ADMINISTRATEUR','PHARMACIEN','PREPARATEUR','GESTIONNAIRE') NOT NULL
);
CREATE TABLE administrateur (
  cin VARCHAR(12) PRIMARY KEY, date_nomination DATE,
  FOREIGN KEY (cin) REFERENCES personnel(cin) ON DELETE CASCADE);
CREATE TABLE pharmacien (
  cin VARCHAR(12) PRIMARY KEY, numero_inscription_ordre VARCHAR(30) UNIQUE,
  FOREIGN KEY (cin) REFERENCES personnel(cin) ON DELETE CASCADE);
CREATE TABLE preparateur (
  cin VARCHAR(12) PRIMARY KEY, numero_diplome VARCHAR(30),
  FOREIGN KEY (cin) REFERENCES personnel(cin) ON DELETE CASCADE);
CREATE TABLE gestionnaire_stock (
  cin VARCHAR(12) PRIMARY KEY, depot_affecte VARCHAR(50),
  FOREIGN KEY (cin) REFERENCES personnel(cin) ON DELETE CASCADE);

-- ========== 2. VENTE ==========
CREATE TABLE client (
  id_client INT AUTO_INCREMENT PRIMARY KEY,
  nom_client VARCHAR(50) NOT NULL, prenom_client VARCHAR(50) NOT NULL,
  tel_client VARCHAR(20), email_client VARCHAR(100), adresse_client VARCHAR(200));
CREATE TABLE ordonnance (
  id_ordonnance INT AUTO_INCREMENT PRIMARY KEY,
  medecin_prescripteur VARCHAR(100) NOT NULL,
  date_ordonnance DATE NOT NULL,
  statut_ordonnance ENUM('EN_ATTENTE','ACCEPTEE','REFUSEE') NOT NULL DEFAULT 'EN_ATTENTE',
  id_client INT NOT NULL,
  cin_pharmacien VARCHAR(12) NULL,
  FOREIGN KEY (id_client) REFERENCES client(id_client),
  FOREIGN KEY (cin_pharmacien) REFERENCES pharmacien(cin),
  CHECK (statut_ordonnance = 'EN_ATTENTE' OR cin_pharmacien IS NOT NULL));
CREATE TABLE commande (
  id_commande INT AUTO_INCREMENT PRIMARY KEY,
  date_commande TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut_commande ENUM('EN_ATTENTE','VALIDEE','PREPAREE','REMISE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
  montant_commande DECIMAL(10,2) NOT NULL DEFAULT 0,
  id_client INT NOT NULL,
  cin_pharmacien VARCHAR(12) NULL,
  id_ordonnance INT NULL,
  date_remise TIMESTAMP NULL,
  cin_pharmacien_remise VARCHAR(12) NULL,
  FOREIGN KEY (id_client) REFERENCES client(id_client),
  FOREIGN KEY (cin_pharmacien) REFERENCES pharmacien(cin),
  FOREIGN KEY (cin_pharmacien_remise) REFERENCES pharmacien(cin),
  FOREIGN KEY (id_ordonnance) REFERENCES ordonnance(id_ordonnance));

-- ========== 3. PRODUITS ET APPROVISIONNEMENT ==========
CREATE TABLE categorie (
  id_categorie INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(80) NOT NULL UNIQUE, description TEXT);
CREATE TABLE produit (
  id_produit INT AUTO_INCREMENT PRIMARY KEY,
  nom_commercial VARCHAR(100) NOT NULL, type_produit ENUM('MEDICAMENT','PARAPHARMACIE') NOT NULL DEFAULT 'MEDICAMENT', forme VARCHAR(50), dosage VARCHAR(30),
  prix_achat DECIMAL(10,2) NOT NULL CHECK (prix_achat >= 0),
  prix_vente DECIMAL(10,2) NOT NULL CHECK (prix_vente >= 0),
  seuil_alerte INT NOT NULL DEFAULT 0,
  ordonnance_obligatoire BOOLEAN NOT NULL DEFAULT FALSE,
  id_categorie INT NOT NULL,
  FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie));
CREATE TABLE ligne_commande (
  id_commande INT, id_produit INT,
  qte_vendue INT NOT NULL CHECK (qte_vendue > 0),
  prix_unitaire DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_commande, id_produit),
  FOREIGN KEY (id_commande) REFERENCES commande(id_commande),
  FOREIGN KEY (id_produit) REFERENCES produit(id_produit));
CREATE TABLE preparer (          -- CIF : (commande, produit) -> preparateur ; I1 : FK composee
  id_commande INT, id_produit INT,
  cin_preparateur VARCHAR(12) NOT NULL,
  date_preparation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_commande, id_produit),
  FOREIGN KEY (id_commande, id_produit) REFERENCES ligne_commande(id_commande, id_produit),
  FOREIGN KEY (cin_preparateur) REFERENCES preparateur(cin));
CREATE TABLE facture (
  id_facture INT AUTO_INCREMENT PRIMARY KEY,
  numero_facture VARCHAR(30) NOT NULL UNIQUE,
  date_emission DATE NOT NULL,
  montant_ht DECIMAL(10,2) NOT NULL, tva DECIMAL(10,2) NOT NULL, montant_ttc DECIMAL(10,2) NOT NULL,
  statut_facture ENUM('EN_ATTENTE','PAYEE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
  mode_paiement ENUM('ESPECES','CARTE','CHEQUE'),
  id_commande INT NOT NULL UNIQUE,
  FOREIGN KEY (id_commande) REFERENCES commande(id_commande),
  CHECK (montant_ttc = montant_ht + tva),
  CHECK (statut_facture <> 'PAYEE' OR mode_paiement IS NOT NULL));
CREATE TABLE fournisseur (
  id_fournisseur INT AUTO_INCREMENT PRIMARY KEY,
  raison_sociale VARCHAR(100) NOT NULL, contact VARCHAR(100), tel_fournisseur VARCHAR(20),
  email_fournisseur VARCHAR(100), adresse_fournisseur VARCHAR(200));
CREATE TABLE commande_fournisseur (
  id_cmd_fourn INT AUTO_INCREMENT PRIMARY KEY,
  date_cmd_fourn DATE NOT NULL, date_livraison_prevue DATE,
  statut_cmd_fourn ENUM('EN_COURS','LIVREE','ANNULEE') NOT NULL DEFAULT 'EN_COURS',
  montant_cmd_fourn DECIMAL(10,2) NOT NULL DEFAULT 0,
  qte_commandee INT NOT NULL CHECK (qte_commandee > 0),
  id_fournisseur INT NOT NULL, id_produit INT NOT NULL, cin_gestionnaire VARCHAR(12) NOT NULL,
  FOREIGN KEY (id_fournisseur) REFERENCES fournisseur(id_fournisseur),
  FOREIGN KEY (id_produit) REFERENCES produit(id_produit),
  FOREIGN KEY (cin_gestionnaire) REFERENCES gestionnaire_stock(cin));
CREATE TABLE lot_stock (
  id_lot INT AUTO_INCREMENT PRIMARY KEY,
  numero_lot VARCHAR(30) NOT NULL, date_reception DATE NOT NULL, date_peremption DATE NOT NULL,
  qte_initiale INT NOT NULL CHECK (qte_initiale > 0),
  qte_actuelle INT NOT NULL DEFAULT 0 CHECK (qte_actuelle >= 0),
  id_produit INT NOT NULL, cin_gestionnaire VARCHAR(12) NOT NULL, id_cmd_fourn INT NULL,
  FOREIGN KEY (id_produit) REFERENCES produit(id_produit),
  FOREIGN KEY (cin_gestionnaire) REFERENCES gestionnaire_stock(cin),
  FOREIGN KEY (id_cmd_fourn) REFERENCES commande_fournisseur(id_cmd_fourn),
  CHECK (date_peremption > date_reception));
CREATE TABLE mouvement_stock (
  id_mouvement INT AUTO_INCREMENT PRIMARY KEY,
  type_mouvement ENUM('ENTREE','SORTIE') NOT NULL,
  qte_mouvement INT NOT NULL CHECK (qte_mouvement > 0),
  date_mouvement TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  motif VARCHAR(200) NOT NULL,
  id_lot INT NOT NULL, cin_gestionnaire VARCHAR(12) NULL, id_commande INT NULL,
  FOREIGN KEY (id_lot) REFERENCES lot_stock(id_lot),
  FOREIGN KEY (cin_gestionnaire) REFERENCES gestionnaire_stock(cin),
  FOREIGN KEY (id_commande) REFERENCES commande(id_commande),
  CHECK ((cin_gestionnaire IS NULL) <> (id_commande IS NULL)));   -- XT du stock

-- ========== 4. DECLENCHEURS ==========
DELIMITER $$

-- Heritage XT : totalite (creation automatique du sous-type)
CREATE TRIGGER trg_personnel_ai AFTER INSERT ON personnel FOR EACH ROW
BEGIN
  CASE NEW.role
    WHEN 'ADMINISTRATEUR' THEN INSERT INTO administrateur(cin) VALUES (NEW.cin);
    WHEN 'PHARMACIEN'     THEN INSERT INTO pharmacien(cin) VALUES (NEW.cin);
    WHEN 'PREPARATEUR'    THEN INSERT INTO preparateur(cin) VALUES (NEW.cin);
    WHEN 'GESTIONNAIRE'   THEN INSERT INTO gestionnaire_stock(cin) VALUES (NEW.cin);
  END CASE;
END$$
-- Heritage XT : exclusion (le sous-type doit correspondre au role)
CREATE TRIGGER trg_admin_bi BEFORE INSERT ON administrateur FOR EACH ROW
BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'ADMINISTRATEUR' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END$$
CREATE TRIGGER trg_pharm_bi BEFORE INSERT ON pharmacien FOR EACH ROW
BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'PHARMACIEN' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END$$
CREATE TRIGGER trg_prepa_bi BEFORE INSERT ON preparateur FOR EACH ROW
BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'PREPARATEUR' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END$$
CREATE TRIGGER trg_gest_bi BEFORE INSERT ON gestionnaire_stock FOR EACH ROW
BEGIN IF (SELECT role FROM personnel WHERE cin=NEW.cin) <> 'GESTIONNAIRE' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='XT : role incompatible'; END IF; END$$
CREATE TRIGGER trg_personnel_bu BEFORE UPDATE ON personnel FOR EACH ROW
BEGIN
  IF NEW.role <> OLD.role THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Changement de role : creer un nouveau compte'; END IF;
  -- RG : il reste toujours au moins un administrateur actif
  IF OLD.role='ADMINISTRATEUR' AND OLD.actif=1 AND NEW.actif=0
     AND NOT EXISTS (SELECT 1 FROM personnel WHERE role='ADMINISTRATEUR' AND actif=1 AND cin<>OLD.cin) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Il doit rester au moins un administrateur actif'; END IF;
END$$
CREATE TRIGGER trg_personnel_bd BEFORE DELETE ON personnel FOR EACH ROW
BEGIN IF OLD.role='ADMINISTRATEUR' AND OLD.actif=1
     AND NOT EXISTS (SELECT 1 FROM personnel WHERE role='ADMINISTRATEUR' AND actif=1 AND cin<>OLD.cin) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Il doit rester au moins un administrateur actif'; END IF; END$$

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
END$$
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
END$$

-- Preparation : seulement apres validation ; la commande passe PREPAREE quand tout est prepare
CREATE TRIGGER trg_preparer_bi BEFORE INSERT ON preparer FOR EACH ROW
BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=NEW.id_commande)<>'VALIDEE' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Preparation possible seulement pour une commande validee'; END IF; END$$
CREATE TRIGGER trg_preparer_ai AFTER INSERT ON preparer FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1 FROM ligne_commande l WHERE l.id_commande=NEW.id_commande AND NOT EXISTS
       (SELECT 1 FROM preparer r WHERE r.id_commande=l.id_commande AND r.id_produit=l.id_produit)) THEN
    UPDATE commande SET statut_commande='PREPAREE' WHERE id_commande=NEW.id_commande;
  END IF;
END$$
CREATE TRIGGER trg_preparer_bu BEFORE UPDATE ON preparer FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Preparation non modifiable'; END$$
CREATE TRIGGER trg_preparer_bd BEFORE DELETE ON preparer FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Preparation non supprimable'; END$$

-- Lignes figees apres validation
CREATE TRIGGER trg_ligne_bi BEFORE INSERT ON ligne_commande FOR EACH ROW
BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=NEW.id_commande)<>'EN_ATTENTE' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Commande cloturee'; END IF; END$$
CREATE TRIGGER trg_ligne_bu BEFORE UPDATE ON ligne_commande FOR EACH ROW
BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=OLD.id_commande)<>'EN_ATTENTE'
      OR NEW.id_commande<>OLD.id_commande THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ligne non modifiable'; END IF; END$$
CREATE TRIGGER trg_ligne_bd BEFORE DELETE ON ligne_commande FOR EACH ROW
BEGIN IF (SELECT statut_commande FROM commande WHERE id_commande=OLD.id_commande)<>'EN_ATTENTE' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Commande cloturee'; END IF; END$$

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
END$$
CREATE TRIGGER trg_facture_bu BEFORE UPDATE ON facture FOR EACH ROW
BEGIN IF NEW.id_commande<>OLD.id_commande OR NEW.montant_ht<>OLD.montant_ht OR NEW.tva<>OLD.tva
      OR NEW.montant_ttc<>OLD.montant_ttc THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Facture : montants non modifiables'; END IF; END$$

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
END$$
-- Reception : mouvement ENTREE trace (le stock est deja pose par le lot) et commande fournisseur LIVREE
CREATE TRIGGER trg_lot_ai AFTER INSERT ON lot_stock FOR EACH ROW
BEGIN
  SET @pg_reception = 1;
  INSERT INTO mouvement_stock(type_mouvement,qte_mouvement,motif,id_lot,cin_gestionnaire)
  VALUES ('ENTREE', NEW.qte_initiale, 'Reception du lot', NEW.id_lot, NEW.cin_gestionnaire);
  SET @pg_reception = 0;
  IF NEW.id_cmd_fourn IS NOT NULL THEN
    UPDATE commande_fournisseur SET statut_cmd_fourn='LIVREE' WHERE id_cmd_fourn=NEW.id_cmd_fourn; END IF;
END$$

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
END$$
CREATE TRIGGER trg_mvt_ai AFTER INSERT ON mouvement_stock FOR EACH ROW
BEGIN
  -- a la reception, le lot porte deja sa quantite : pas de double comptage
  IF COALESCE(@pg_reception,0) = 0 THEN
    UPDATE lot_stock SET qte_actuelle = qte_actuelle +
      IF(NEW.type_mouvement='ENTREE', 1, -1) * CAST(NEW.qte_mouvement AS SIGNED)
    WHERE id_lot=NEW.id_lot;
  END IF;
END$$
CREATE TRIGGER trg_mvt_bu BEFORE UPDATE ON mouvement_stock FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Mouvement non modifiable'; END$$
CREATE TRIGGER trg_mvt_bd BEFORE DELETE ON mouvement_stock FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Mouvement non supprimable'; END$$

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
END$$
DELIMITER ;

-- ========== 5. VUE : stocks faibles (RG40) ==========
CREATE VIEW v_stock_faible AS
SELECT p.id_produit, p.nom_commercial, p.seuil_alerte,
       COALESCE(SUM(IF(l.date_peremption > CURRENT_DATE, l.qte_actuelle, 0)),0) AS stock_disponible
FROM produit p LEFT JOIN lot_stock l USING (id_produit)
GROUP BY p.id_produit, p.nom_commercial, p.seuil_alerte
HAVING stock_disponible <= p.seuil_alerte;

-- ========== 6. INDEX DE RECHERCHE ET PERFORMANCES ==========
CREATE INDEX idx_personnel_nom_prenom ON personnel (nom_personnel, prenom_personnel);
CREATE INDEX idx_personnel_role_actif ON personnel (role, actif);
CREATE INDEX idx_client_nom_prenom ON client (nom_client, prenom_client);
CREATE INDEX idx_client_tel ON client (tel_client);
CREATE INDEX idx_produit_nom_type ON produit (nom_commercial, type_produit);
CREATE INDEX idx_commande_statut_date ON commande (statut_commande, date_commande);
CREATE INDEX idx_ordonnance_statut_date ON ordonnance (statut_ordonnance, date_ordonnance);
CREATE INDEX idx_facture_statut_date ON facture (statut_facture, date_emission);
CREATE INDEX idx_lot_peremption ON lot_stock (date_peremption);
