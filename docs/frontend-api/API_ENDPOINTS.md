# Référence des endpoints de l'API PharmaGest

> Document généré à partir du code Laravel (routes, contrôleurs, FormRequests, Resources, déclencheurs) et de **réponses réelles** capturées sur la base de test `pharmagest_test`.
> Les exemples JSON sont exactement ceux renvoyés par l'API ; seuls les tableaux sont réduits à leur premier élément (c'est signalé sous chaque exemple concerné).

- **URL de base** : `http://localhost:8000/api/v1` en développement (`APP_URL` + préfixe `api/v1`). L'URL de production n'est pas définie dans le projet.
- **Format** : JSON UTF-8. Envoyer `Content-Type: application/json` et `Accept: application/json`.
- **Authentification** : en-tête `Authorization: Bearer <token>` sur toutes les routes sauf `POST /auth/login` (voir [AUTHENTICATION.md](AUTHENTICATION.md)).
- **Erreurs communes** (401, 403, 404, 405, 422, 429, 500) : détaillées dans [ERRORS.md](ERRORS.md). Elles ne sont rappelées ici que lorsqu'elles ont un sens particulier.
- **Nombre d'endpoints** : 68 (vérifiés un par un avec `php artisan route:list` et appelés réellement).

## Sommaire et matrice des droits

Colonnes : **A** administrateur, **Ph** pharmacien, **Pr** préparateur, **G** gestionnaire de stock. « ✔ » = autorisé.

