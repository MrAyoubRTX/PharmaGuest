# Authentification et rôles

Sources : `app/Http/Controllers/Api/AuthController.php`, `config/sanctum.php`, `config/auth.php`, `config/cors.php`, `app/Http/Middleware/CompteActif.php` et `CheckRole.php`, `routes/api.php`, cahier des charges §7.8, §7.9 et O02.

## 1. Principe

- L'API utilise **Laravel Sanctum en mode jeton** (« personal access token »). Il n'y a **ni cookie, ni session, ni CSRF** : chaque requête porte le jeton dans l'en-tête `Authorization: Bearer <token>`.
- Les comptes sont ceux de la table `personnel` (identifiant : CIN). Il n'y a **pas d'inscription publique** : seul un administrateur crée les comptes (O01).
- Il n'existe **pas de « mot de passe oublié » en libre-service** : un administrateur réinitialise le mot de passe (O05, RG88).

## 2. Le jeton

| Propriété | Valeur |
|---|---|
| Format | `<id>\|pharmagest_<secret>`, par exemple `1\|pharmagest_JeW5093f…` (à stocker et renvoyer **en entier**) |
| Obtention | `POST /api/v1/auth/login`, champ `data.token` |
| Durée de vie | **480 minutes (8 heures)** à partir de la connexion ; `data.expires_at` donne l'échéance (ISO 8601, UTC) |
| Rafraîchissement | **Aucun.** À l'échéance, toute requête renvoie 401 : l'utilisateur doit se reconnecter |
| Plusieurs connexions | Autorisées : chaque connexion crée un jeton distinct (un par navigateur ou appareil) |
| Limitation | `POST /auth/login` : 5 essais par minute et par adresse IP, puis 429 |

**Un jeton devient invalide (401)** lorsque :

1. il a expiré (480 minutes) ;
2. l'utilisateur s'est déconnecté (`POST /auth/logout`), ce qui ne révoque que ce jeton-là ;
3. un administrateur a **désactivé** le compte : tous ses jetons sont révoqués ;
4. un administrateur a **réinitialisé** son mot de passe : tous ses jetons sont révoqués ;
5. l'utilisateur a **changé son mot de passe** depuis un autre navigateur : tous ses jetons sont révoqués, **sauf** celui qui a servi au changement.

**Compte désactivé alors qu'un jeton existe encore** : la désactivation par l'API révoque déjà les jetons (cas 3, réponse 401). Si le compte a été désactivé autrement, directement en base par exemple, le middleware `compte.actif` renvoie à la requête suivante `403 Ce compte est désactivé. Contactez un administrateur.` et supprime le jeton. Dans les deux cas, le frontend doit déconnecter l'utilisateur.

## 3. Cycle de connexion

```
[Page Connexion] --POST /auth/login--> 200 : stocker token + expires_at + personnel
                                       401 : "Identifiants incorrects."      (rester)
                                       403 : "Ce compte est désactivé…"      (rester)
                                       422 : erreurs sous les champs         (rester)
                                       429 : "Trop de tentatives…"           (attendre)
        |
        v
[Application] chaque requête : Authorization: Bearer <token>
        |   401 sur n'importe quelle route  -> effacer le jeton, aller à /connexion
        |   403 « compte désactivé »        -> effacer le jeton, aller à /connexion avec le message
        v
[Déconnexion] POST /auth/logout (200), puis effacer le jeton localement
              (effacer aussi en cas d'erreur réseau ou de 401)
```

**Au rechargement de la page** : si un jeton est stocké et que `expires_at` n'est pas dépassé, appeler `GET /auth/me`. Une réponse 200 restaure l'utilisateur ; une réponse 401 ou 403 efface le jeton.

**Profil reçu** (identique dans `login.data.personnel`, `GET /auth/me` et `GET /mon-compte`) :

```json
{
    "cin": "AB123456",
    "nom_personnel": "Benali",
    "prenom_personnel": "Karim",
    "email_personnel": "k.benali@pharmagest.ma",
    "tel_personnel": "0661234567",
    "date_naissance": "1990-01-01",
    "ville": "Casablanca",
    "adresse_personnel": "12 rue Ibn Sina, Maarif",
    "photo": null,
    "role": "ADMINISTRATEUR",
    "actif": true,
    "date_creation": "2026-12-22T18:46:49+00:00",
    "details_role": { "date_nomination": null }
}
```

`details_role` dépend du rôle : `date_nomination` (administrateur), `numero_inscription_ordre` (pharmacien), `numero_diplome` (préparateur), `depot_affecte` (gestionnaire). Le mot de passe et son hash ne sont **jamais** renvoyés.

## 4. Stockage du jeton côté React

Le cahier des charges ne l'impose pas. Recommandation pour ce projet :

| Option | Avantage | Inconvénient |
|---|---|---|
| **`sessionStorage`** (recommandé) | Effacé à la fermeture de l'onglet, ce qui convient à un poste de comptoir partagé | Une reconnexion est nécessaire à chaque nouvel onglet |
| `localStorage` | Survit à la fermeture du navigateur | Reste sur un poste partagé si l'on oublie de se déconnecter |
| Mémoire seule (état React) | Le plus sûr | Perdu à chaque rechargement de page |

