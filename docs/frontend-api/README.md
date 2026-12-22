# PharmaGest : documentation de l'API pour le frontend

Ce dossier sert de référence pour développer le frontend **React + JavaScript + CSS classique** de PharmaGest, le système d'information de pharmacie. Il décrit l'API telle qu'elle est réellement codée dans `Backend/` (Laravel 13, Sanctum 4, MariaDB) et la confronte au cahier des charges (`Conception/Cahier des charges – PharmaGest.pdf`).

## Contenu

| Fichier | Contenu | À lire quand… |
|---|---|---|
| [AUTHENTICATION.md](AUTHENTICATION.md) | Jeton Sanctum, connexion, expiration, CORS, rôles et droits, pages par rôle | On démarre le projet React |
| [API_ENDPOINTS.md](API_ENDPOINTS.md) | Les 68 endpoints : rôles, paramètres, corps, exemples de réponses réelles, erreurs | On code un appel |
| [FORMS.md](FORMS.md) | 22 formulaires : champs, types HTML, listes, validations, messages ; actions et filtres | On code un écran de saisie |
| [USER_FLOWS.md](USER_FLOWS.md) | Cycles de vie des statuts, parcours par rôle, vente complète | On conçoit la navigation |
| [ERRORS.md](ERRORS.md) | Codes HTTP, tous les messages d'erreur, défauts connus | On gère les erreurs |
| [REACT_INTEGRATION.md](REACT_INTEGRATION.md) | Client `fetch`, contexte d'authentification, routes protégées, pagination, listes, formatage | On structure le code React |
| [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | Palette, typographie, composants CSS, badges de statut, responsive | On construit l'interface |

**Ordre de lecture conseillé** : README → AUTHENTICATION → USER_FLOWS → REACT_INTEGRATION → DESIGN_SYSTEM, puis API_ENDPOINTS, FORMS et ERRORS comme références pendant le développement.

## Conventions de l'API (résumé)

| Sujet | Règle |
|---|---|
| URL de base | `http://localhost:8000/api/v1` en local (`php artisan serve`). URL de production : **non définie** dans le projet |
| Authentification | `Authorization: Bearer <jeton>` sur toutes les routes sauf `POST /auth/login`. Pas de cookies, pas de CSRF |
| En-têtes | `Accept: application/json` toujours ; `Content-Type: application/json` avec un corps |
| Réponse | `{ "message": "…", "data": … }`, plus `meta` pour les listes paginées |
| Pagination | `?page=1&par_page=15` (de 1 à 100) → `meta { page, par_page, total, derniere_page }` |
| Erreurs | `{ "message", "data": null }`, plus `errors { champ: [messages] }` en cas de validation (422) |
| Langue | Tous les messages sont en français. Les messages des déclencheurs SQL n'ont pas d'accents |
| Montants | Chaînes à 2 décimales (`"48.50"`) : convertir avec `Number()` |
| Dates | `AAAA-MM-JJ` ; date et heure en ISO 8601 **UTC** (`…+00:00`) |
| Identifiants | Entiers, sauf le CIN du personnel (chaîne, jusqu'à 12 caractères), qui sert d'identifiant dans les URL `/personnel/{cin}` |
| Rôles | `ADMINISTRATEUR`, `PHARMACIEN`, `PREPARATEUR`, `GESTIONNAIRE` |

## Méthode de vérification

- **Routes** : chacun des 68 endpoints documentés a été comparé à la liste réelle des routes (`php artisan route:list`), dans les deux sens. Résultat : 0 route inventée, 0 route oubliée.
- **Exemples JSON** : ils ont été **capturés** en appelant l'API (146 appels couvrant les 68 routes) sur la base de test isolée `pharmagest_test`. Ils correspondent donc exactement aux réponses Laravel (Resources, `ApiResponse`, gestionnaire d'exceptions). Les tableaux longs sont réduits à leur premier élément, ce qui est signalé à chaque fois.
- **Rôles** : la matrice des droits a été relevée dans `routes/api.php` (middleware `role:`) et comparée au §7.9 du cahier. Elle concorde.
- **Validations** : elles sont relevées dans les FormRequests (`app/Http/Requests`). Les messages de refus viennent du code (`RegleMetierException`) et des 25 déclencheurs SQL.
- Le backend **n'a pas été modifié** pour cette documentation. La base réelle `pharmagest` n'a pas été touchée : vérifiée identique avant et après.

<a id="incohérences-et-informations-manquantes"></a>
## Incohérences et informations manquantes

### Écarts entre le cahier des charges et le backend

| # | Écart | Effet pour le frontend |
|---|---|---|
| E1 | §7.12 : `database/migrations` ne devrait contenir que `personal_access_tokens` (schéma livré par `PharmaGest_MPD.sql`) ; le backend compte 23 migrations | Aucun |
| E2 | `SystemeController` (4 routes `/systeme/*`, administrateur) ne figure pas dans la liste des contrôleurs du cahier ; il répond à la mission « informations du système » du §7.9 | Endpoints disponibles, documentés |
| E3 | Les seeders prévus au §7.12 sont absents : la base démarre vide, et aucun compte administrateur n'existe d'office | Le premier administrateur doit être créé hors de l'application. Les futurs seeders devront vider le cache du catalogue (`php artisan cache:clear`), sinon `GET /categories` resterait sur l'ancienne liste |
| E4 | Le canal de journal `metier` (§7.12) n'est pas configuré | Aucun |
| E5 | La facture a le statut `ANNULEE` dans la base, mais aucun endpoint ne l'annule | Afficher le badge si la valeur apparaît, sans proposer d'action |
| E6 | Le champ `photo` du personnel existe, mais aucun endpoint d'envoi de fichier n'est prévu | Afficher des initiales à la place d'une photo |

### Informations non déterminables ou absentes du backend

| # | Point | Conséquence / recommandation |
|---|---|---|
| M1 | URL de production et origines CORS de production | `VITE_API_URL` à fixer au déploiement ; aujourd'hui `allowed_origins: *` |
| M2 | Pas de rafraîchissement du jeton | Reconnexion après 8 h |
| M3 | `Retry-After` non exposé par le CORS (`exposed_headers` vide) | Lire le délai dans le message 429 |
| M4 | Le pharmacien ne voit pas le stock (`ProduitResource` sans quantité, `/stock/*` réservé au gestionnaire) | Un `Stock insuffisant` n'apparaît qu'à la validation |
| M5 | `montant_commande` vaut `"0.00"` jusqu'à la validation | Afficher un total estimé côté React |
| M6 | Aucun tri au choix sur les listes ; pas de filtre « commandes sans facture » ni « ordonnance déjà utilisée » | Ordre imposé ; l'erreur ne survient qu'à l'action |
| M7 | La fiche client (`GET /clients/{id}`) renvoie toutes ses ordonnances et commandes, sans pagination | Paginer côté React si nécessaire |
| M8 | `GET /stock/faible` inclut les produits dont le seuil vaut 0 et le stock vaut 0 | Comportement de la vue SQL, à signaler à l'utilisateur |
| M9 | Les heures sont en UTC (`APP_TIMEZONE=UTC`) ; le filtre `date` et le « aujourd'hui » du tableau de bord suivent UTC | Convertir à l'affichage (`Africa/Casablanca`) |
| M10 | Devise non précisée par le cahier | Dirham marocain (MAD) supposé |
| M11 | Le pharmacien voit `prix_achat` dans le catalogue | À masquer dans l'interface si l'on souhaite |
| M12 | Aucune charte graphique dans le cahier | [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) est une proposition |
| M13 | Fournisseurs : raison sociale non unique ; recherche limitée à la raison sociale ; suppression impossible dès qu'une commande existe, même annulée (étape 08) | Comportements validés et testés, à refléter dans l'interface |
| M14 | Commandes fournisseurs : montant saisi librement, jamais calculé (O1) ; quantité reçue au lot non comparée à la quantité commandée, la commande passe à `LIVREE` même en cas de livraison partielle ou excédentaire (O2, confirmé et testé à l'étape 10) ; ni modification ni suppression, seule l'annulation d'une commande `EN_COURS` (étape 09) | Comportements validés et testés, à refléter dans l'interface |
| M15 | Lots et mouvements : lot déjà périmé accepté à l'enregistrement (péremption > réception) ; mouvements manuels, y compris `ENTREE`, acceptés sur un lot périmé ; motif libre, même « Reception du lot » ; `origine=manuel` inclut les réceptions ; `disponible=1` inclut les lots périmés (à revoir à l'étape 11) ; lots et mouvements ni modifiables ni supprimables (étape 10) | Comportements validés et testés, à refléter dans l'interface (avertissements sur les lots périmés) |

### Défauts du backend relevés (voir [ERRORS.md §7](ERRORS.md#7-défauts-connus-des-messages))

- **D1**, **D2**, **D3** : messages « au today », « 0-2 décimales » et « au date de réception ». **Corrigés à l'étape 05** (correction centrale dans `ApiFormRequest`).
- **D4** : messages des déclencheurs sans accents. Non corrigé, reporté à l'audit final (avec la traduction des erreurs SQL 1406 et 1366 en 422).
- **F3 (audit final)** : formats non harmonisés. L'e-mail suit la RFC (`a@b` accepté) et le téléphone n'a aucun format, pour le personnel, les clients et les fournisseurs.
- **G1** : description de catégorie trop longue ⇒ 500. **Corrigé à l'étape 06** : 422 au-delà de 1 000 caractères.
- **P1** : `seuil_alerte` au-delà de la colonne `INT` ⇒ 500 ; **P2** : double message pour un prix avec virgule. **Corrigés à l'étape 07**.
- **CF1** : `qte_commandee` au-delà de la colonne `INT` ⇒ 500 ; **CF2** : double message pour un montant avec virgule ; **CF3** : réponse d'annulation sans `fournisseur`, `produit` ni `lots`. **Corrigés à l'étape 09**. Même risque de dépassement `INT` à vérifier pour les quantités de vente (étape 14).
- **L1**, **MV1**, **MV2** : dépassements `INT` de `qte_initiale`, `qte_mouvement` et `qte_actuelle` ⇒ 500 ; **L2** : double message pour une péremption invalide ; **L3** : réception datée d'avant la commande fournisseur acceptée ; **R1** : réponse de `POST /mouvements` sans `lot.produit` ; **R3** : `origine` inconnue ignorée. **Corrigés à l'étape 10** (avec un tri stable des lots). À l'audit : en SQL direct, `lot_stock` reste modifiable sans mouvement (aucun trigger de modification ; non atteignable par l'API).
- **À examiner à l'étape 16** : modifier `type_produit` après la validation d'une vente change la TVA de la facture établie ensuite (le type au moment de la vente n'est pas conservé).
- **A4** et **A5** : champs interdits (`cin`, `role`, `actif`, `mot_de_passe`) ou champ d'un autre rôle envoyés à `null` ou `""` dans `/personnel` : erreur 500 avec SQL visible en mode debug. **Corrigés à l'étape 05** : 422.

## Bilan

| Élément | Nombre |
|---|---|
| Endpoints documentés (tous vérifiés comme existants) | **68** |
| Modules | 14 : authentification, mon compte, personnel, système, catégories, produits, fournisseurs, commandes fournisseurs, lots, mouvements, stock, clients, ordonnances, ventes (commandes, lignes, préparations, factures) |
| Formulaires de saisie | **22**, plus les boutons d'action sans saisie et les filtres de liste |
| Rôles | **4** : administrateur, pharmacien, préparateur, gestionnaire de stock |
| Écarts cahier ↔ backend | 6 (E1 à E6) |
| Informations manquantes | 15 (M1 à M15) |
| Défauts relevés | 19 (D1 à D4, A4, A5, G1, P1, P2, CF1 à CF3, L1 à L3, MV1, MV2, R1, R3) : 5 corrigés à l'étape 05, G1 à l'étape 06, P1 et P2 à l'étape 07, CF1 à CF3 à l'étape 09, L1 à L3, MV1, MV2, R1 et R3 à l'étape 10, D4 reporté |