| Méthode | URL (après /api/v1) | Fonction | A | Ph | Pr | G |  |
|---|---|---|---|---|---|---|---|
| `POST` | [`/auth/login`](#post-auth-login) | Se connecter | ✔ | ✔ | ✔ | ✔ | publique |
| `POST` | [`/auth/logout`](#post-auth-logout) | Se déconnecter | ✔ | ✔ | ✔ | ✔ |  |
| `GET` | [`/auth/me`](#get-auth-me) | Membre connecté | ✔ | ✔ | ✔ | ✔ |  |
| `GET` | [`/mon-compte`](#get-mon-compte) | Consulter son compte | ✔ | ✔ | ✔ | ✔ |  |
| `PUT` | [`/mon-compte`](#put-mon-compte) | Modifier son compte | ✔ | ✔ | ✔ | ✔ |  |
| `PUT` | [`/mon-compte/mot-de-passe`](#put-mon-compte-mot-de-passe) | Changer son mot de passe | ✔ | ✔ | ✔ | ✔ |  |
| `GET` | [`/personnel`](#get-personnel) | Lister le personnel | ✔ |  |  |  |  |
| `POST` | [`/personnel`](#post-personnel) | Créer un compte | ✔ |  |  |  |  |
| `GET` | [`/personnel/{cin}`](#get-personnel-cin-) | Consulter un membre | ✔ |  |  |  |  |
| `PUT` | [`/personnel/{cin}`](#put-personnel-cin-) | Modifier un membre | ✔ |  |  |  |  |
| `PATCH` | [`/personnel/{cin}/activer`](#patch-personnel-cin-activer) | Activer un compte | ✔ |  |  |  |  |
| `PATCH` | [`/personnel/{cin}/desactiver`](#patch-personnel-cin-desactiver) | Désactiver un compte | ✔ |  |  |  |  |
| `PUT` | [`/personnel/{cin}/mot-de-passe`](#put-personnel-cin-mot-de-passe) | Réinitialiser un mot de passe | ✔ |  |  |  |  |
| `GET` | [`/systeme`](#get-systeme) | Informations du système | ✔ |  |  |  |  |
| `GET` | [`/systeme/comptes`](#get-systeme-comptes) | Statistiques des comptes | ✔ |  |  |  |  |
| `GET` | [`/systeme/sessions`](#get-systeme-sessions) | Sessions valides | ✔ |  |  |  |  |
| `GET` | [`/systeme/commandes`](#get-systeme-commandes) | Commandes par statut | ✔ |  |  |  |  |
| `GET` | [`/categories`](#get-categories) | Lister les catégories |  | ✔ |  | ✔ |  |
| `POST` | [`/categories`](#post-categories) | Créer une catégorie |  |  |  | ✔ |  |
| `GET` | [`/categories/{id_categorie}`](#get-categories-id-categorie-) | Consulter une catégorie |  | ✔ |  | ✔ |  |
| `PUT` | [`/categories/{id_categorie}`](#put-categories-id-categorie-) | Modifier une catégorie |  |  |  | ✔ |  |
| `DELETE` | [`/categories/{id_categorie}`](#delete-categories-id-categorie-) | Supprimer une catégorie |  |  |  | ✔ |  |
| `GET` | [`/produits`](#get-produits) | Lister les produits |  | ✔ |  | ✔ |  |
| `POST` | [`/produits`](#post-produits) | Créer un produit |  |  |  | ✔ |  |
| `GET` | [`/produits/{id_produit}`](#get-produits-id-produit-) | Consulter un produit |  | ✔ |  | ✔ |  |
| `PUT` | [`/produits/{id_produit}`](#put-produits-id-produit-) | Modifier un produit |  |  |  | ✔ |  |
| `DELETE` | [`/produits/{id_produit}`](#delete-produits-id-produit-) | Supprimer un produit |  |  |  | ✔ |  |
| `GET` | [`/fournisseurs`](#get-fournisseurs) | Lister les fournisseurs |  | ✔ |  | ✔ |  |
| `POST` | [`/fournisseurs`](#post-fournisseurs) | Créer un fournisseur |  |  |  | ✔ |  |
| `GET` | [`/fournisseurs/{id_fournisseur}`](#get-fournisseurs-id-fournisseur-) | Consulter un fournisseur |  | ✔ |  | ✔ |  |
| `PUT` | [`/fournisseurs/{id_fournisseur}`](#put-fournisseurs-id-fournisseur-) | Modifier un fournisseur |  |  |  | ✔ |  |
| `DELETE` | [`/fournisseurs/{id_fournisseur}`](#delete-fournisseurs-id-fournisseur-) | Supprimer un fournisseur |  |  |  | ✔ |  |
| `GET` | [`/commandes-fournisseurs`](#get-commandes-fournisseurs) | Lister les commandes fournisseurs |  |  |  | ✔ |  |
| `POST` | [`/commandes-fournisseurs`](#post-commandes-fournisseurs) | Commander à un fournisseur |  |  |  | ✔ |  |
| `GET` | [`/commandes-fournisseurs/{id_cmd_fourn}`](#get-commandes-fournisseurs-id-cmd-fourn-) | Consulter une commande fournisseur |  |  |  | ✔ |  |
| `PATCH` | [`/commandes-fournisseurs/{id_cmd_fourn}/annuler`](#patch-commandes-fournisseurs-id-cmd-fourn-annuler) | Annuler une commande fournisseur |  |  |  | ✔ |  |
| `GET` | [`/lots`](#get-lots) | Lister les lots |  |  |  | ✔ |  |
| `POST` | [`/lots`](#post-lots) | Réceptionner un lot |  |  |  | ✔ |  |
| `GET` | [`/lots/{id_lot}`](#get-lots-id-lot-) | Consulter un lot |  |  |  | ✔ |  |
| `GET` | [`/mouvements`](#get-mouvements) | Lister les mouvements |  |  |  | ✔ |  |
| `POST` | [`/mouvements`](#post-mouvements) | Saisir un mouvement manuel |  |  |  | ✔ |  |
| `GET` | [`/mouvements/{id_mouvement}`](#get-mouvements-id-mouvement-) | Consulter un mouvement |  |  |  | ✔ |  |
| `GET` | [`/stock/faible`](#get-stock-faible) | Produits en stock faible |  |  |  | ✔ |  |
| `GET` | [`/stock/peremptions`](#get-stock-peremptions) | Lots bientôt périmés |  |  |  | ✔ |  |
| `GET` | [`/clients`](#get-clients) | Lister les clients |  | ✔ |  |  |  |
| `POST` | [`/clients`](#post-clients) | Enregistrer un client |  | ✔ |  |  |  |
| `GET` | [`/clients/{id_client}`](#get-clients-id-client-) | Fiche client |  | ✔ |  |  |  |
| `PUT` | [`/clients/{id_client}`](#put-clients-id-client-) | Modifier un client |  | ✔ |  |  |  |
| `GET` | [`/ordonnances`](#get-ordonnances) | Lister les ordonnances |  | ✔ |  |  |  |
| `POST` | [`/ordonnances`](#post-ordonnances) | Enregistrer une ordonnance |  | ✔ |  |  |  |
| `GET` | [`/ordonnances/{id_ordonnance}`](#get-ordonnances-id-ordonnance-) | Consulter une ordonnance |  | ✔ |  |  |  |
| `PATCH` | [`/ordonnances/{id_ordonnance}/verifier`](#patch-ordonnances-id-ordonnance-verifier) | Vérifier une ordonnance |  | ✔ |  |  |  |
| `GET` | [`/commandes`](#get-commandes) | Lister les commandes | ✔ | ✔ | ✔ |  |  |
| `POST` | [`/commandes`](#post-commandes) | Créer une commande |  | ✔ |  |  |  |
| `GET` | [`/commandes/{id_commande}`](#get-commandes-id-commande-) | Détail d'une commande | ✔ | ✔ | ✔ |  |  |
| `PATCH` | [`/commandes/{id_commande}/ordonnance`](#patch-commandes-id-commande-ordonnance) | Rattacher / détacher l'ordonnance |  | ✔ |  |  |  |
| `PATCH` | [`/commandes/{id_commande}/valider`](#patch-commandes-id-commande-valider) | Valider une commande |  | ✔ |  |  |  |
| `PATCH` | [`/commandes/{id_commande}/annuler`](#patch-commandes-id-commande-annuler) | Annuler une commande |  | ✔ |  |  |  |
| `PATCH` | [`/commandes/{id_commande}/remettre`](#patch-commandes-id-commande-remettre) | Remettre la commande au client |  | ✔ |  |  |  |
| `POST` | [`/commandes/{id_commande}/lignes`](#post-commandes-id-commande-lignes) | Ajouter un produit |  | ✔ |  |  |  |
| `PUT` | [`/commandes/{id_commande}/lignes/{id_produit}`](#put-commandes-id-commande-lignes-id-produit-) | Modifier la quantité |  | ✔ |  |  |  |
| `DELETE` | [`/commandes/{id_commande}/lignes/{id_produit}`](#delete-commandes-id-commande-lignes-id-produit-) | Retirer un produit |  | ✔ |  |  |  |
| `GET` | [`/preparations`](#get-preparations) | Commandes à préparer |  |  | ✔ |  |  |
| `POST` | [`/commandes/{id_commande}/preparations`](#post-commandes-id-commande-preparations) | Préparer un produit |  |  | ✔ |  |  |
| `GET` | [`/factures`](#get-factures) | Lister les factures |  | ✔ |  |  |  |
| `POST` | [`/factures`](#post-factures) | Établir la facture |  | ✔ |  |  |  |
| `GET` | [`/factures/{id_facture}`](#get-factures-id-facture-) | Consulter une facture |  | ✔ |  |  |  |
| `PATCH` | [`/factures/{id_facture}/payer`](#patch-factures-id-facture-payer) | Enregistrer le paiement |  | ✔ |  |  |  |


---

## Authentification

<a id="post-auth-login"></a>
### `POST /api/v1/auth/login` — Se connecter

|  |  |
|---|---|
| Authentification | Non |
| Rôles autorisés | Aucun (route publique) |
| Cahier des charges | O02, RG06, RG07, RG68 |

Vérifie l'e-mail et le mot de passe d'un membre du personnel et renvoie un jeton Sanctum (Bearer) valable 480 minutes, avec le profil du membre. Limité à **5 tentatives par minute** (par adresse IP).

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `email_personnel` | string | oui | e-mail valide, 100 caractères max. Les espaces autour sont retirés. |
| `mot_de_passe` | string | oui | 255 caractères max. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `POST /api/v1/auth/login`

```json
{
    "email_personnel": "k.benali@pharmagest.ma",
    "mot_de_passe": "Pharma2026"
}
```

Réponse `200` :

```json
{
    "message": "Connexion réussie.",
    "data": {
        "token": "1|pharmagest_JeW5093f9rMVK3yRSy1G9slYOrxnLB8ZU7ngOvPKceb9d95b",
        "token_type": "Bearer",
        "expires_at": "2026-12-23T02:46:49+00:00",
        "personnel": {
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
            "details_role": {
                "date_nomination": null
            }
        }
    }
}
```

En-têtes : `x-ratelimit-limit: 5`, `x-ratelimit-remaining: 4`

</details>

<details><summary><b>Exemple — réponse 401</b></summary>

Requête : `POST /api/v1/auth/login`

```json
{
    "email_personnel": "k.benali@pharmagest.ma",
    "mot_de_passe": "Faux12345"
}
```

Réponse `401` :

```json
{
    "message": "Identifiants incorrects.",
    "data": null
}
```

En-têtes : `x-ratelimit-limit: 5`, `x-ratelimit-remaining: 4`

</details>

<details><summary><b>Exemple — réponse 403</b></summary>

Requête : `POST /api/v1/auth/login`

```json
{
    "email_personnel": "o.idrissi@pharmagest.ma",
    "mot_de_passe": "Pharma2026"
}
```

Réponse `403` :

```json
{
    "message": "Ce compte est désactivé. Contactez un administrateur.",
    "data": null
}
```

En-têtes : `x-ratelimit-limit: 5`, `x-ratelimit-remaining: 4`

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/auth/login`

```json
{
    "email_personnel": "pas-un-email"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "email_personnel": [
            "L'adresse e-mail n'est pas valide."
        ],
        "mot_de_passe": [
            "Le mot de passe est obligatoire."
        ]
    }
}
```

En-têtes : `x-ratelimit-limit: 5`, `x-ratelimit-remaining: 4`

</details>

<details><summary><b>Exemple — réponse 429</b></summary>

Requête : `POST /api/v1/auth/login`

```json
{
    "email_personnel": "x@y.ma",
    "mot_de_passe": "x"
}
```

Réponse `429` :

```json
{
    "message": "Trop de tentatives. Réessayez dans 60 secondes.",
    "data": null
}
```

En-têtes : `x-ratelimit-limit: 5`, `x-ratelimit-remaining: 0`, `retry-after: 60`

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 401 | `Identifiants incorrects.` | E-mail inconnu **ou** mot de passe faux (même message dans les deux cas, volontairement). |
| 403 | `Ce compte est désactivé. Contactez un administrateur.` | Bons identifiants mais compte désactivé (RG06). Aucun jeton créé. |
| 429 | `Trop de tentatives. Réessayez dans N secondes.` | Plus de 5 essais en 1 minute. En-têtes `Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`. |

_Erreurs communes possibles : 422 (validation). Voir [ERRORS.md](ERRORS.md)._

> **Note** — `data.token` est à envoyer ensuite dans l'en-tête `Authorization: Bearer <token>`.
>
> **Note** — `data.expires_at` (ISO 8601, UTC) : au-delà, toute requête renvoie 401. Il n'existe **pas** de route de rafraîchissement du jeton.


<a id="post-auth-logout"></a>
### `POST /api/v1/auth/logout` — Se déconnecter

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Tous les rôles (membre connecté) |
| Cahier des charges | O02 |

Révoque **uniquement** le jeton utilisé pour la requête. Les autres sessions du membre (autres navigateurs) restent valides.

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `POST /api/v1/auth/logout`

Réponse `200` :

```json
{
    "message": "Déconnexion réussie.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 401</b></summary>

Requête : `GET /api/v1/auth/me`

Réponse `401` :

```json
{
    "message": "Non authentifié : jeton absent, invalide ou expiré.",
    "data": null
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé). Voir [ERRORS.md](ERRORS.md)._


<a id="get-auth-me"></a>
### `GET /api/v1/auth/me` — Membre connecté

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Tous les rôles (membre connecté) |
| Cahier des charges | O02 |

Renvoie le profil du membre propriétaire du jeton (même forme que `personnel`). À appeler au démarrage de l'application pour restaurer la session.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/auth/me`

Réponse `200` :

```json
{
    "message": "Membre connecté.",
    "data": {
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
        "details_role": {
            "date_nomination": null
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 401</b></summary>

Requête : `GET /api/v1/auth/me`

Réponse `401` :

```json
{
    "message": "Non authentifié : jeton absent, invalide ou expiré.",
    "data": null
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé). Voir [ERRORS.md](ERRORS.md)._


---

## Mon compte

<a id="get-mon-compte"></a>
### `GET /api/v1/mon-compte` — Consulter son compte

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Tous les rôles (membre connecté) |
| Cahier des charges | O03, RG85, §7.9 |

Profil du membre connecté. Contenu identique à `/auth/me`, message différent.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/mon-compte`

Réponse `200` :

```json
{
    "message": "Mon compte.",
    "data": {
        "cin": "C789012",
        "nom_personnel": "Ouali",
        "prenom_personnel": "Youssef",
        "email_personnel": "y.ouali@pharmagest.ma",
        "tel_personnel": "0663456789",
        "date_naissance": "1995-09-30",
        "ville": "Casablanca",
        "adresse_personnel": null,
        "photo": null,
        "role": "PREPARATEUR",
        "actif": true,
        "date_creation": "2026-12-22T18:46:50+00:00",
        "details_role": {
            "numero_diplome": "DTP-2017-112"
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé). Voir [ERRORS.md](ERRORS.md)._


<a id="put-mon-compte"></a>
### `PUT /api/v1/mon-compte` — Modifier son compte

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Tous les rôles (membre connecté) |
| Cahier des charges | O03, RG85, RG87 |

Le membre modifie **uniquement** son e-mail, son téléphone, son adresse et sa date de naissance. Tous les champs sont facultatifs : n'envoyer que ceux qui changent.

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `email_personnel` | string | non | e-mail valide, 100 max, unique (son propre e-mail est accepté). Ne peut pas être vide s'il est envoyé. |
| `tel_personnel` | string | non | 20 max. Ne peut pas être vide s'il est envoyé. |
| `adresse_personnel` | string \| null | non | 200 max. `null` efface l'adresse. |
| `date_naissance` | date `AAAA-MM-JJ` | non | Strictement antérieure à aujourd'hui. |
| `cin`, `nom_personnel`, `prenom_personnel`, `ville`, `photo`, `role`, `actif`, `mot_de_passe`, `date_creation` | — | **interdits** | Présents (même vides) ⇒ 422 « Le champ X ne peut pas être modifié ici. » |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/mon-compte`

```json
{
    "tel_personnel": "0670000001",
    "adresse_personnel": "8 rue Allal Ben Abdellah"
}
```

Réponse `200` :

```json
{
    "message": "Compte mis à jour.",
    "data": {
        "cin": "C789012",
        "nom_personnel": "Ouali",
        "prenom_personnel": "Youssef",
        "email_personnel": "y.ouali@pharmagest.ma",
        "tel_personnel": "0670000001",
        "date_naissance": "1995-09-30",
        "ville": "Casablanca",
        "adresse_personnel": "8 rue Allal Ben Abdellah",
        "photo": null,
        "role": "PREPARATEUR",
        "actif": true,
        "date_creation": "2026-12-22T18:46:50+00:00",
        "details_role": {
            "numero_diplome": "DTP-2017-112"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PUT /api/v1/mon-compte`

```json
{
    "role": "ADMINISTRATEUR",
    "date_naissance": "2099-01-01"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "date_naissance": [
            "La date de naissance doit être antérieure à aujourd'hui."
        ],
        "role": [
            "Le champ rôle ne peut pas être modifié ici."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="put-mon-compte-mot-de-passe"></a>
### `PUT /api/v1/mon-compte/mot-de-passe` — Changer son mot de passe

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Tous les rôles (membre connecté) |
| Cahier des charges | O04, RG86 |

Exige l'ancien mot de passe. Après succès, **toutes les autres sessions du membre sont fermées** ; la session courante reste valide (choix de sécurité validé, non imposé par le cahier).

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `ancien_mot_de_passe` | string | oui | Doit correspondre au mot de passe actuel. |
| `nouveau_mot_de_passe` | string | oui | 8 caractères min, au moins une majuscule, une minuscule et un chiffre ; différent de l'ancien. |
| `nouveau_mot_de_passe_confirmation` | string | oui | Identique à `nouveau_mot_de_passe`. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/mon-compte/mot-de-passe`

```json
{
    "ancien_mot_de_passe": "Nouveau2026",
    "nouveau_mot_de_passe": "Prepa2027x",
    "nouveau_mot_de_passe_confirmation": "Prepa2027x"
}
```

Réponse `200` :

```json
{
    "message": "Mot de passe modifié.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PUT /api/v1/mon-compte/mot-de-passe`

```json
{
    "ancien_mot_de_passe": "Faux",
    "nouveau_mot_de_passe": "abc",
    "nouveau_mot_de_passe_confirmation": "abd"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "ancien_mot_de_passe": [
            "L'ancien mot de passe est incorrect."
        ],
        "nouveau_mot_de_passe": [
            "La confirmation du champ nouveau mot de passe ne correspond pas."
        ]
    }
}
```

_Tableaux réduits : `errors.nouveau_mot_de_passe` : 4 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


---

## Personnel (administrateur)

<a id="get-personnel"></a>
### `GET /api/v1/personnel` — Lister le personnel

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | RG05, §7.9 |

Liste paginée, triée par nom puis prénom. Chaque membre inclut `details_role`.

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `role` | ADMINISTRATEUR \| PHARMACIEN \| PREPARATEUR \| GESTIONNAIRE | Filtre par rôle (valeur exacte). |
| `actif` | 1 \| 0 \| true \| false | Filtre par statut. Absent = tous. |
| `q` | texte | Recherche partielle dans CIN, nom, prénom et e-mail. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/personnel?role=PHARMACIEN&actif=1&par_page=10`

Réponse `200` :

```json
{
    "message": "Liste du personnel.",
    "data": [
        {
            "cin": "BK456789",
            "nom_personnel": "El Amrani",
            "prenom_personnel": "Salma",
            "email_personnel": "s.elamrani@pharmagest.ma",
            "tel_personnel": "0662345678",
            "date_naissance": "1988-04-12",
            "ville": "Rabat",
            "adresse_personnel": "5 avenue Hassan II",
            "photo": null,
            "role": "PHARMACIEN",
            "actif": true,
            "date_creation": "2026-12-22T18:46:49+00:00",
            "details_role": {
                "numero_inscription_ordre": "CNOP-2015-0457"
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 10,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-personnel"></a>
### `POST /api/v1/personnel` — Créer un compte

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | O01, RG01 à RG05, RG69 |

Crée un membre actif. La base crée automatiquement la fiche du rôle (héritage XT) ; le champ propre au rôle est enregistré dans cette fiche.

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `cin` | string | oui | 1 ou 2 lettres puis 1 à 10 chiffres (`^[A-Z]{1,2}[0-9]{1,10}$`), 12 max, unique. **Mis en majuscules et sans espaces par le serveur** (`bk456789` ⇒ `BK456789`). |
| `nom_personnel` | string | oui | 50 max. |
| `prenom_personnel` | string | oui | 50 max. |
| `date_naissance` | date `AAAA-MM-JJ` | oui | Antérieure à aujourd'hui. |
| `ville` | string | oui | 50 max. |
| `adresse_personnel` | string \| null | non | 200 max. |
| `tel_personnel` | string | oui | 20 max (aucun format imposé). |
| `email_personnel` | string | oui | e-mail valide, 100 max, unique. |
| `mot_de_passe` | string | oui | 8 min, majuscule + minuscule + chiffre. |
| `mot_de_passe_confirmation` | string | oui | Identique à `mot_de_passe`. |
| `role` | enum | oui | `ADMINISTRATEUR`, `PHARMACIEN`, `PREPARATEUR`, `GESTIONNAIRE`. |
| `date_nomination` | date \| null | non | Autorisé **seulement** si `role = ADMINISTRATEUR`. |
| `numero_inscription_ordre` | string \| null | non | Seulement si `PHARMACIEN`. 30 max, unique. |
| `numero_diplome` | string \| null | non | Seulement si `PREPARATEUR`. 30 max. |
| `depot_affecte` | string \| null | non | Seulement si `GESTIONNAIRE`. 50 max. |
| `actif`, `photo`, `date_creation` | — | **interdits** | Présents (même `null` ou vides) ⇒ 422 « Le champ X ne peut pas être envoyé à la création du compte. » Le compte est toujours créé actif. |

Un champ propre à un **autre** rôle est refusé dès qu'il est présent, même `null` ou vide : 422 « Le champ dépôt affecté concerne uniquement le rôle gestionnaire de stock. »

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/personnel`

```json
{
    "cin": "bk456789",
    "nom_personnel": "El Amrani",
    "prenom_personnel": "Salma",
    "date_naissance": "1988-04-12",
    "ville": "Rabat",
    "adresse_personnel": "5 avenue Hassan II",
    "tel_personnel": "0662345678",
    "email_personnel": "s.elamrani@pharmagest.ma",
    "mot_de_passe": "Pharma2026",
    "mot_de_passe_confirmation": "Pharma2026",
    "role": "PHARMACIEN",
    "numero_inscription_ordre": "CNOP-2015-0457"
}
```

Réponse `201` :

```json
{
    "message": "Compte créé.",
    "data": {
        "cin": "BK456789",
        "nom_personnel": "El Amrani",
        "prenom_personnel": "Salma",
        "email_personnel": "s.elamrani@pharmagest.ma",
        "tel_personnel": "0662345678",
        "date_naissance": "1988-04-12",
        "ville": "Rabat",
        "adresse_personnel": "5 avenue Hassan II",
        "photo": null,
        "role": "PHARMACIEN",
        "actif": true,
        "date_creation": "2026-12-22T18:46:49+00:00",
        "details_role": {
            "numero_inscription_ordre": "CNOP-2015-0457"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/personnel`

```json
{
    "cin": "123",
    "role": "PHARMACIEN",
    "mot_de_passe": "abc",
    "depot_affecte": "X"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "cin": [
            "Le format du champ CIN est invalide."
        ],
        "nom_personnel": [
            "Le champ nom est obligatoire."
        ],
        "prenom_personnel": [
            "Le champ prénom est obligatoire."
        ],
        "date_naissance": [
            "Le champ date de naissance est obligatoire."
        ],
        "ville": [
            "Le champ ville est obligatoire."
        ],
        "tel_personnel": [
            "Le champ téléphone est obligatoire."
        ],
        "email_personnel": [
            "Le champ e-mail est obligatoire."
        ],
        "mot_de_passe": [
            "La confirmation du champ mot de passe ne correspond pas."
        ],
        "depot_affecte": [
            "Le champ dépôt affecté concerne uniquement le rôle gestionnaire de stock."
        ]
    }
}
```

_Tableaux réduits : `errors.mot_de_passe` : 4 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._

> **Note** — Le champ `photo` existe dans la base et dans la réponse, mais **aucune route ne permet de l'enregistrer** (toujours `null`).


<a id="get-personnel-cin-"></a>
### `GET /api/v1/personnel/{cin}` — Consulter un membre

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | RG05 |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `cin` | CIN exact, sensible à la casse (ex. `BK456789`). |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/personnel/BK456789`

Réponse `200` :

```json
{
    "message": "Membre du personnel.",
    "data": {
        "cin": "BK456789",
        "nom_personnel": "El Amrani",
        "prenom_personnel": "Salma",
        "email_personnel": "s.elamrani@pharmagest.ma",
        "tel_personnel": "0662345678",
        "date_naissance": "1988-04-12",
        "ville": "Rabat",
        "adresse_personnel": "5 avenue Hassan II",
        "photo": null,
        "role": "PHARMACIEN",
        "actif": true,
        "date_creation": "2026-12-22T18:46:49+00:00",
        "details_role": {
            "numero_inscription_ordre": "CNOP-2015-0457"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 404</b></summary>

Requête : `GET /api/v1/personnel/ZZ000000`

Réponse `404` :

```json
{
    "message": "Ressource introuvable.",
    "data": null
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="put-personnel-cin-"></a>
### `PUT /api/v1/personnel/{cin}` — Modifier un membre

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | RG05, RG69, RG87 |

Modification partielle (n'envoyer que les champs modifiés). `PATCH` est accepté aussi. Le rôle ne peut jamais changer (créer un nouveau compte).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `cin` | CIN du membre. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `nom_personnel`, `prenom_personnel`, `ville` | string | non | 50 max, non vides s'ils sont envoyés. |
| `date_naissance` | date | non | Antérieure à aujourd'hui. |
| `adresse_personnel` | string \| null | non | 200 max. |
| `tel_personnel` | string | non | 20 max. |
| `email_personnel` | string | non | e-mail, 100 max, unique (hors ce membre). |
| `champ du rôle` | string \| date \| null | non | Seulement celui du rôle **actuel** du membre (`date_nomination`, `numero_inscription_ordre`, `numero_diplome` ou `depot_affecte`) ; `null` le vide. Celui d'un autre rôle ⇒ 422 « … concerne uniquement le rôle … », même `null` ou vide. |
| `cin`, `role`, `actif`, `mot_de_passe`, `photo`, `date_creation` | — | **interdits** | Présents (même `null` ou vides) ⇒ 422 « Le champ X ne peut pas être modifié ici. » |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/personnel/BK456789`

```json
{
    "ville": "Salé",
    "numero_inscription_ordre": "CNOP-2015-0458"
}
```

Réponse `200` :

```json
{
    "message": "Compte mis à jour.",
    "data": {
        "cin": "BK456789",
        "nom_personnel": "El Amrani",
        "prenom_personnel": "Salma",
        "email_personnel": "s.elamrani@pharmagest.ma",
        "tel_personnel": "0662345678",
        "date_naissance": "1988-04-12",
        "ville": "Salé",
        "adresse_personnel": "5 avenue Hassan II",
        "photo": null,
        "role": "PHARMACIEN",
        "actif": true,
        "date_creation": "2026-12-22T18:46:49+00:00",
        "details_role": {
            "numero_inscription_ordre": "CNOP-2015-0458"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PUT /api/v1/personnel/BK456789`

```json
{
    "role": "ADMINISTRATEUR"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "role": [
            "Le champ rôle ne peut pas être modifié ici."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-personnel-cin-activer"></a>
### `PATCH /api/v1/personnel/{cin}/activer` — Activer un compte

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | O06, RG06 |

Aucun corps. Rend le compte à nouveau utilisable.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `cin` | CIN du membre. |

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/personnel/E901234/activer`

Réponse `200` :

```json
{
    "message": "Compte activé.",
    "data": {
        "cin": "E901234",
        "nom_personnel": "Idrissi",
        "prenom_personnel": "Omar",
        "email_personnel": "o.idrissi@pharmagest.ma",
        "tel_personnel": "0665678901",
        "date_naissance": "1982-11-05",
        "ville": "Fès",
        "adresse_personnel": null,
        "photo": null,
        "role": "ADMINISTRATEUR",
        "actif": true,
        "date_creation": "2026-12-22T18:46:50+00:00",
        "details_role": {
            "date_nomination": "2024-01-15"
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-personnel-cin-desactiver"></a>
### `PATCH /api/v1/personnel/{cin}/desactiver` — Désactiver un compte

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | O06, RG06, RG83 |

Aucun corps. **Tous les jetons du membre sont révoqués** (déconnexion immédiate partout). Le compte n'est jamais supprimé.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `cin` | CIN du membre. |

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/personnel/E901234/desactiver`

Réponse `200` :

```json
{
    "message": "Compte désactivé.",
    "data": {
        "cin": "E901234",
        "nom_personnel": "Idrissi",
        "prenom_personnel": "Omar",
        "email_personnel": "o.idrissi@pharmagest.ma",
        "tel_personnel": "0665678901",
        "date_naissance": "1982-11-05",
        "ville": "Fès",
        "adresse_personnel": null,
        "photo": null,
        "role": "ADMINISTRATEUR",
        "actif": false,
        "date_creation": "2026-12-22T18:46:50+00:00",
        "details_role": {
            "date_nomination": "2024-01-15"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/personnel/AB123456/desactiver`

Réponse `422` :

```json
{
    "message": "Il doit rester au moins un administrateur actif",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Il doit rester au moins un administrateur actif` | Tentative de désactiver le dernier administrateur actif (déclencheur, RG83). Peut concerner l'administrateur connecté lui-même. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="put-personnel-cin-mot-de-passe"></a>
### `PUT /api/v1/personnel/{cin}/mot-de-passe` — Réinitialiser un mot de passe

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | O05, RG88 |

Nouveau mot de passe **sans** l'ancien. Tous les jetons du membre sont révoqués : il doit se reconnecter.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `cin` | CIN du membre. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `mot_de_passe` | string | oui | 8 min, majuscule + minuscule + chiffre. |
| `mot_de_passe_confirmation` | string | oui | Identique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/personnel/C789012/mot-de-passe`

```json
{
    "mot_de_passe": "Nouveau2026",
    "mot_de_passe_confirmation": "Nouveau2026"
}
```

Réponse `200` :

```json
{
    "message": "Mot de passe réinitialisé.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PUT /api/v1/personnel/C789012/mot-de-passe`

```json
{
    "mot_de_passe": "Nouveau2026"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "mot_de_passe": [
            "La confirmation du champ nouveau mot de passe ne correspond pas."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


---

## Système (administrateur)

<a id="get-systeme"></a>
### `GET /api/v1/systeme` — Informations du système

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | RG65, RG67, §7.9 |

Tableau de bord technique, lecture seule. `environnement` vaut `local` en développement (`testing` dans l'exemple capturé).

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/systeme`

Réponse `200` :

```json
{
    "message": "Informations du système.",
    "data": {
        "application": {
            "nom": "PharmaGest",
            "environnement": "testing",
            "debug": true,
            "fuseau_horaire": "UTC",
            "langue": "fr",
            "version_laravel": "13.48.0",
            "version_php": "8.5.1"
        },
        "base_de_donnees": {
            "serveur": "MariaDB",
            "version": "10.4.32",
            "migrations": {
                "executees": 23,
                "en_attente": 0
            },
            "declencheurs": {
                "presents": 25,
                "attendus": 25
            },
            "contraintes_check": 12,
            "vue_stock_faible": true
        },
        "securite": {
            "duree_jetons_minutes": 480,
            "sessions_valides": 4
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="get-systeme-comptes"></a>
### `GET /api/v1/systeme/comptes` — Statistiques des comptes

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | §7.9 |

Nombre de comptes par rôle et par statut, administrateurs actifs, sessions valides. Les 4 rôles sont toujours présents (0 si vide).

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/systeme/comptes`

Réponse `200` :

```json
{
    "message": "Comptes du personnel.",
    "data": {
        "par_role": {
            "ADMINISTRATEUR": {
                "total": 2,
                "actifs": 1,
                "inactifs": 1
            },
            "PHARMACIEN": {
                "total": 1,
                "actifs": 1,
                "inactifs": 0
            },
            "PREPARATEUR": {
                "total": 1,
                "actifs": 1,
                "inactifs": 0
            },
            "GESTIONNAIRE": {
                "total": 1,
                "actifs": 1,
                "inactifs": 0
            }
        },
        "total": 5,
        "actifs": 4,
        "inactifs": 1,
        "administrateurs_actifs": 1,
        "sessions_valides": 4
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="get-systeme-sessions"></a>
### `GET /api/v1/systeme/sessions` — Sessions valides

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | §7.9 |

Liste paginée des seules sessions (jetons) encore utilisables : non expirées, non révoquées, compte actif. Triée par dernière utilisation. Ne contient ni jeton, ni e-mail, ni téléphone.

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/systeme/sessions?par_page=2`

Réponse `200` :

```json
{
    "message": "Sessions valides.",
    "data": [
        {
            "cin": "BK456789",
            "nom_personnel": "El Amrani",
            "prenom_personnel": "Salma",
            "role": "PHARMACIEN",
            "cree_le": "2026-12-22T18:46:50+00:00",
            "derniere_utilisation": "2026-12-22T18:46:55+00:00",
            "expire_le": "2026-12-23T02:46:50+00:00"
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 2,
        "total": 4,
        "derniere_page": 2
    }
}
```

_Tableaux réduits : `data` : 2 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="get-systeme-commandes"></a>
### `GET /api/v1/systeme/commandes` — Commandes par statut

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur |
| Cahier des charges | §7.9 |

Nombre de commandes par statut (les 5 statuts toujours présents), au total et pour aujourd'hui. « Aujourd'hui » = date du serveur en **UTC**.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/systeme/commandes`

Réponse `200` :

```json
{
    "message": "Commandes par statut.",
    "data": {
        "date_du_jour": "2026-12-22",
        "par_statut": {
            "EN_ATTENTE": {
                "total": 0,
                "aujourdhui": 0
            },
            "VALIDEE": {
                "total": 0,
                "aujourdhui": 0
            },
            "PREPAREE": {
                "total": 0,
                "aujourdhui": 0
            },
            "REMISE": {
                "total": 1,
                "aujourdhui": 1
            },
            "ANNULEE": {
                "total": 1,
                "aujourdhui": 1
            }
        },
        "total": 2,
        "aujourdhui": 2
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


---

## Catégories

<a id="get-categories"></a>
### `GET /api/v1/categories` — Lister les catégories

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire, Pharmacien |
| Cahier des charges | O07, RG13 |

**Non paginée** (pas de `meta`) : toutes les catégories, triées par libellé, avec `nombre_produits`. Mise en cache côté serveur, vidée à chaque création/modification/suppression de catégorie ou de produit **faite par l'API**. Une donnée écrite directement en base (seeder, SQL) n'apparaît qu'après la prochaine écriture par l'API ou `php artisan cache:clear` ; la fiche `GET /categories/{id}` n'est jamais en cache. Idéale pour alimenter une liste déroulante.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/categories`

Réponse `200` :

```json
{
    "message": "Liste des catégories.",
    "data": [
        {
            "id_categorie": 1,
            "libelle": "Antalgiques",
            "description": "Médicaments contre la douleur",
            "nombre_produits": 2
        }
    ]
}
```

_Tableaux réduits : `data` : 3 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-categories"></a>
### `POST /api/v1/categories` — Créer une catégorie

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O07 |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `libelle` | string | oui | 80 max, unique **sans tenir compte de la casse ni des accents** (`Hygiène` = `HYGIENE`). |
| `description` | string \| null | non | Texte libre, **1 000 caractères max**. `""` devient `null`. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/categories`

```json
{
    "libelle": "Antalgiques",
    "description": "Médicaments contre la douleur"
}
```

Réponse `201` :

```json
{
    "message": "Catégorie créée.",
    "data": {
        "id_categorie": 1,
        "libelle": "Antalgiques",
        "description": "Médicaments contre la douleur",
        "nombre_produits": 0
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/categories`

```json
{
    "libelle": "Antalgiques"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "libelle": [
            "Cette valeur de libellé est déjà utilisée."
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 403</b></summary>

Requête : `POST /api/v1/categories`

```json
{
    "libelle": "X"
}
```

Réponse `403` :

```json
{
    "message": "Accès refusé : cette action est réservée au rôle GESTIONNAIRE.",
    "data": null
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._

> **Note** — La réponse contient `nombre_produits`, comme la liste et la fiche : même structure partout.


<a id="get-categories-id-categorie-"></a>
### `GET /api/v1/categories/{id_categorie}` — Consulter une catégorie

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire, Pharmacien |
| Cahier des charges | O07 |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_categorie` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/categories/1`

Réponse `200` :

```json
{
    "message": "Catégorie.",
    "data": {
        "id_categorie": 1,
        "libelle": "Antalgiques",
        "description": "Médicaments contre la douleur",
        "nombre_produits": 2
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="put-categories-id-categorie-"></a>
### `PUT /api/v1/categories/{id_categorie}` — Modifier une catégorie

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O07 |

Modification partielle ; `PATCH` accepté.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_categorie` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `libelle` | string | non | 80 max, unique sans casse ni accents (hors cette catégorie), non vide s'il est envoyé. |
| `description` | string \| null | non | 1 000 caractères max ; `null` la vide. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/categories/4`

```json
{
    "libelle": "À supprimer"
}
```

Réponse `200` :

```json
{
    "message": "Catégorie mise à jour.",
    "data": {
        "id_categorie": 4,
        "libelle": "À supprimer",
        "description": null,
        "nombre_produits": 0
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="delete-categories-id-categorie-"></a>
### `DELETE /api/v1/categories/{id_categorie}` — Supprimer une catégorie

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O07 |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_categorie` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `DELETE /api/v1/categories/4`

Réponse `200` :

```json
{
    "message": "Catégorie supprimée.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 409</b></summary>

Requête : `DELETE /api/v1/categories/1`

Réponse `409` :

```json
{
    "message": "Opération impossible : cet élément est utilisé par d'autres données.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 409 | `Opération impossible : cet élément est utilisé par d'autres données.` | La catégorie contient encore des produits. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Produits

<a id="get-produits"></a>
### `GET /api/v1/produits` — Lister les produits

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire, Pharmacien |
| Cahier des charges | O07, RG12 à RG18 |

Liste paginée triée par nom commercial, chaque produit avec sa `categorie`. **Ne contient pas la quantité en stock** (voir anomalie A7).

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `q` | texte | Recherche partielle dans le nom commercial. |
| `id_categorie` | entier | Filtre par catégorie. |
| `type_produit` | MEDICAMENT \| PARAPHARMACIE | Filtre par type. |
| `ordonnance_obligatoire` | 1 \| 0 | Filtre. Absent = tous. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

Une valeur de filtre invalide ne produit **pas d'erreur** : `type_produit=XYZ` ou `id_categorie=abc` ⇒ liste vide ; `ordonnance_obligatoire=abc` est lu comme `0`. Utiliser des listes déroulantes pour ces filtres. La recherche `q` ignore la casse.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/produits?q=o&type_produit=MEDICAMENT&par_page=2`

Réponse `200` :

```json
{
    "message": "Liste des produits.",
    "data": [
        {
            "id_produit": 2,
            "nom_commercial": "Amoxicilline 1 g",
            "type_produit": "MEDICAMENT",
            "forme": "Gélule",
            "dosage": "1 g",
            "prix_achat": "30.75",
            "prix_vente": "48.50",
            "seuil_alerte": 10,
            "ordonnance_obligatoire": true,
            "id_categorie": 2,
            "categorie": {
                "id_categorie": 2,
                "libelle": "Antibiotiques",
                "description": null
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 2,
        "total": 3,
        "derniere_page": 2
    }
}
```

_Tableaux réduits : `data` : 2 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-produits"></a>
### `POST /api/v1/produits` — Créer un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O07, RG12 à RG18, RG71 |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `nom_commercial` | string | oui | 100 max. |
| `type_produit` | enum | oui | `MEDICAMENT` ou `PARAPHARMACIE` (détermine la TVA : 0 % / 20 %). |
| `forme` | string \| null | non | 50 max (ex. Comprimé). |
| `dosage` | string \| null | non | 30 max (ex. 1000 mg). |
| `prix_achat` | nombre | oui | ≥ 0, 2 décimales max, ≤ 99 999 999,99. |
| `prix_vente` | nombre | oui | ≥ 0, 2 décimales max, ≤ 99 999 999,99. |
| `seuil_alerte` | entier | oui | ≥ 0 et ≤ 2 147 483 647 (limite de la colonne `INT`). |
| `ordonnance_obligatoire` | booléen | oui | `true`/`false`, `1`/`0` ou `"1"`/`"0"`. Les chaînes `"true"`, `"false"`, `"oui"` sont **refusées** (422). |
| `id_categorie` | entier | oui | Catégorie existante. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/produits`

```json
{
    "nom_commercial": "Doliprane 1000 mg",
    "type_produit": "MEDICAMENT",
    "forme": "Comprimé",
    "dosage": "1000 mg",
    "prix_achat": 15.2,
    "prix_vente": 25,
    "seuil_alerte": 20,
    "ordonnance_obligatoire": false,
    "id_categorie": 1
}
```

Réponse `201` :

```json
{
    "message": "Produit créé.",
    "data": {
        "id_produit": 1,
        "nom_commercial": "Doliprane 1000 mg",
        "type_produit": "MEDICAMENT",
        "forme": "Comprimé",
        "dosage": "1000 mg",
        "prix_achat": "15.20",
        "prix_vente": "25.00",
        "seuil_alerte": 20,
        "ordonnance_obligatoire": false,
        "id_categorie": 1,
        "categorie": {
            "id_categorie": 1,
            "libelle": "Antalgiques",
            "description": "Médicaments contre la douleur"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/produits`

```json
{
    "nom_commercial": "",
    "type_produit": "AUTRE",
    "prix_achat": -1,
    "prix_vente": 12.345,
    "id_categorie": 999
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "nom_commercial": [
            "Le champ nom commercial est obligatoire."
        ],
        "type_produit": [
            "La valeur du champ type de produit est invalide."
        ],
        "prix_achat": [
            "Le champ prix d'achat doit être supérieur ou égal à 0."
        ],
        "prix_vente": [
            "Le champ prix de vente doit avoir au plus 2 décimales."
        ],
        "seuil_alerte": [
            "Le champ seuil d'alerte est obligatoire."
        ],
        "ordonnance_obligatoire": [
            "Le champ ordonnance obligatoire est obligatoire."
        ],
        "id_categorie": [
            "L'élément choisi pour catégorie n'existe pas."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._

> **Note** — Les prix sont renvoyés en **chaînes** à 2 décimales (`"48.50"`). Chaque prix ne renvoie qu'**un seul** message d'erreur : `"26,50"` ⇒ « … doit être un nombre. » (la virgule n'est pas acceptée). Deux produits peuvent porter le même nom ; un prix de vente inférieur au prix d'achat est accepté.


<a id="get-produits-id-produit-"></a>
### `GET /api/v1/produits/{id_produit}` — Consulter un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire, Pharmacien |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_produit` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/produits/2`

Réponse `200` :

```json
{
    "message": "Produit.",
    "data": {
        "id_produit": 2,
        "nom_commercial": "Amoxicilline 1 g",
        "type_produit": "MEDICAMENT",
        "forme": "Gélule",
        "dosage": "1 g",
        "prix_achat": "30.75",
        "prix_vente": "48.50",
        "seuil_alerte": 10,
        "ordonnance_obligatoire": true,
        "id_categorie": 2,
        "categorie": {
            "id_categorie": 2,
            "libelle": "Antibiotiques",
            "description": null
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="put-produits-id-produit-"></a>
### `PUT /api/v1/produits/{id_produit}` — Modifier un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

Modification partielle (`PATCH` accepté) : mêmes règles que la création, chaque champ devenant facultatif. Le prix modifié ne change pas les lignes de commande déjà créées (prix copié à l'ajout, RG48) ; une ligne ajoutée ensuite prend le nouveau prix. Rendre un produit « sur ordonnance » fera refuser la validation des commandes en attente qui le contiennent sans ordonnance acceptée (RG72). Changer `seuil_alerte` modifie immédiatement `GET /stock/faible` (RG40).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_produit` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| (tous les champs de la création) |  | non | Mêmes règles ; un champ envoyé ne peut pas être vide. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/produits/1`

```json
{
    "prix_vente": 26.5
}
```

Réponse `200` :

```json
{
    "message": "Produit mis à jour.",
    "data": {
        "id_produit": 1,
        "nom_commercial": "Doliprane 1000 mg",
        "type_produit": "MEDICAMENT",
        "forme": "Comprimé",
        "dosage": "1000 mg",
        "prix_achat": "15.20",
        "prix_vente": "26.50",
        "seuil_alerte": 20,
        "ordonnance_obligatoire": false,
        "id_categorie": 1,
        "categorie": {
            "id_categorie": 1,
            "libelle": "Antalgiques",
            "description": "Médicaments contre la douleur"
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="delete-produits-id-produit-"></a>
### `DELETE /api/v1/produits/{id_produit}` — Supprimer un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_produit` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `DELETE /api/v1/produits/4`

Réponse `200` :

```json
{
    "message": "Produit supprimé.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 409</b></summary>

Requête : `DELETE /api/v1/produits/1`

Réponse `409` :

```json
{
    "message": "Opération impossible : cet élément est utilisé par d'autres données.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 409 | `Opération impossible : cet élément est utilisé par d'autres données.` | Le produit figure dans une vente, un lot ou une commande fournisseur. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Fournisseurs

<a id="get-fournisseurs"></a>
### `GET /api/v1/fournisseurs` — Lister les fournisseurs

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire, Pharmacien |
| Cahier des charges | O08, RG19 à RG22 |

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `q` | texte | Recherche partielle dans la raison sociale **uniquement**, sans tenir compte de la casse. Le contact, le téléphone et l'e-mail ne sont pas cherchés. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

Tri par raison sociale. Pour une liste déroulante, `?par_page=100` (au-delà, passer à une recherche `q`).

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/fournisseurs?q=soth`

Réponse `200` :

```json
{
    "message": "Liste des fournisseurs.",
    "data": [
        {
            "id_fournisseur": 1,
            "raison_sociale": "Sothema Distribution",
            "contact": "M. Alaoui",
            "tel_fournisseur": "0522334455",
            "email_fournisseur": "commandes@sothema.ma",
            "adresse_fournisseur": "Zone industrielle, Bouskoura"
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-fournisseurs"></a>
### `POST /api/v1/fournisseurs` — Créer un fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O08 |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `raison_sociale` | string | oui | 100 max. **Pas d'unicité** : deux fournisseurs peuvent porter le même nom, même casse comprise (choix validé, le cahier n'impose rien). |
| `contact` | string \| null | non | 100 max. |
| `tel_fournisseur` | string \| null | non | 20 max, à envoyer en **chaîne** (un nombre JSON est refusé). Aucun format imposé. |
| `email_fournisseur` | string \| null | non | e-mail valide selon la RFC (`achats@sothema` est accepté), 100 max. |
| `adresse_fournisseur` | string \| null | non | 200 max. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/fournisseurs`

```json
{
    "raison_sociale": "Sothema Distribution",
    "contact": "M. Alaoui",
    "tel_fournisseur": "0522334455",
    "email_fournisseur": "commandes@sothema.ma",
    "adresse_fournisseur": "Zone industrielle, Bouskoura"
}
```

Réponse `201` :

```json
{
    "message": "Fournisseur créé.",
    "data": {
        "id_fournisseur": 1,
        "raison_sociale": "Sothema Distribution",
        "contact": "M. Alaoui",
        "tel_fournisseur": "0522334455",
        "email_fournisseur": "commandes@sothema.ma",
        "adresse_fournisseur": "Zone industrielle, Bouskoura"
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/fournisseurs`

```json
{
    "email_fournisseur": "x"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "raison_sociale": [
            "Le champ raison sociale est obligatoire."
        ],
        "email_fournisseur": [
            "Le champ e-mail doit être une adresse e-mail valide."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="get-fournisseurs-id-fournisseur-"></a>
### `GET /api/v1/fournisseurs/{id_fournisseur}` — Consulter un fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire, Pharmacien |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_fournisseur` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/fournisseurs/1`

Réponse `200` :

```json
{
    "message": "Fournisseur.",
    "data": {
        "id_fournisseur": 1,
        "raison_sociale": "Sothema Distribution",
        "contact": "M. Alaoui",
        "tel_fournisseur": "0522334455",
        "email_fournisseur": "commandes@sothema.ma",
        "adresse_fournisseur": "Zone industrielle, Bouskoura"
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="put-fournisseurs-id-fournisseur-"></a>
### `PUT /api/v1/fournisseurs/{id_fournisseur}` — Modifier un fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

Modification partielle (`PATCH` accepté), mêmes règles.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_fournisseur` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| (champs de la création) |  | non | Mêmes règles. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/fournisseurs/1`

```json
{
    "contact": "Mme Bennani"
}
```

Réponse `200` :

```json
{
    "message": "Fournisseur mis à jour.",
    "data": {
        "id_fournisseur": 1,
        "raison_sociale": "Sothema Distribution",
        "contact": "Mme Bennani",
        "tel_fournisseur": "0522334455",
        "email_fournisseur": "commandes@sothema.ma",
        "adresse_fournisseur": "Zone industrielle, Bouskoura"
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="delete-fournisseurs-id-fournisseur-"></a>
### `DELETE /api/v1/fournisseurs/{id_fournisseur}` — Supprimer un fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_fournisseur` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `DELETE /api/v1/fournisseurs/2`

Réponse `200` :

```json
{
    "message": "Fournisseur supprimé.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 409</b></summary>

Requête : `DELETE /api/v1/fournisseurs/1`

Réponse `409` :

```json
{
    "message": "Opération impossible : cet élément est utilisé par d'autres données.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 409 | `Opération impossible : cet élément est utilisé par d'autres données.` | Le fournisseur a au moins une commande fournisseur, **quel que soit son statut** (même `ANNULEE`) : l'historique est conservé, la suppression reste définitivement refusée. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Commandes fournisseurs

<a id="get-commandes-fournisseurs"></a>
### `GET /api/v1/commandes-fournisseurs` — Lister les commandes fournisseurs

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O09, RG21 à RG26 |

Paginée, de la plus récente à la plus ancienne (date de commande décroissante, puis identifiant décroissant), avec `fournisseur` et `produit`. **Structure légère : pas de clé `lots`** (la consulter via la fiche).

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `statut` | EN_COURS \| LIVREE \| ANNULEE | Filtre par statut. Une valeur inconnue renvoie une liste vide (pas de 422). |
| `id_fournisseur` | entier | Filtre par fournisseur. |
| `id_produit` | entier | Filtre par produit. Les filtres se combinent. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/commandes-fournisseurs?statut=LIVREE`

Réponse `200` :

```json
{
    "message": "Liste des commandes fournisseurs.",
    "data": [
        {
            "id_cmd_fourn": 1,
            "date_cmd_fourn": "2026-12-22",
            "date_livraison_prevue": "2026-12-25",
            "statut_cmd_fourn": "LIVREE",
            "montant_cmd_fourn": "1520.00",
            "qte_commandee": 100,
            "id_fournisseur": 1,
            "id_produit": 1,
            "cin_gestionnaire": "D345678",
            "fournisseur": {
                "id_fournisseur": 1,
                "raison_sociale": "Sothema Distribution",
                "contact": "Mme Bennani",
                "tel_fournisseur": "0522334455",
                "email_fournisseur": "commandes@sothema.ma",
                "adresse_fournisseur": "Zone industrielle, Bouskoura"
            },
            "produit": {
                "id_produit": 1,
                "nom_commercial": "Doliprane 1000 mg",
                "type_produit": "MEDICAMENT",
                "forme": "Comprimé",
                "dosage": "1000 mg",
                "prix_achat": "15.20",
                "prix_vente": "26.50",
                "seuil_alerte": 20,
                "ordonnance_obligatoire": false,
                "id_categorie": 1
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-commandes-fournisseurs"></a>
### `POST /api/v1/commandes-fournisseurs` — Commander à un fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O09, RG23 |

Crée une commande `EN_COURS` pour **un seul produit** (RG78), attribuée au gestionnaire connecté. La réponse a la **même structure que la fiche** : `fournisseur`, `produit` et `lots` (tableau vide à la création).

- `statut_cmd_fourn`, `cin_gestionnaire` et `id_cmd_fourn` envoyés dans le corps sont **ignorés** (statut toujours `EN_COURS`, gestionnaire = utilisateur connecté).
- **Montant libre (O1)** : `montant_cmd_fourn` est saisi par le gestionnaire ; l'API ne le calcule pas et ne le compare pas à `qte_commandee × prix_achat`.
- La date par défaut est la date du jour du serveur (fuseau `UTC`).
- Une commande **ne se modifie pas et ne se supprime pas** : `PUT`/`PATCH`/`DELETE /commandes-fournisseurs/{id}` → 405. Seule l'annulation est possible.
- Elle passe à `LIVREE` automatiquement à la réception de son lot (`POST /lots` avec `id_cmd_fourn`), voir [Lots de stock](#lots-de-stock).

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `date_cmd_fourn` | date | non | Défaut : aujourd'hui. Pas dans le futur. |
| `date_livraison_prevue` | date \| null | non | ≥ `date_cmd_fourn`. |
| `qte_commandee` | entier | oui | Entre 1 et 2147483647. |
| `montant_cmd_fourn` | nombre | oui | Entre 0 et 99999999.99, 2 décimales max, **point décimal** (`615.50`, pas `615,50`). Un seul message d'erreur par saisie invalide. |
| `id_fournisseur` | entier | oui | Fournisseur existant. |
| `id_produit` | entier | oui | Produit existant. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/commandes-fournisseurs`

```json
{
    "date_livraison_prevue": "2026-12-25",
    "qte_commandee": 100,
    "montant_cmd_fourn": 1520,
    "id_fournisseur": 1,
    "id_produit": 1
}
```

Réponse `201` :

```json
{
    "message": "Commande fournisseur créée.",
    "data": {
        "id_cmd_fourn": 1,
        "date_cmd_fourn": "2026-12-22",
        "date_livraison_prevue": "2026-12-25",
        "statut_cmd_fourn": "EN_COURS",
        "montant_cmd_fourn": "1520.00",
        "qte_commandee": 100,
        "id_fournisseur": 1,
        "id_produit": 1,
        "cin_gestionnaire": "D345678",
        "fournisseur": {
            "id_fournisseur": 1,
            "raison_sociale": "Sothema Distribution",
            "contact": "Mme Bennani",
            "tel_fournisseur": "0522334455",
            "email_fournisseur": "commandes@sothema.ma",
            "adresse_fournisseur": "Zone industrielle, Bouskoura"
        },
        "produit": {
            "id_produit": 1,
            "nom_commercial": "Doliprane 1000 mg",
            "type_produit": "MEDICAMENT",
            "forme": "Comprimé",
            "dosage": "1000 mg",
            "prix_achat": "15.20",
            "prix_vente": "26.50",
            "seuil_alerte": 20,
            "ordonnance_obligatoire": false,
            "id_categorie": 1
        },
        "lots": []
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes-fournisseurs`

```json
{
    "qte_commandee": 0,
    "date_cmd_fourn": "2099-01-01"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "date_cmd_fourn": [
            "Le champ date de commande doit être une date antérieure ou égale à aujourd'hui."
        ],
        "qte_commandee": [
            "Le champ quantité commandée doit être supérieur ou égal à 1."
        ],
        "montant_cmd_fourn": [
            "Le champ montant est obligatoire."
        ],
        "id_fournisseur": [
            "Le champ fournisseur est obligatoire."
        ],
        "id_produit": [
            "Le champ produit est obligatoire."
        ]
    }
}
```

</details>

**Messages de validation à connaître**

| Saisie | Message |
|---|---|
| `qte_commandee` = 2147483648 | `Le champ quantité commandée doit être inférieur ou égal à 2147483647.` |
| `montant_cmd_fourn` = `"615,00"` | `Le champ montant doit être un nombre.` |
| `montant_cmd_fourn` = 1.234 | `Le champ montant doit avoir au plus 2 décimales.` |
| `date_livraison_prevue` < `date_cmd_fourn` | `Le champ date de livraison prévue doit être une date postérieure ou égale à la date de commande.` |
| `id_produit` = tableau | `Le champ produit doit être un nombre entier.` |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 405 (`PUT`/`DELETE`), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="get-commandes-fournisseurs-id-cmd-fourn-"></a>
### `GET /api/v1/commandes-fournisseurs/{id_cmd_fourn}` — Consulter une commande fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

Avec `fournisseur`, `produit` et `lots` reçus (tableau vide tant qu'aucun lot n'est réceptionné ; au plus un lot, RG96). Tout gestionnaire peut consulter une commande, quel que soit son auteur.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_cmd_fourn` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/commandes-fournisseurs/1`

Réponse `200` :

```json
{
    "message": "Commande fournisseur.",
    "data": {
        "id_cmd_fourn": 1,
        "date_cmd_fourn": "2026-12-22",
        "date_livraison_prevue": "2026-12-25",
        "statut_cmd_fourn": "LIVREE",
        "montant_cmd_fourn": "1520.00",
        "qte_commandee": 100,
        "id_fournisseur": 1,
        "id_produit": 1,
        "cin_gestionnaire": "D345678",
        "fournisseur": {
            "id_fournisseur": 1,
            "raison_sociale": "Sothema Distribution",
            "contact": "Mme Bennani",
            "tel_fournisseur": "0522334455",
            "email_fournisseur": "commandes@sothema.ma",
            "adresse_fournisseur": "Zone industrielle, Bouskoura"
        },
        "produit": {
            "id_produit": 1,
            "nom_commercial": "Doliprane 1000 mg",
            "type_produit": "MEDICAMENT",
            "forme": "Comprimé",
            "dosage": "1000 mg",
            "prix_achat": "15.20",
            "prix_vente": "26.50",
            "seuil_alerte": 20,
            "ordonnance_obligatoire": false,
            "id_categorie": 1
        },
        "lots": [
            {
                "id_lot": 1,
                "numero_lot": "DOL-2026-118",
                "date_reception": "2026-12-22",
                "date_peremption": "2028-12-22",
                "qte_initiale": 100,
                "qte_actuelle": 100,
                "id_produit": 1,
                "cin_gestionnaire": "D345678",
                "id_cmd_fourn": 1
            }
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-commandes-fournisseurs-id-cmd-fourn-annuler"></a>
### `PATCH /api/v1/commandes-fournisseurs/{id_cmd_fourn}/annuler` — Annuler une commande fournisseur

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | §7.6 |

Aucun corps. Possible seulement si `EN_COURS` ; une commande `LIVREE` ou déjà `ANNULEE` est refusée (422) sans modification. Tout gestionnaire peut annuler, même une commande créée par un autre (`cin_gestionnaire` reste celui de l'auteur). La réponse a la **même structure que la fiche** (`fournisseur`, `produit`, `lots`). Une commande annulée ne peut plus recevoir de lot.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_cmd_fourn` | Identifiant numérique. |

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/commandes-fournisseurs/2/annuler`

Réponse `200` :

```json
{
    "message": "Commande fournisseur annulée.",
    "data": {
        "id_cmd_fourn": 2,
        "date_cmd_fourn": "2026-12-22",
        "date_livraison_prevue": null,
        "statut_cmd_fourn": "ANNULEE",
        "montant_cmd_fourn": "1537.50",
        "qte_commandee": 50,
        "id_fournisseur": 1,
        "id_produit": 2,
        "cin_gestionnaire": "D345678",
        "fournisseur": {
            "id_fournisseur": 1,
            "raison_sociale": "Sothema Distribution",
            "contact": "Mme Bennani",
            "tel_fournisseur": "0522334455",
            "email_fournisseur": "commandes@sothema.ma",
            "adresse_fournisseur": "Zone industrielle, Bouskoura"
        },
        "produit": {
            "id_produit": 2,
            "nom_commercial": "Amoxicilline 1 g",
            "type_produit": "MEDICAMENT",
            "forme": "Gélule",
            "dosage": "1 g",
            "prix_achat": "30.75",
            "prix_vente": "48.50",
            "seuil_alerte": 10,
            "ordonnance_obligatoire": true,
            "id_categorie": 2
        },
        "lots": []
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/commandes-fournisseurs/2/annuler`

Réponse `422` :

```json
{
    "message": "Seule une commande fournisseur en cours peut être annulée.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Seule une commande fournisseur en cours peut être annulée.` | Déjà LIVREE ou ANNULEE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Lots de stock

<a id="get-lots"></a>
### `GET /api/v1/lots` — Lister les lots

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O10, RG27 à RG32 |

Paginée, triée par date de péremption croissante puis par `id_lot` croissant (ordre stable entre les pages), avec `produit`. Pas de `mouvements` dans la liste (voir la fiche).

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `id_produit` | entier | Lots d'un produit. |
| `disponible` | 1 | Seulement les lots dont `qte_actuelle > 0`. **Les lots périmés sont inclus** : comparer `date_peremption` à la date du jour pour les signaler. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/lots?disponible=1&par_page=2`

Réponse `200` :

```json
{
    "message": "Liste des lots.",
    "data": [
        {
            "id_lot": 3,
            "numero_lot": "CRH-2026-007",
            "date_reception": "2026-12-22",
            "date_peremption": "2027-01-11",
            "qte_initiale": 30,
            "qte_actuelle": 30,
            "id_produit": 3,
            "cin_gestionnaire": "D345678",
            "id_cmd_fourn": null,
            "produit": {
                "id_produit": 3,
                "nom_commercial": "Crème hydratante 50 ml",
                "type_produit": "PARAPHARMACIE",
                "forme": null,
                "dosage": null,
                "prix_achat": "55.00",
                "prix_vente": "89.90",
                "seuil_alerte": 5,
                "ordonnance_obligatoire": false,
                "id_categorie": 3
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 2,
        "total": 3,
        "derniere_page": 2
    }
}
```

_Tableaux réduits : `data` : 2 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-lots"></a>
### `POST /api/v1/lots` — Réceptionner un lot

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O10, RG96, I5 |

Enregistre un lot reçu. La base fixe `qte_actuelle = qte_initiale`, crée automatiquement le mouvement `ENTREE` (motif « Reception du lot ») et, si `id_cmd_fourn` est fourni, passe la commande fournisseur à `LIVREE`. La réponse (comme la fiche) contient `produit` et `mouvements` (le mouvement de réception).

- `qte_actuelle`, `cin_gestionnaire` et `id_lot` envoyés dans le corps sont **ignorés** (stock = quantité initiale, gestionnaire = utilisateur connecté). Tout gestionnaire peut réceptionner n'importe quelle commande.
- **Quantité reçue (O2)** : `qte_initiale` n'est pas comparée à `qte_commandee`. Une livraison partielle (15 pour 20) ou excédentaire (50 pour 20) est acceptée et la commande passe quand même à `LIVREE`. Afficher un avertissement non bloquant si les deux valeurs diffèrent.
- **Lot déjà périmé** : accepté si la péremption reste postérieure à la réception (ex. réception 2025-01-01, péremption 2025-06-01), pour régulariser un stock existant. Le lot n'est pas vendu (la vente ne prélève que des lots non périmés) ; le signaler à la saisie.
- Une commande annulée ou déjà livrée ne reçoit plus de lot ; une réception échouée ne modifie ni la commande ni le stock.
- Un lot ne se modifie et ne se supprime pas (`PUT`/`PATCH`/`DELETE /lots/{id}` → 405). Une erreur se corrige par un mouvement manuel.

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `numero_lot` | string | oui | 30 max (pas d'unicité). |
| `date_reception` | date | non | Défaut : aujourd'hui (UTC). Pas dans le futur. Si `id_cmd_fourn` est fourni : **≥ date de la commande fournisseur**. |
| `date_peremption` | date | oui | Strictement après `date_reception` (peut être déjà passée). |
| `qte_initiale` | entier | oui | Entre 1 et 2147483647. |
| `id_produit` | entier | oui | Produit existant. |
| `id_cmd_fourn` | entier \| null | non | Commande fournisseur `EN_COURS` **du même produit**. `""` équivaut à `null` (lot sans commande). |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/lots`

```json
{
    "numero_lot": "DOL-2026-118",
    "date_peremption": "2028-12-22",
    "qte_initiale": 100,
    "id_produit": 1,
    "id_cmd_fourn": 1
}
```

Réponse `201` :

```json
{
    "message": "Lot réceptionné.",
    "data": {
        "id_lot": 1,
        "numero_lot": "DOL-2026-118",
        "date_reception": "2026-12-22",
        "date_peremption": "2028-12-22",
        "qte_initiale": 100,
        "qte_actuelle": 100,
        "id_produit": 1,
        "cin_gestionnaire": "D345678",
        "id_cmd_fourn": 1,
        "produit": {
            "id_produit": 1,
            "nom_commercial": "Doliprane 1000 mg",
            "type_produit": "MEDICAMENT",
            "forme": "Comprimé",
            "dosage": "1000 mg",
            "prix_achat": "15.20",
            "prix_vente": "26.50",
            "seuil_alerte": 20,
            "ordonnance_obligatoire": false,
            "id_categorie": 1
        },
        "mouvements": [
            {
                "id_mouvement": 1,
                "type_mouvement": "ENTREE",
                "qte_mouvement": 100,
                "date_mouvement": "2026-12-22T18:46:52+00:00",
                "motif": "Reception du lot",
                "id_lot": 1,
                "cin_gestionnaire": "D345678",
                "id_commande": null
            }
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/lots`

```json
{
    "numero_lot": "X",
    "date_peremption": "2020-01-01",
    "qte_initiale": 0
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "date_peremption": [
            "Le champ date de péremption doit être une date postérieure à la date de réception."
        ],
        "qte_initiale": [
            "Le champ quantité initiale doit être supérieur ou égal à 1."
        ],
        "id_produit": [
            "Le champ produit est obligatoire."
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/lots`

```json
{
    "numero_lot": "X",
    "date_peremption": "2027-12-22",
    "qte_initiale": 5,
    "id_produit": 2,
    "id_cmd_fourn": 1
}
```

Réponse `422` :

```json
{
    "message": "I5 : produit different de la commande fournisseur",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `I5 : produit different de la commande fournisseur` | Le produit du lot n'est pas celui de la commande fournisseur. |
| 422 | `Commande fournisseur deja livree ou annulee` | Une commande fournisseur ne livre qu'un lot (RG96). |

**Messages de validation à connaître**

| Saisie | Message |
|---|---|
| `qte_initiale` = 2147483648 | `Le champ quantité initiale doit être inférieur ou égal à 2147483647.` |
| `date_peremption` = `2026-02-30` ou `22/12/2027` | `Le champ date de péremption doit être une date valide.` (un seul message) |
| `date_peremption` ≤ `date_reception` | `Le champ date de péremption doit être une date postérieure à la date de réception.` |
| `date_reception` avant la commande du 2026-12-12 | `Le champ date de réception doit être une date postérieure ou égale à la date de la commande fournisseur (2026-12-12).` |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="get-lots-id-lot-"></a>
### `GET /api/v1/lots/{id_lot}` — Consulter un lot

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

Avec `produit` et l'historique `mouvements`.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_lot` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/lots/2`

Réponse `200` :

```json
{
    "message": "Lot.",
    "data": {
        "id_lot": 2,
        "numero_lot": "AMX-2026-044",
        "date_reception": "2026-12-22",
        "date_peremption": "2027-12-22",
        "qte_initiale": 5,
        "qte_actuelle": 5,
        "id_produit": 2,
        "cin_gestionnaire": "D345678",
        "id_cmd_fourn": null,
        "produit": {
            "id_produit": 2,
            "nom_commercial": "Amoxicilline 1 g",
            "type_produit": "MEDICAMENT",
            "forme": "Gélule",
            "dosage": "1 g",
            "prix_achat": "30.75",
            "prix_vente": "48.50",
            "seuil_alerte": 10,
            "ordonnance_obligatoire": true,
            "id_categorie": 2
        },
        "mouvements": [
            {
                "id_mouvement": 2,
                "type_mouvement": "ENTREE",
                "qte_mouvement": 5,
                "date_mouvement": "2026-12-22T18:46:53+00:00",
                "motif": "Reception du lot",
                "id_lot": 2,
                "cin_gestionnaire": "D345678",
                "id_commande": null
            }
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Mouvements de stock

<a id="get-mouvements"></a>
### `GET /api/v1/mouvements` — Lister les mouvements

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O11, RG33 à RG39, RG82 |

Paginée, du plus récent au plus ancien (date puis identifiant décroissants), avec `lot.produit`. Les filtres se combinent.

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `id_lot` | entier | Mouvements d'un lot. |
| `type_mouvement` | ENTREE \| SORTIE | Une valeur inconnue renvoie une liste vide. |
| `origine` | manuel \| vente | `manuel` : saisis par un gestionnaire, **réceptions de lots comprises** (motif « Reception du lot ») ; `vente` : sorties automatiques des ventes. Une autre valeur (y compris `MANUEL`) renvoie une **liste vide**. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/mouvements?origine=vente`

Réponse `200` :

```json
{
    "message": "Liste des mouvements.",
    "data": [
        {
            "id_mouvement": 7,
            "type_mouvement": "SORTIE",
            "qte_mouvement": 1,
            "date_mouvement": "2026-12-22T18:46:54+00:00",
            "motif": "Vente",
            "id_lot": 3,
            "cin_gestionnaire": null,
            "id_commande": 1,
            "lot": {
                "id_lot": 3,
                "numero_lot": "CRH-2026-007",
                "date_reception": "2026-12-22",
                "date_peremption": "2027-01-11",
                "qte_initiale": 30,
                "qte_actuelle": 27,
                "id_produit": 3,
                "cin_gestionnaire": "D345678",
                "id_cmd_fourn": null,
                "produit": {
                    "id_produit": 3,
                    "nom_commercial": "Crème hydratante 50 ml",
                    "type_produit": "PARAPHARMACIE",
                    "forme": null,
                    "dosage": null,
                    "prix_achat": "55.00",
                    "prix_vente": "89.90",
                    "seuil_alerte": 5,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 3
                }
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 3,
        "derniere_page": 1
    }
}
```

_Tableaux réduits : `data` : 3 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-mouvements"></a>
### `POST /api/v1/mouvements` — Saisir un mouvement manuel

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O11, RG82 |

Entrée ou sortie manuelle sur un lot (casse, perte, correction d'inventaire). La base met à jour `qte_actuelle` du lot. Un mouvement n'est **jamais modifiable ni supprimable** (405) : une erreur se corrige par un mouvement inverse. La réponse a la **même structure que la fiche** (`lot.produit`).

- `cin_gestionnaire`, `id_commande` et `date_mouvement` envoyés dans le corps sont **ignorés** (gestionnaire connecté, date du serveur en UTC).
- Une `SORTIE` supérieure au stock du lot est refusée (422 `Stock insuffisant`) sans effet.
- Une `ENTREE` peut porter le stock au-delà de `qte_initiale`, mais pas au-delà de 2147483647 (capacité de la colonne).
- Les mouvements sont acceptés **sur un lot périmé** (entrée de correction, sortie pour destruction).
- Le **motif est libre**, y compris « Reception du lot » : ne pas se fier au motif pour distinguer une réception d'un mouvement manuel.

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `type_mouvement` | enum | oui | `ENTREE` ou `SORTIE`. |
| `qte_mouvement` | entier | oui | Entre 1 et 2147483647. Pour une `ENTREE` : au plus 2147483647 − `qte_actuelle` du lot. |
| `motif` | string | oui | 200 max. |
| `id_lot` | entier | oui | Lot existant. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/mouvements`

```json
{
    "type_mouvement": "SORTIE",
    "qte_mouvement": 2,
    "motif": "Boîtes endommagées",
    "id_lot": 3
}
```

Réponse `201` :

```json
{
    "message": "Mouvement enregistré.",
    "data": {
        "id_mouvement": 4,
        "type_mouvement": "SORTIE",
        "qte_mouvement": 2,
        "date_mouvement": "2026-12-22T18:46:53+00:00",
        "motif": "Boîtes endommagées",
        "id_lot": 3,
        "cin_gestionnaire": "D345678",
        "id_commande": null,
        "lot": {
            "id_lot": 3,
            "numero_lot": "CRH-2026-007",
            "date_reception": "2026-12-22",
            "date_peremption": "2027-01-11",
            "qte_initiale": 30,
            "qte_actuelle": 28,
            "id_produit": 3,
            "cin_gestionnaire": "D345678",
            "id_cmd_fourn": null,
            "produit": {
                "id_produit": 3,
                "nom_commercial": "Crème hydratante 50 ml",
                "type_produit": "PARAPHARMACIE",
                "forme": null,
                "dosage": null,
                "prix_achat": "55.00",
                "prix_vente": "89.90",
                "seuil_alerte": 5,
                "ordonnance_obligatoire": false,
                "id_categorie": 3
            }
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/mouvements`

```json
{
    "type_mouvement": "PERTE"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "type_mouvement": [
            "La valeur du champ type de mouvement est invalide."
        ],
        "qte_mouvement": [
            "Le champ quantité est obligatoire."
        ],
        "motif": [
            "Le champ motif est obligatoire."
        ],
        "id_lot": [
            "Le champ lot est obligatoire."
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/mouvements`

```json
{
    "type_mouvement": "SORTIE",
    "qte_mouvement": 999,
    "motif": "Test",
    "id_lot": 3
}
```

Réponse `422` :

```json
{
    "message": "Stock insuffisant",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Stock insuffisant` | Sortie supérieure à la quantité actuelle du lot. |

**Messages de validation à connaître**

| Saisie | Message |
|---|---|
| `qte_mouvement` = 2147483648 | `Le champ quantité doit être inférieur ou égal à 2147483647.` |
| `ENTREE` qui dépasserait la capacité (lot à 20) | `Le champ quantité ne peut pas dépasser 2147483627 pour ce lot : sa quantité actuelle ne peut excéder 2147483647.` |
| `type_mouvement` = `entree` ou `AJUSTEMENT` | `La valeur du champ type de mouvement est invalide.` |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="get-mouvements-id-mouvement-"></a>
### `GET /api/v1/mouvements/{id_mouvement}` — Consulter un mouvement

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_mouvement` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/mouvements/7`

Réponse `200` :

```json
{
    "message": "Mouvement.",
    "data": {
        "id_mouvement": 7,
        "type_mouvement": "SORTIE",
        "qte_mouvement": 1,
        "date_mouvement": "2026-12-22T18:46:54+00:00",
        "motif": "Vente",
        "id_lot": 3,
        "cin_gestionnaire": null,
        "id_commande": 1,
        "lot": {
            "id_lot": 3,
            "numero_lot": "CRH-2026-007",
            "date_reception": "2026-12-22",
            "date_peremption": "2027-01-11",
            "qte_initiale": 30,
            "qte_actuelle": 27,
            "id_produit": 3,
            "cin_gestionnaire": "D345678",
            "id_cmd_fourn": null,
            "produit": {
                "id_produit": 3,
                "nom_commercial": "Crème hydratante 50 ml",
                "type_produit": "PARAPHARMACIE",
                "forme": null,
                "dosage": null,
                "prix_achat": "55.00",
                "prix_vente": "89.90",
                "seuil_alerte": 5,
                "ordonnance_obligatoire": false,
                "id_categorie": 3
            }
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Surveillance du stock

<a id="get-stock-faible"></a>
### `GET /api/v1/stock/faible` — Produits en stock faible

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O12, RG40 |

**Non paginée**. Produits dont le stock non périmé est **inférieur ou égal** au seuil d'alerte (vue `v_stock_faible`), du plus faible au plus fort. Un produit sans lot ni stock avec un seuil à 0 apparaît aussi (0 ≤ 0).

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/stock/faible`

Réponse `200` :

```json
{
    "message": "Produits en stock faible.",
    "data": [
        {
            "id_produit": 4,
            "nom_commercial": "Produit test",
            "seuil_alerte": 0,
            "stock_disponible": 0
        }
    ]
}
```

_Tableaux réduits : `data` : 2 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="get-stock-peremptions"></a>
### `GET /api/v1/stock/peremptions` — Lots bientôt périmés

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Gestionnaire |
| Cahier des charges | O12, RG32 |

**Non paginée**. Lots encore en stock (`qte_actuelle > 0`) qui périment dans les N prochains jours, **lots déjà périmés compris**, triés par date de péremption.

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `jours` | entier | Horizon en jours, borné 1 à 365, défaut 30. Le message de la réponse reprend la valeur retenue. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/stock/peremptions?jours=60`

Réponse `200` :

```json
{
    "message": "Lots périmés ou qui périment sous 60 jours.",
    "data": [
        {
            "id_lot": 3,
            "numero_lot": "CRH-2026-007",
            "date_reception": "2026-12-22",
            "date_peremption": "2027-01-11",
            "qte_initiale": 30,
            "qte_actuelle": 28,
            "id_produit": 3,
            "cin_gestionnaire": "D345678",
            "id_cmd_fourn": null,
            "produit": {
                "id_produit": 3,
                "nom_commercial": "Crème hydratante 50 ml",
                "type_produit": "PARAPHARMACIE",
                "forme": null,
                "dosage": null,
                "prix_achat": "55.00",
                "prix_vente": "89.90",
                "seuil_alerte": 5,
                "ordonnance_obligatoire": false,
                "id_categorie": 3
            }
        }
    ]
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


---

## Clients

<a id="get-clients"></a>
### `GET /api/v1/clients` — Lister les clients

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O13, RG08 à RG11 |

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `q` | texte | Recherche partielle dans nom, prénom et téléphone. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/clients?q=ala`

Réponse `200` :

```json
{
    "message": "Liste des clients.",
    "data": [
        {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-clients"></a>
### `POST /api/v1/clients` — Enregistrer un client

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O13 |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `nom_client` | string | oui | 50 max. |
| `prenom_client` | string | oui | 50 max. |
| `tel_client` | string \| null | non | 20 max. |
| `email_client` | string \| null | non | e-mail valide, 100 max (pas d'unicité). |
| `adresse_client` | string \| null | non | 200 max. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/clients`

```json
{
    "nom_client": "Alaoui",
    "prenom_client": "Fatima Zahra",
    "tel_client": "0612345678",
    "email_client": "fz.alaoui@gmail.com",
    "adresse_client": "24 bd Zerktouni, Casablanca"
}
```

Réponse `201` :

```json
{
    "message": "Client enregistré.",
    "data": {
        "id_client": 1,
        "nom_client": "Alaoui",
        "prenom_client": "Fatima Zahra",
        "tel_client": "0612345678",
        "email_client": "fz.alaoui@gmail.com",
        "adresse_client": "24 bd Zerktouni, Casablanca"
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/clients`

```json
{
    "nom_client": "",
    "email_client": "x"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "nom_client": [
            "Le champ nom est obligatoire."
        ],
        "prenom_client": [
            "Le champ prénom est obligatoire."
        ],
        "email_client": [
            "Le champ e-mail doit être une adresse e-mail valide."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="get-clients-id-client-"></a>
### `GET /api/v1/clients/{id_client}` — Fiche client

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | — |

Avec **toutes** ses `ordonnances` et `commandes` (non paginées, plus récentes d'abord).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_client` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/clients/1`

Réponse `200` :

```json
{
    "message": "Client.",
    "data": {
        "id_client": 1,
        "nom_client": "Alaoui",
        "prenom_client": "Fatima Zahra",
        "tel_client": "0612345678",
        "email_client": "fz.alaoui@gmail.com",
        "adresse_client": "24 bd Zerktouni, Casablanca",
        "ordonnances": [
            {
                "id_ordonnance": 1,
                "medecin_prescripteur": "Dr. Mounir Chraibi",
                "date_ordonnance": "2026-12-20",
                "statut_ordonnance": "ACCEPTEE",
                "id_client": 1,
                "cin_pharmacien": "BK456789"
            }
        ],
        "commandes": [
            {
                "id_commande": 1,
                "date_commande": "2026-12-22T18:46:54+00:00",
                "statut_commande": "REMISE",
                "montant_commande": "217.90",
                "id_client": 1,
                "cin_pharmacien": "BK456789",
                "id_ordonnance": 1,
                "date_remise": "2026-12-22T18:46:55+00:00",
                "cin_pharmacien_remise": "BK456789"
            }
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="put-clients-id-client-"></a>
### `PUT /api/v1/clients/{id_client}` — Modifier un client

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | — |

Modification partielle (`PATCH` accepté). Un client n'est jamais supprimé (pas de route DELETE).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_client` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| (champs de la création) |  | non | Mêmes règles. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/clients/2`

```json
{
    "tel_client": "0698765432"
}
```

Réponse `200` :

```json
{
    "message": "Client mis à jour.",
    "data": {
        "id_client": 2,
        "nom_client": "Berrada",
        "prenom_client": "Hicham",
        "tel_client": "0698765432",
        "email_client": null,
        "adresse_client": null
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


---

## Ordonnances

<a id="get-ordonnances"></a>
### `GET /api/v1/ordonnances` — Lister les ordonnances

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O14, RG53 à RG57 |

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `statut` | EN_ATTENTE \| ACCEPTEE \| REFUSEE | — |
| `id_client` | entier | Ordonnances d'un client (utile pour la liste déroulante d'une vente). |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/ordonnances?statut=ACCEPTEE`

Réponse `200` :

```json
{
    "message": "Liste des ordonnances.",
    "data": [
        {
            "id_ordonnance": 1,
            "medecin_prescripteur": "Dr. Mounir Chraibi",
            "date_ordonnance": "2026-12-20",
            "statut_ordonnance": "ACCEPTEE",
            "id_client": 1,
            "cin_pharmacien": "BK456789",
            "client": {
                "id_client": 1,
                "nom_client": "Alaoui",
                "prenom_client": "Fatima Zahra",
                "tel_client": "0612345678",
                "email_client": "fz.alaoui@gmail.com",
                "adresse_client": "24 bd Zerktouni, Casablanca"
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-ordonnances"></a>
### `POST /api/v1/ordonnances` — Enregistrer une ordonnance

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O14 |

Créée `EN_ATTENTE`.

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `medecin_prescripteur` | string | oui | 100 max. |
| `date_ordonnance` | date | oui | Pas dans le futur. |
| `id_client` | entier | oui | Client existant. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/ordonnances`

```json
{
    "medecin_prescripteur": "Dr. Mounir Chraibi",
    "date_ordonnance": "2026-12-20",
    "id_client": 1
}
```

Réponse `201` :

```json
{
    "message": "Ordonnance enregistrée.",
    "data": {
        "id_ordonnance": 1,
        "medecin_prescripteur": "Dr. Mounir Chraibi",
        "date_ordonnance": "2026-12-20",
        "statut_ordonnance": "EN_ATTENTE",
        "id_client": 1,
        "cin_pharmacien": null,
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/ordonnances`

```json
{
    "date_ordonnance": "2099-01-01"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "medecin_prescripteur": [
            "Le champ médecin prescripteur est obligatoire."
        ],
        "date_ordonnance": [
            "Le champ date de l'ordonnance doit être une date antérieure ou égale à aujourd'hui."
        ],
        "id_client": [
            "Le champ client est obligatoire."
        ]
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._

> **Note** — Une ordonnance de plus de 3 mois est acceptée à l'enregistrement, mais sera **refusée lors du rattachement** à une commande (RG94).


<a id="get-ordonnances-id-ordonnance-"></a>
### `GET /api/v1/ordonnances/{id_ordonnance}` — Consulter une ordonnance

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_ordonnance` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/ordonnances/1`

Réponse `200` :

```json
{
    "message": "Ordonnance.",
    "data": {
        "id_ordonnance": 1,
        "medecin_prescripteur": "Dr. Mounir Chraibi",
        "date_ordonnance": "2026-12-20",
        "statut_ordonnance": "ACCEPTEE",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        }
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-ordonnances-id-ordonnance-verifier"></a>
### `PATCH /api/v1/ordonnances/{id_ordonnance}/verifier` — Vérifier une ordonnance

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O14, RG73 |

Décision définitive sur une ordonnance `EN_ATTENTE` ; le pharmacien connecté est enregistré.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_ordonnance` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `statut_ordonnance` | enum | oui | `ACCEPTEE` ou `REFUSEE`. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/ordonnances/1/verifier`

```json
{
    "statut_ordonnance": "ACCEPTEE"
}
```

Réponse `200` :

```json
{
    "message": "Ordonnance vérifiée.",
    "data": {
        "id_ordonnance": 1,
        "medecin_prescripteur": "Dr. Mounir Chraibi",
        "date_ordonnance": "2026-12-20",
        "statut_ordonnance": "ACCEPTEE",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        }
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/ordonnances/1/verifier`

```json
{
    "statut_ordonnance": "REFUSEE"
}
```

Réponse `422` :

```json
{
    "message": "Cette ordonnance a déjà été vérifiée.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Cette ordonnance a déjà été vérifiée.` | Elle n'est plus EN_ATTENTE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


---

## Commandes (ventes au comptoir)

<a id="get-commandes"></a>
### `GET /api/v1/commandes` — Lister les commandes

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur, Pharmacien, Préparateur |
| Cahier des charges | §7.9 Consultation des commandes |

Paginée, plus récentes d'abord, avec `client` uniquement (sans lignes ni facture : utiliser le détail).

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `statut` | EN_ATTENTE \| VALIDEE \| PREPAREE \| REMISE \| ANNULEE | — |
| `id_client` | entier | — |
| `date` | AAAA-MM-JJ | Commandes de ce jour (date UTC). |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/commandes?statut=REMISE`

Réponse `200` :

```json
{
    "message": "Liste des commandes.",
    "data": [
        {
            "id_commande": 1,
            "date_commande": "2026-12-22T18:46:54+00:00",
            "statut_commande": "REMISE",
            "montant_commande": "217.90",
            "id_client": 1,
            "cin_pharmacien": "BK456789",
            "id_ordonnance": 1,
            "date_remise": "2026-12-22T18:46:55+00:00",
            "cin_pharmacien_remise": "BK456789",
            "client": {
                "id_client": 1,
                "nom_client": "Alaoui",
                "prenom_client": "Fatima Zahra",
                "tel_client": "0612345678",
                "email_client": "fz.alaoui@gmail.com",
                "adresse_client": "24 bd Zerktouni, Casablanca"
            }
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

<details><summary><b>Exemple — réponse 403</b></summary>

Requête : `GET /api/v1/commandes`

Réponse `403` :

```json
{
    "message": "Accès refusé : cette action est réservée au rôle ADMINISTRATEUR ou PHARMACIEN ou PREPARATEUR.",
    "data": null
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-commandes"></a>
### `POST /api/v1/commandes` — Créer une commande

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O15, RG41 à RG48 |

Crée une commande `EN_ATTENTE` avec ses lignes. Le **prix unitaire est copié** du prix de vente actuel. `montant_commande` reste à `"0.00"` tant que la commande n'est pas validée (calculé par la base à la validation).

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `id_client` | entier | oui | Client existant. |
| `id_ordonnance` | entier \| null | non | Ordonnance `ACCEPTEE` **du même client**, de moins de 3 mois, non utilisée par une autre commande non annulée. |
| `lignes` | tableau | oui | Au moins 1 ligne. |
| `lignes[].id_produit` | entier | oui | Produit existant, **sans doublon** dans le tableau. |
| `lignes[].qte_vendue` | entier | oui | ≥ 1. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/commandes`

```json
{
    "id_client": 1,
    "lignes": [
        {
            "id_produit": 1,
            "qte_vendue": 2
        },
        {
            "id_produit": 2,
            "qte_vendue": 1
        }
    ]
}
```

Réponse `201` :

```json
{
    "message": "Commande créée.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "EN_ATTENTE",
        "montant_commande": "0.00",
        "id_client": 1,
        "cin_pharmacien": null,
        "id_ordonnance": null,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        },
        "ordonnance": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 2,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [],
        "facture": null
    }
}
```

_Tableaux réduits : `data.lignes` : 2 éléments, seul le premier est montré._

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes`

```json
{
    "id_client": 1,
    "lignes": [
        {
            "id_produit": 1,
            "qte_vendue": 0
        },
        {
            "id_produit": 1,
            "qte_vendue": 1
        }
    ]
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "lignes.0.id_produit": [
            "Le champ produit contient une valeur en double."
        ],
        "lignes.1.id_produit": [
            "Le champ produit contient une valeur en double."
        ],
        "lignes.0.qte_vendue": [
            "Le champ quantité doit être supérieur ou égal à 1."
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes`

```json
{
    "id_client": 2,
    "id_ordonnance": 2,
    "lignes": [
        {
            "id_produit": 1,
            "qte_vendue": 1
        }
    ]
}
```

Réponse `422` :

```json
{
    "message": "I3/I4 : ordonnance non acceptee ou autre client",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `I3/I4 : ordonnance non acceptee ou autre client` | Ordonnance non ACCEPTEE ou d'un autre client. |
| 422 | `Ordonnance perimee (plus de 3 mois)` | RG94. |
| 422 | `Ordonnance deja utilisee par une autre commande` | Ordonnance à usage unique (RG93). |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._

> **Note** — Les erreurs de validation des lignes ont des clés indexées : `lignes.0.qte_vendue`, `lignes.1.id_produit`…
>
> **Note** — Le stock **n'est pas vérifié** à la création : un stock insuffisant n'est signalé qu'à la validation.


<a id="get-commandes-id-commande-"></a>
### `GET /api/v1/commandes/{id_commande}` — Détail d'une commande

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Administrateur, Pharmacien, Préparateur |
| Cahier des charges | — |

Avec `client`, `ordonnance` (ou `null`), `lignes` (+ `produit`), `preparations` et `facture` (ou `null`).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/commandes/1`

Réponse `200` :

```json
{
    "message": "Commande.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "REMISE",
        "montant_commande": "217.90",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "id_ordonnance": 1,
        "date_remise": "2026-12-22T18:46:55+00:00",
        "cin_pharmacien_remise": "BK456789",
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        },
        "ordonnance": {
            "id_ordonnance": 1,
            "medecin_prescripteur": "Dr. Mounir Chraibi",
            "date_ordonnance": "2026-12-20",
            "statut_ordonnance": "ACCEPTEE",
            "id_client": 1,
            "cin_pharmacien": "BK456789"
        },
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [
            {
                "id_commande": 1,
                "id_produit": 1,
                "cin_preparateur": "C789012",
                "date_preparation": "2026-12-22T18:46:55+00:00"
            }
        ],
        "facture": {
            "id_facture": 1,
            "numero_facture": "FAC-2026-000001",
            "date_emission": "2026-12-22",
            "montant_ht": "217.90",
            "tva": "17.98",
            "montant_ttc": "235.88",
            "statut_facture": "PAYEE",
            "mode_paiement": "CARTE",
            "id_commande": 1
        }
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré ; `data.preparations` : 3 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-commandes-id-commande-ordonnance"></a>
### `PATCH /api/v1/commandes/{id_commande}/ordonnance` — Rattacher / détacher l'ordonnance

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O16, I3, I4, RG93, RG94 |

Seulement tant que la commande est `EN_ATTENTE`. Envoyer `null` pour détacher.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `id_ordonnance` | entier \| null | oui (présent) | La clé doit être présente, même à `null`. Mêmes conditions que la création. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/commandes/1/ordonnance`

```json
{
    "id_ordonnance": 1
}
```

Réponse `200` :

```json
{
    "message": "Ordonnance de la commande mise à jour.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "EN_ATTENTE",
        "montant_commande": "0.00",
        "id_client": 1,
        "cin_pharmacien": null,
        "id_ordonnance": 1,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        },
        "ordonnance": {
            "id_ordonnance": 1,
            "medecin_prescripteur": "Dr. Mounir Chraibi",
            "date_ordonnance": "2026-12-20",
            "statut_ordonnance": "ACCEPTEE",
            "id_client": 1,
            "cin_pharmacien": "BK456789"
        },
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [],
        "facture": null
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré._

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/commandes/1/ordonnance`

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "id_ordonnance": [
            "Le champ ordonnance doit être présent."
        ]
    }
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Commande validee : non modifiable` | La commande n'est plus EN_ATTENTE. |
| 422 | `I3/I4 : ordonnance non acceptee ou autre client` | — |
| 422 | `Ordonnance perimee (plus de 3 mois)` | — |
| 422 | `Ordonnance deja utilisee par une autre commande` | — |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-commandes-id-commande-valider"></a>
### `PATCH /api/v1/commandes/{id_commande}/valider` — Valider une commande

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O17, RG44, RG50, RG52, RG72 |

Aucun corps. Passe `EN_ATTENTE` ⇒ `VALIDEE`, enregistre le pharmacien, **calcule `montant_commande`** et **sort le stock** (lots non périmés, péremption la plus proche d'abord). Tout ou rien : en cas de refus, rien n'est modifié.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Identifiant numérique. |

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/commandes/1/valider`

Réponse `200` :

```json
{
    "message": "Commande validée.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "VALIDEE",
        "montant_commande": "217.90",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "id_ordonnance": 1,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        },
        "ordonnance": {
            "id_ordonnance": 1,
            "medecin_prescripteur": "Dr. Mounir Chraibi",
            "date_ordonnance": "2026-12-20",
            "statut_ordonnance": "ACCEPTEE",
            "id_client": 1,
            "cin_pharmacien": "BK456789"
        },
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [],
        "facture": null
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré._

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/commandes/1/valider`

Réponse `422` :

```json
{
    "message": "Ordonnance obligatoire : au moins un produit de la commande l'exige",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Ordonnance obligatoire : au moins un produit de la commande l'exige` | Rattacher une ordonnance acceptée avant de valider. |
| 422 | `RG44 : commande sans ligne` | Toutes les lignes ont été retirées. |
| 422 | `Stock insuffisant` | Pas assez de stock non périmé pour un produit. |
| 422 | `Transition de statut interdite` | La commande n'est pas EN_ATTENTE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-commandes-id-commande-annuler"></a>
### `PATCH /api/v1/commandes/{id_commande}/annuler` — Annuler une commande

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O18, RG89 |

Aucun corps. Seulement si `EN_ATTENTE`. L'ordonnance éventuelle redevient utilisable.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Identifiant numérique. |

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/commandes/2/annuler`

Réponse `200` :

```json
{
    "message": "Commande annulée.",
    "data": {
        "id_commande": 2,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "ANNULEE",
        "montant_commande": "0.00",
        "id_client": 2,
        "cin_pharmacien": null,
        "id_ordonnance": null,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "client": {
            "id_client": 2,
            "nom_client": "Berrada",
            "prenom_client": "Hicham",
            "tel_client": "0698765432",
            "email_client": null,
            "adresse_client": null
        },
        "ordonnance": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 1,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [],
        "facture": null
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/commandes/1/annuler`

Réponse `422` :

```json
{
    "message": "Transition de statut interdite",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Transition de statut interdite` | Une commande validée ne s'annule plus. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-commandes-id-commande-remettre"></a>
### `PATCH /api/v1/commandes/{id_commande}/remettre` — Remettre la commande au client

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O22, RG91, RG92, RG95 |

Aucun corps. `PREPAREE` ⇒ `REMISE` ; exige une **facture PAYEE**. La base fixe `date_remise` ; le pharmacien qui remet est enregistré.

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Identifiant numérique. |

**Corps JSON** : aucun.

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/commandes/1/remettre`

Réponse `200` :

```json
{
    "message": "Commande remise au client.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "REMISE",
        "montant_commande": "217.90",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "id_ordonnance": 1,
        "date_remise": "2026-12-22T18:46:55+00:00",
        "cin_pharmacien_remise": "BK456789",
        "client": {
            "id_client": 1,
            "nom_client": "Alaoui",
            "prenom_client": "Fatima Zahra",
            "tel_client": "0612345678",
            "email_client": "fz.alaoui@gmail.com",
            "adresse_client": "24 bd Zerktouni, Casablanca"
        },
        "ordonnance": {
            "id_ordonnance": 1,
            "medecin_prescripteur": "Dr. Mounir Chraibi",
            "date_ordonnance": "2026-12-20",
            "statut_ordonnance": "ACCEPTEE",
            "id_client": 1,
            "cin_pharmacien": "BK456789"
        },
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [
            {
                "id_commande": 1,
                "id_produit": 1,
                "cin_preparateur": "C789012",
                "date_preparation": "2026-12-22T18:46:55+00:00"
            }
        ],
        "facture": {
            "id_facture": 1,
            "numero_facture": "FAC-2026-000001",
            "date_emission": "2026-12-22",
            "montant_ht": "217.90",
            "tva": "17.98",
            "montant_ttc": "235.88",
            "statut_facture": "PAYEE",
            "mode_paiement": "CARTE",
            "id_commande": 1
        }
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré ; `data.preparations` : 3 éléments, seul le premier est montré._

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/commandes/1/remettre`

Réponse `422` :

```json
{
    "message": "Remise impossible : facture payee requise",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/commandes/1/remettre`

Réponse `422` :

```json
{
    "message": "Transition de statut interdite",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Remise impossible : facture payee requise` | — |
| 422 | `Transition de statut interdite` | La commande n'est pas PREPAREE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Lignes de commande

<a id="post-commandes-id-commande-lignes"></a>
### `POST /api/v1/commandes/{id_commande}/lignes` — Ajouter un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O15, RG44 à RG48 |

La réponse renvoie la commande avec ses `lignes` uniquement (sans client, ordonnance, préparations ni facture).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Commande EN_ATTENTE. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `id_produit` | entier | oui | Produit existant, pas déjà dans la commande. |
| `qte_vendue` | entier | oui | ≥ 1. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/commandes/1/lignes`

```json
{
    "id_produit": 3,
    "qte_vendue": 1
}
```

Réponse `201` :

```json
{
    "message": "Produit ajouté à la commande.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "EN_ATTENTE",
        "montant_commande": "0.00",
        "id_client": 1,
        "cin_pharmacien": null,
        "id_ordonnance": null,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 2,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ]
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré._

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes/1/lignes`

```json
{
    "id_produit": 3,
    "qte_vendue": 1
}
```

Réponse `422` :

```json
{
    "message": "Ce produit est déjà dans la commande : modifiez sa quantité.",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes/1/lignes`

```json
{
    "id_produit": 4,
    "qte_vendue": 1
}
```

Réponse `422` :

```json
{
    "message": "Commande cloturee",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Ce produit est déjà dans la commande : modifiez sa quantité.` | — |
| 422 | `Commande cloturee` | La commande n'est plus EN_ATTENTE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="put-commandes-id-commande-lignes-id-produit-"></a>
### `PUT /api/v1/commandes/{id_commande}/lignes/{id_produit}` — Modifier la quantité

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | — |
| `id_produit` | Produit de la ligne. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `qte_vendue` | entier | oui | ≥ 1. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PUT /api/v1/commandes/1/lignes/1`

```json
{
    "qte_vendue": 3
}
```

Réponse `200` :

```json
{
    "message": "Quantité modifiée.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "EN_ATTENTE",
        "montant_commande": "0.00",
        "id_client": 1,
        "cin_pharmacien": null,
        "id_ordonnance": null,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ]
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré._

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 404 | `Ressource introuvable.` | Le produit n'est pas dans cette commande. |
| 422 | `Ligne non modifiable` | La commande n'est plus EN_ATTENTE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="delete-commandes-id-commande-lignes-id-produit-"></a>
### `DELETE /api/v1/commandes/{id_commande}/lignes/{id_produit}` — Retirer un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | — |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | — |
| `id_produit` | Produit de la ligne. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `DELETE /api/v1/commandes/2/lignes/3`

Réponse `200` :

```json
{
    "message": "Produit retiré de la commande.",
    "data": {
        "id_commande": 2,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "EN_ATTENTE",
        "montant_commande": "0.00",
        "id_client": 2,
        "cin_pharmacien": null,
        "id_ordonnance": null,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 1,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 404</b></summary>

Requête : `DELETE /api/v1/commandes/2/lignes/2`

Réponse `404` :

```json
{
    "message": "Ressource introuvable.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Commande cloturee` | La commande n'est plus EN_ATTENTE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


---

## Préparations

<a id="get-preparations"></a>
### `GET /api/v1/preparations` — Commandes à préparer

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Préparateur |
| Cahier des charges | O19, RG51, RG90 |

Commandes `VALIDEE`, les plus anciennes d'abord, avec `client`, `lignes` et `preparations` déjà faites. Paramètres : `page`, `par_page` uniquement.

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/preparations`

Réponse `200` :

```json
{
    "message": "Commandes à préparer.",
    "data": [
        {
            "id_commande": 1,
            "date_commande": "2026-12-22T18:46:54+00:00",
            "statut_commande": "VALIDEE",
            "montant_commande": "217.90",
            "id_client": 1,
            "cin_pharmacien": "BK456789",
            "id_ordonnance": 1,
            "date_remise": null,
            "cin_pharmacien_remise": null,
            "client": {
                "id_client": 1,
                "nom_client": "Alaoui",
                "prenom_client": "Fatima Zahra",
                "tel_client": "0612345678",
                "email_client": "fz.alaoui@gmail.com",
                "adresse_client": "24 bd Zerktouni, Casablanca"
            },
            "lignes": [
                {
                    "id_produit": 1,
                    "qte_vendue": 3,
                    "prix_unitaire": "26.50",
                    "produit": {
                        "id_produit": 1,
                        "nom_commercial": "Doliprane 1000 mg",
                        "type_produit": "MEDICAMENT",
                        "forme": "Comprimé",
                        "dosage": "1000 mg",
                        "prix_achat": "15.20",
                        "prix_vente": "26.50",
                        "seuil_alerte": 20,
                        "ordonnance_obligatoire": false,
                        "id_categorie": 1
                    }
                }
            ],
            "preparations": []
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

_Tableaux réduits : `data[].lignes` : 3 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-commandes-id-commande-preparations"></a>
### `POST /api/v1/commandes/{id_commande}/preparations` — Préparer un produit

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Préparateur |
| Cahier des charges | O19, RG75, RG76, I1 |

Marque un produit de la commande comme préparé par le préparateur connecté. Quand **tous** les produits sont préparés, la base passe la commande à `PREPAREE` et le message devient « Produit préparé : la commande est prête. ».

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_commande` | Commande VALIDEE. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `id_produit` | entier | oui | Produit de la commande, pas encore préparé. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/commandes/1/preparations`

```json
{
    "id_produit": 1
}
```

Réponse `201` :

```json
{
    "message": "Produit préparé.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "VALIDEE",
        "montant_commande": "217.90",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "id_ordonnance": 1,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [
            {
                "id_commande": 1,
                "id_produit": 1,
                "cin_preparateur": "C789012",
                "date_preparation": "2026-12-22T18:46:55+00:00"
            }
        ]
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré._

</details>

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/commandes/1/preparations`

```json
{
    "id_produit": 3
}
```

Réponse `201` :

```json
{
    "message": "Produit préparé : la commande est prête.",
    "data": {
        "id_commande": 1,
        "date_commande": "2026-12-22T18:46:54+00:00",
        "statut_commande": "PREPAREE",
        "montant_commande": "217.90",
        "id_client": 1,
        "cin_pharmacien": "BK456789",
        "id_ordonnance": 1,
        "date_remise": null,
        "cin_pharmacien_remise": null,
        "lignes": [
            {
                "id_produit": 1,
                "qte_vendue": 3,
                "prix_unitaire": "26.50",
                "produit": {
                    "id_produit": 1,
                    "nom_commercial": "Doliprane 1000 mg",
                    "type_produit": "MEDICAMENT",
                    "forme": "Comprimé",
                    "dosage": "1000 mg",
                    "prix_achat": "15.20",
                    "prix_vente": "26.50",
                    "seuil_alerte": 20,
                    "ordonnance_obligatoire": false,
                    "id_categorie": 1
                }
            }
        ],
        "preparations": [
            {
                "id_commande": 1,
                "id_produit": 1,
                "cin_preparateur": "C789012",
                "date_preparation": "2026-12-22T18:46:55+00:00"
            }
        ]
    }
}
```

_Tableaux réduits : `data.lignes` : 3 éléments, seul le premier est montré ; `data.preparations` : 3 éléments, seul le premier est montré._

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes/1/preparations`

```json
{
    "id_produit": 1
}
```

Réponse `422` :

```json
{
    "message": "Ce produit a déjà été préparé (RG75).",
    "data": null
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/commandes/1/preparations`

```json
{
    "id_produit": 4
}
```

Réponse `422` :

```json
{
    "message": "I1 : ce produit ne fait pas partie de la commande.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Ce produit a déjà été préparé (RG75).` | — |
| 422 | `I1 : ce produit ne fait pas partie de la commande.` | — |
| 422 | `Preparation possible seulement pour une commande validee` | Commande non VALIDEE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


---

## Factures

<a id="get-factures"></a>
### `GET /api/v1/factures` — Lister les factures

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O20, RG59 à RG64 |

Paginée, plus récentes d'abord. Sans la commande (utiliser le détail).

**Paramètres de requête (query string)** — tous facultatifs

| Paramètre | Valeurs | Effet |
|---|---|---|
| `statut` | EN_ATTENTE \| PAYEE \| ANNULEE | `ANNULEE` existe dans la base mais aucune route ne la produit. |
| `id_commande` | entier | Trouver la facture d'une commande. |
| `page` | entier | Numéro de page (défaut 1). |
| `par_page` | entier | Taille de page, bornée entre 1 et 100 (défaut 15). Une valeur hors bornes est ramenée dans l'intervalle, sans erreur. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/factures?statut=EN_ATTENTE`

Réponse `200` :

```json
{
    "message": "Liste des factures.",
    "data": [
        {
            "id_facture": 1,
            "numero_facture": "FAC-2026-000001",
            "date_emission": "2026-12-22",
            "montant_ht": "217.90",
            "tva": "17.98",
            "montant_ttc": "235.88",
            "statut_facture": "EN_ATTENTE",
            "mode_paiement": null,
            "id_commande": 1
        }
    ],
    "meta": {
        "page": 1,
        "par_page": 15,
        "total": 1,
        "derniere_page": 1
    }
}
```

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé). Voir [ERRORS.md](ERRORS.md)._


<a id="post-factures"></a>
### `POST /api/v1/factures` — Établir la facture

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O20, RG59 à RG62, RG97, I2 |

Crée la facture `EN_ATTENTE` d'une commande validée (VALIDEE, PREPAREE ou REMISE). Montants calculés et figés : HT = montant de la commande ; TVA = 20 % des lignes PARAPHARMACIE, 0 % pour les médicaments ; TTC = HT + TVA. Numéro `FAC-AAAA-` + id de commande sur 6 chiffres. La réponse ne contient pas la commande.

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `id_commande` | entier | oui | Commande existante, sans facture. |

<details open><summary><b>Exemple — réponse 201</b></summary>

Requête : `POST /api/v1/factures`

```json
{
    "id_commande": 1
}
```

Réponse `201` :

```json
{
    "message": "Facture établie.",
    "data": {
        "id_facture": 1,
        "numero_facture": "FAC-2026-000001",
        "date_emission": "2026-12-22",
        "montant_ht": "217.90",
        "tva": "17.98",
        "montant_ttc": "235.88",
        "statut_facture": "EN_ATTENTE",
        "mode_paiement": null,
        "id_commande": 1
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/factures`

```json
{
    "id_commande": 1
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "id_commande": [
            "Cette commande a déjà une facture."
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `POST /api/v1/factures`

```json
{
    "id_commande": 2
}
```

Réponse `422` :

```json
{
    "message": "I2 : commande non validee",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `I2 : commande non validee` | Commande EN_ATTENTE ou ANNULEE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 422 (validation). Voir [ERRORS.md](ERRORS.md)._


<a id="get-factures-id-facture-"></a>
### `GET /api/v1/factures/{id_facture}` — Consulter une facture

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | — |

Avec `commande` et ses `lignes` (sans client : utiliser `/commandes/{id}` pour l'en-tête complet).

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_facture` | Identifiant numérique. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `GET /api/v1/factures/1`

Réponse `200` :

```json
{
    "message": "Facture.",
    "data": {
        "id_facture": 1,
        "numero_facture": "FAC-2026-000001",
        "date_emission": "2026-12-22",
        "montant_ht": "217.90",
        "tva": "17.98",
        "montant_ttc": "235.88",
        "statut_facture": "PAYEE",
        "mode_paiement": "CARTE",
        "id_commande": 1,
        "commande": {
            "id_commande": 1,
            "date_commande": "2026-12-22T18:46:54+00:00",
            "statut_commande": "REMISE",
            "montant_commande": "217.90",
            "id_client": 1,
            "cin_pharmacien": "BK456789",
            "id_ordonnance": 1,
            "date_remise": "2026-12-22T18:46:55+00:00",
            "cin_pharmacien_remise": "BK456789",
            "lignes": [
                {
                    "id_produit": 1,
                    "qte_vendue": 3,
                    "prix_unitaire": "26.50",
                    "produit": {
                        "id_produit": 1,
                        "nom_commercial": "Doliprane 1000 mg",
                        "type_produit": "MEDICAMENT",
                        "forme": "Comprimé",
                        "dosage": "1000 mg",
                        "prix_achat": "15.20",
                        "prix_vente": "26.50",
                        "seuil_alerte": 20,
                        "ordonnance_obligatoire": false,
                        "id_categorie": 1
                    }
                }
            ]
        }
    }
}
```

_Tableaux réduits : `data.commande.lignes` : 3 éléments, seul le premier est montré._

</details>

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu). Voir [ERRORS.md](ERRORS.md)._


<a id="patch-factures-id-facture-payer"></a>
### `PATCH /api/v1/factures/{id_facture}/payer` — Enregistrer le paiement

|  |  |
|---|---|
| Authentification | Jeton Sanctum obligatoire (Bearer) + compte actif |
| Rôles autorisés | Pharmacien |
| Cahier des charges | O21, RG63, RG95 |

**Paramètres d'URL**

| Paramètre | Description |
|---|---|
| `id_facture` | Identifiant numérique. |

**Corps JSON**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| `mode_paiement` | enum | oui | `ESPECES`, `CARTE` ou `CHEQUE`. |

<details open><summary><b>Exemple — réponse 200</b></summary>

Requête : `PATCH /api/v1/factures/1/payer`

```json
{
    "mode_paiement": "CARTE"
}
```

Réponse `200` :

```json
{
    "message": "Paiement enregistré.",
    "data": {
        "id_facture": 1,
        "numero_facture": "FAC-2026-000001",
        "date_emission": "2026-12-22",
        "montant_ht": "217.90",
        "tva": "17.98",
        "montant_ttc": "235.88",
        "statut_facture": "PAYEE",
        "mode_paiement": "CARTE",
        "id_commande": 1
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/factures/1/payer`

```json
{
    "mode_paiement": "BITCOIN"
}
```

Réponse `422` :

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "mode_paiement": [
            "La valeur du champ mode de paiement est invalide."
        ]
    }
}
```

</details>

<details><summary><b>Exemple — réponse 422</b></summary>

Requête : `PATCH /api/v1/factures/1/payer`

```json
{
    "mode_paiement": "CARTE"
}
```

Réponse `422` :

```json
{
    "message": "Seule une facture en attente peut être payée.",
    "data": null
}
```

</details>

**Erreurs propres à cet endpoint**

| Code | Message renvoyé | Signification |
|---|---|---|
| 422 | `Seule une facture en attente peut être payée.` | Déjà PAYEE. |

_Erreurs communes possibles : 401 (jeton absent/expiré/révoqué), 403 (compte désactivé), 403 (rôle non autorisé), 404 (identifiant inconnu), 422 (validation). Voir [ERRORS.md](ERRORS.md)._