Dans tous les cas, ne pas afficher le jeton, ne pas l'écrire dans la console et ne pas le mettre dans une URL. Comme l'API n'utilise pas de cookie, `credentials: 'include'` est inutile.

## 5. CORS et appels depuis React

`config/cors.php` (non modifié) :

| Clé | Valeur | Conséquence |
|---|---|---|
| `paths` | `api/*`, `sanctum/csrf-cookie` | Toute l'API est concernée |
| `allowed_origins` | `*` | Un frontend sur `http://localhost:5173` (Vite) peut appeler `http://localhost:8000` |
| `allowed_methods` / `allowed_headers` | `*` | `Authorization` et `Content-Type` sont autorisés |
| `supports_credentials` | `false` | Pas de cookie, ce qui convient au mode jeton |
| `exposed_headers` | `[]` | Le navigateur **ne laisse pas lire** `Retry-After` ni `X-RateLimit-*` en JavaScript. Utiliser le texte du message 429, qui contient le délai |

L'origine `*` convient au développement. Pour la production, il faudra limiter `allowed_origins` à l'adresse réelle du frontend ; ce n'est pas encore configuré.

## 6. Rôles et droits (§7.9)

Quatre rôles, valeurs exactes du champ `role` : `ADMINISTRATEUR`, `PHARMACIEN`, `PREPARATEUR`, `GESTIONNAIRE`. Un membre n'a **qu'un seul rôle** (RG03, RG04), et ce rôle ne change jamais : il faut créer un nouveau compte (déclencheur `trg_personnel_bu`).

| Domaine (§7.9) | Administrateur | Pharmacien | Préparateur | Gestionnaire |
|---|---|---|---|---|
| Comptes de tout le personnel | **Oui** | Non | Non | Non |
| Son propre compte | Oui | Oui | Oui | Oui |
| Catégories, produits, fournisseurs | Non | **Lecture** | Non | **Oui** |
| Commandes fournisseurs, lots, mouvements | Non | Non | Non | **Oui** |
| Clients et ordonnances | Non | **Oui** | Non | Non |
| Création, validation et annulation des commandes | Non | **Oui** | Non | Non |
| Consultation des commandes | **Oui** | **Oui** | **Oui** | Non |
| Préparation des produits | Non | Non | **Oui** | Non |
| Factures, paiement et remise | Non | **Oui** | Non | Non |
| Consultation des informations du système | **Oui** | Non | Non | Non |

Ce tableau correspond exactement aux groupes de `routes/api.php` (vérifié). La liste détaillée, endpoint par endpoint, est dans [API_ENDPOINTS.md](API_ENDPOINTS.md#sommaire-et-matrice-des-droits).

### Conséquences pour l'interface

- **Filtrer les menus et les boutons** selon `personnel.role`. Le serveur refuse de toute façon (403), mais l'utilisateur ne doit pas voir d'action interdite.
- L'**administrateur ne voit ni clients, ni produits, ni stock** : il consulte les commandes (avec le nom du client, inclus dans la commande) et les informations du système.
- Le **préparateur** ne voit que les commandes (liste et détail) et la file des commandes à préparer.
- Le **pharmacien** lit le catalogue mais **ne voit pas le stock** (voir l'anomalie A7 dans [README.md](README.md)).

### Pages et routes React proposées par rôle

Ces pages sont une **proposition d'organisation** (le cahier ne définit pas d'écrans). Chaque page n'utilise que des endpoints autorisés au rôle.

| Page React proposée | A | Ph | Pr | G | Endpoints |
|---|---|---|---|---|---|
| `/connexion` | public | public | public | public | `POST /auth/login` |
| `/mon-compte` | ✔ | ✔ | ✔ | ✔ | `GET`/`PUT /mon-compte`, `PUT /mon-compte/mot-de-passe` |
| `/personnel`, `/personnel/nouveau`, `/personnel/:cin` | ✔ | | | | `/personnel…` |
| `/systeme` | ✔ | | | | `/systeme`, `/systeme/comptes`, `/systeme/sessions`, `/systeme/commandes` |
| `/commandes`, `/commandes/:id` | ✔ | ✔ | ✔ | | `GET /commandes`, `GET /commandes/{id}` |
| `/ventes/nouvelle` | | ✔ | | | `POST /commandes` (+ clients, produits, ordonnances) |
| `/clients`, `/clients/:id` | | ✔ | | | `/clients…` |
| `/ordonnances` | | ✔ | | | `/ordonnances…` |
| `/factures`, `/factures/:id` | | ✔ | | | `/factures…` |
| `/catalogue/produits`, `/catalogue/categories`, `/fournisseurs` | | lecture | | ✔ | `/produits…`, `/categories…`, `/fournisseurs…` |
| `/stock/lots`, `/stock/mouvements`, `/stock/alertes` | | | | ✔ | `/lots…`, `/mouvements…`, `/stock/faible`, `/stock/peremptions` |
| `/approvisionnement` | | | | ✔ | `/commandes-fournisseurs…` |
| `/preparations` | | | ✔ | | `GET /preparations`, `POST /commandes/{id}/preparations` |

**Page d'accueil après connexion** (proposition) : administrateur → `/systeme` ; pharmacien → `/ventes/nouvelle` ; préparateur → `/preparations` ; gestionnaire → `/stock/alertes`.
