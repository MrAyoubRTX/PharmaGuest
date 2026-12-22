# Erreurs et validations

Toutes les réponses de l'API, succès comme erreurs, sont en JSON et ont la même enveloppe. Ce document décrit comment les reconnaître et quoi afficher. Sources : `bootstrap/app.php`, `app/Exceptions/ErreurSql.php`, `app/Exceptions/RegleMetierException.php`, `app/Http/Requests/ApiFormRequest.php`, les middlewares et les 25 déclencheurs SQL.

## 1. Format des réponses

**Succès (objet ou action)**

```json
{ "message": "Client enregistré.", "data": { "id_client": 1, "...": "..." } }
```

**Succès (liste paginée)** : un bloc `meta` s'ajoute (voir [REACT_INTEGRATION.md](REACT_INTEGRATION.md#pagination)).

```json
{ "message": "Liste des clients.", "data": [ ... ], "meta": { "page": 1, "par_page": 15, "total": 42, "derniere_page": 3 } }
```

**Erreur** : `data` vaut toujours `null`.

```json
{ "message": "Accès refusé : cette action est réservée au rôle PHARMACIEN.", "data": null }
```

**Erreur de validation (422)** : un bloc `errors` s'ajoute. Clé = nom du champ envoyé, valeur = **liste** de messages en français.

```json
{
    "message": "Les données envoyées sont invalides.",
    "data": null,
    "errors": {
        "email_personnel": ["Le champ e-mail est obligatoire."],
        "lignes.0.qte_vendue": ["Le champ quantité doit être supérieur ou égal à 1."]
    }
}
```

Les champs d'un tableau ont une clé **indexée** : `lignes.0.qte_vendue` est la quantité de la 1ʳᵉ ligne (index 0).

## 2. Codes HTTP

| Code | Quand | Clé `errors` | Que faire côté React |
|---|---|---|---|
| **200** | Lecture, modification ou action réussie | — | Utiliser `data` et afficher `message` en notification si utile |
| **201** | Création réussie (POST) | — | Idem |
| **401** | Jeton absent, invalide, expiré (480 min) ou révoqué (logout, désactivation, réinitialisation ou changement de mot de passe) | non | Supprimer le jeton stocké et rediriger vers la page de connexion. **Exception** : sur `POST /auth/login`, 401 = « Identifiants incorrects. » ; rester sur la page et afficher le message |
| **403** | (a) rôle non autorisé ; (b) compte désactivé | non | (a) afficher « Accès refusé » (ne devrait pas arriver si les menus sont filtrés par rôle) ; (b) message `Ce compte est désactivé. Contactez un administrateur.` : déconnecter l'utilisateur (son jeton a été supprimé par le serveur) |
| **404** | Route inconnue, ou identifiant inexistant dans l'URL (y compris non numérique : `/produits/abc`) | non | Page ou message « Élément introuvable » |
| **405** | Mauvaise méthode HTTP | non | Erreur de programmation du frontend |
| **409** | Suppression d'un élément encore utilisé, ou doublon détecté par la base | non | Afficher le message (ex. : catégorie contenant des produits) |
| **422** | (a) validation (`errors` présent) ; (b) règle métier refusée par le serveur ou par un déclencheur (`errors` absent) | (a) oui / (b) non | (a) afficher chaque message sous son champ ; (b) afficher `message` dans une alerte en haut du formulaire ou de la page |
| **429** | Plus de 5 tentatives de connexion par minute (même adresse IP) | non | Afficher le message (il contient le nombre de secondes) et désactiver le bouton |
| **500** | Erreur serveur imprévue | non | Message générique « Erreur du serveur, réessayez. ». **Ne jamais afficher le `message` brut** (en mode debug il contient du SQL) |

**Distinguer les deux 403** : comparer `message`. Celui du compte désactivé est exactement `Ce compte est désactivé. Contactez un administrateur.` ; celui du rôle commence par `Accès refusé :`.

**Distinguer les deux 422** : la présence de la clé `errors`.

## 3. Messages de validation (422 avec `errors`)

Les messages sont construits par `ApiFormRequest` avec un **libellé français** du champ (`:attribute`). Le frontend peut les afficher tels quels sous les champs.

| Règle | Modèle de message |
|---|---|
| required | `Le champ {libellé} est obligatoire.` |
| present | `Le champ {libellé} doit être présent.` (clé à envoyer même à `null`) |
| prohibited / missing | `Le champ {libellé} ne peut pas être modifié ici.` ; à la création d'un compte : `Le champ {libellé} ne peut pas être envoyé à la création du compte.` ; champ propre à un autre rôle : `Le champ {libellé} concerne uniquement le rôle {rôle}.` |
| string | `Le champ {libellé} doit être une chaîne de caractères.` |
| integer | `Le champ {libellé} doit être un nombre entier.` |
| numeric | `Le champ {libellé} doit être un nombre.` |
| decimal | `Le champ {libellé} doit avoir au plus 2 décimales.` |
| boolean | `Le champ {libellé} doit être vrai ou faux.` |
| array | `Le champ {libellé} doit être une liste.` |
| email | `Le champ {libellé} doit être une adresse e-mail valide.` (message spécifique au login : `L'adresse e-mail n'est pas valide.`) |
| date | `Le champ {libellé} doit être une date valide.` |
| in | `La valeur du champ {libellé} est invalide.` |
| regex | `Le format du champ {libellé} est invalide.` (CIN) |
| distinct | `Le champ {libellé} contient une valeur en double.` (même produit deux fois dans `lignes`) |
| exists | `L'élément choisi pour {libellé} n'existe pas.` |
| unique | `Cette valeur de {libellé} est déjà utilisée.` |
| confirmed | `La confirmation du champ {libellé} ne correspond pas.` |
| different | `Le champ {libellé} doit être différent de {autre}.` |
| current_password | `L'ancien mot de passe est incorrect.` |
| before / before_or_equal | `Le champ {libellé} doit être une date antérieure (ou égale) à aujourd'hui.` (date de naissance de Mon compte : `La date de naissance doit être antérieure à aujourd'hui.`) |
| after / after_or_equal | `Le champ {libellé} doit être une date postérieure (ou égale) à la {autre date}.` (ex. `… postérieure à la date de réception.`) |
| min | nombre : `… supérieur ou égal à {min}.` ; texte : `… contenir au moins {min} caractères.` ; liste : `… contenir au moins {min} élément(s).` |
| max | nombre : `… inférieur ou égal à {max}.` ; texte : `… ne doit pas dépasser {max} caractères.` ; liste : `… ne doit pas contenir plus de {max} éléments.` |
| mot de passe : casse | `Le champ {libellé} doit contenir au moins une majuscule et une minuscule.` |
| mot de passe : chiffre | `Le champ {libellé} doit contenir au moins un chiffre.` |

**Messages spécifiques** :

| Endpoint | Champ | Message |
|---|---|---|
| `POST /auth/login` | `email_personnel` | `L'adresse e-mail est obligatoire.` / `L'adresse e-mail n'est pas valide.` / `L'adresse e-mail ne doit pas dépasser 100 caractères.` |
| `POST /auth/login` | `mot_de_passe` | `Le mot de passe est obligatoire.` |
| `PUT /mon-compte` | `date_naissance` | `La date de naissance doit être antérieure à aujourd'hui.` |
| `POST /factures` | `id_commande` | `Cette commande a déjà une facture.` |

Les **libellés** de chaque champ (ce qui remplace `{libellé}`) sont donnés dans [FORMS.md](FORMS.md), formulaire par formulaire.

## 4. Refus métier (422 sans `errors`)

### 4.1 Messages produits par le code Laravel (accentués)

| Message | Endpoint | Cause |
|---|---|---|
| `Cette ordonnance a déjà été vérifiée.` | `PATCH /ordonnances/{id}/verifier` | L'ordonnance n'est plus EN_ATTENTE |
| `Ce produit est déjà dans la commande : modifiez sa quantité.` | `POST /commandes/{id}/lignes` | Doublon de ligne |
| `Ce produit a déjà été préparé (RG75).` | `POST /commandes/{id}/preparations` | Préparation en double |
| `I1 : ce produit ne fait pas partie de la commande.` | `POST /commandes/{id}/preparations` | Produit absent des lignes |
| `Seule une facture en attente peut être payée.` | `PATCH /factures/{id}/payer` | Facture déjà payée |
| `Seule une commande fournisseur en cours peut être annulée.` | `PATCH /commandes-fournisseurs/{id}/annuler` | Déjà livrée ou annulée |

### 4.2 Messages des déclencheurs SQL (renvoyés tels quels, **sans accents**)

Le cahier des charges (§7.11) place les règles critiques dans la base. Leurs messages remontent bruts dans `message`. Le frontend peut les afficher tels quels, ou les remplacer par le texte proposé (correspondance exacte de la chaîne).

| Message exact de la base | Endpoint(s) | Texte proposé pour l'interface |
|---|---|---|
| `Il doit rester au moins un administrateur actif` | `PATCH /personnel/{cin}/desactiver` | Impossible : il doit rester au moins un administrateur actif. |
| `Changement de role : creer un nouveau compte` | (inatteignable : `role` est interdit en modification) | Le rôle ne peut pas être modifié : créez un nouveau compte. |
| `XT : role incompatible` | (interne, inatteignable via l'API) | — |
| `I3/I4 : ordonnance non acceptee ou autre client` | `POST /commandes`, `PATCH /commandes/{id}/ordonnance` | L'ordonnance doit être acceptée et appartenir au client de la commande. |
| `Ordonnance perimee (plus de 3 mois)` | idem | Cette ordonnance a plus de 3 mois : elle est périmée. |
| `Ordonnance deja utilisee par une autre commande` | idem | Cette ordonnance est déjà utilisée par une autre commande. |
| `Commande validee : non modifiable` | `PATCH /commandes/{id}/ordonnance` | La commande est validée : elle ne peut plus être modifiée. |
| `Transition de statut interdite` | `PATCH /commandes/{id}/valider`, `/annuler`, `/remettre` | Action impossible dans l'état actuel de la commande. |
| `RG44 : commande sans ligne` | `PATCH /commandes/{id}/valider` | Ajoutez au moins un produit avant de valider. |
| `Ordonnance obligatoire : au moins un produit de la commande l'exige` | `PATCH /commandes/{id}/valider` | Un produit de la commande exige une ordonnance : rattachez-en une. |
| `Stock insuffisant` | `PATCH /commandes/{id}/valider`, `POST /mouvements` | Stock insuffisant pour ce produit. |
| `Remise impossible : facture payee requise` | `PATCH /commandes/{id}/remettre` | La facture doit être payée avant la remise. |
| `Remise : informations non modifiables` | (inatteignable via l'API) | — |
| `Tous les produits doivent etre prepares` | (interne au passage automatique à PREPAREE) | — |
| `Validation reservee a un pharmacien` / `Remise reservee a un pharmacien` | (inatteignables : le serveur fournit toujours le pharmacien connecté) | — |
| `Une commande est creee EN_ATTENTE` | (inatteignable) | — |
| `Commande cloturee` | `POST` et `DELETE /commandes/{id}/lignes…` | La commande n'est plus modifiable. |
| `Ligne non modifiable` | `PUT /commandes/{id}/lignes/{id_produit}` | La commande n'est plus modifiable. |
| `Preparation possible seulement pour une commande validee` | `POST /commandes/{id}/preparations` | Seule une commande validée peut être préparée. |
| `Preparation non modifiable` / `Preparation non supprimable` | (aucune route ne le permet) | — |
| `I2 : commande non validee` | `POST /factures` | La commande doit être validée avant la facturation. |
| `Facture : montant HT different de la commande` / `Facture : TVA incorrecte (medicament 0 %, parapharmacie 20 %)` | (inatteignables : montants calculés par le serveur) | — |
| `Facture : montants non modifiables` | (aucune route ne le permet) | — |
| `I5 : produit different de la commande fournisseur` | `POST /lots` | Le produit du lot ne correspond pas à la commande fournisseur. |
| `Commande fournisseur deja livree ou annulee` | `POST /lots` | Cette commande fournisseur est déjà livrée ou annulée. |
| `I6 : sortie de vente sans commande validee` / `I7 : lot hors commande` | (internes aux sorties automatiques) | — |
| `Mouvement non modifiable` / `Mouvement non supprimable` | (aucune route ne le permet) | — |

## 5. Conflits (409)

| Message | Cause |
|---|---|
| `Opération impossible : cet élément est utilisé par d'autres données.` | `DELETE` d'une catégorie qui a des produits, d'un produit utilisé (vente, lot, commande fournisseur) ou d'un fournisseur qui a des commandes |
| `Cet élément existe déjà (valeur en double).` | Doublon refusé par la base. Normalement intercepté avant par la validation (`unique`) ; peut survenir en cas de double clic simultané |

## 6. Contraintes CHECK (422)

Normalement inatteignables, car la validation Laravel refuse ces valeurs avant la base. Elles sont listées pour être complet : `Le prix d'achat doit être positif ou nul.`, `Le prix de vente doit être positif ou nul.`, `La quantité vendue doit être supérieure à 0.`, `Le montant TTC doit être égal au montant HT plus la TVA.`, `Une facture payée doit indiquer son mode de paiement.`, `La quantité commandée doit être supérieure à 0.`, `La quantité initiale du lot doit être supérieure à 0.`, `La quantité actuelle du lot ne peut pas être négative.`, `La date de péremption doit être postérieure à la date de réception.`, `La quantité du mouvement doit être supérieure à 0.`, `Un mouvement est soit saisi par un gestionnaire, soit issu d'une vente.`, `Une ordonnance vérifiée doit indiquer le pharmacien.`

## 7. Défauts connus des messages

| N° | Défaut | État | Conseil frontend |
|---|---|---|---|
| D1 | Le mot-clé `today` apparaissait en anglais (`… antérieure ou égale au today.`) | **Corrigé** (étape 05) : `… à aujourd'hui.` | Aucun |
| D2 | Le nombre de décimales s'affichait `0-2` | **Corrigé** (étape 05) : `… au plus 2 décimales.` | Limiter quand même la saisie (`step="0.01"`) |
| D3 | Accord incorrect (`… postérieure au date de réception.`) | **Corrigé** (étape 05) : `… postérieure à la date de réception.` | Aucun |
| D4 | Les messages des déclencheurs n'ont pas d'accents (`Commande cloturee`) et certains portent un code technique (`I3/I4 :`, `RG44 :`) | **Non corrigé** (reporté à l'audit final) | Table de correspondance du §4.2 |
| A4 | `PUT /personnel/{cin}` avec `cin`, `role`, `actif` ou `mot_de_passe` à `null` ou `""` renvoyait **500** (SQL visible en mode debug) | **Corrigé** (étape 05) : 422 `Le champ … ne peut pas être modifié ici.` | Ne pas envoyer ces clés |
| A5 | Champ propre à un autre rôle envoyé à `null` ou `""` (création ou modification du personnel) renvoyait **500** (colonne inconnue) | **Corrigé** (étape 05) : 422 `Le champ … concerne uniquement le rôle …` | N'envoyer que le champ du rôle concerné |
| G1 | `description` d'une catégorie de plus de 65 535 octets ⇒ **500** (SQL 1406 / 1366) | **Corrigé** (étape 06) : 422 au-delà de 1 000 caractères | `maxlength="1000"` |
| P1 | `seuil_alerte` d'un produit supérieur à 2 147 483 647 ⇒ **500** (SQL 1264, colonne `INT`) | **Corrigé** (étape 07) : 422 « … doit être inférieur ou égal à 2147483647. » | `max="2147483647"` sur le champ |
| P2 | Prix saisi avec une virgule (`"26,50"`) ⇒ deux messages, dont « au plus 2 décimales » hors de propos | **Corrigé** (étape 07) : un seul message « … doit être un nombre. » | Convertir la virgule en point avant l'envoi |
| CF1 | `qte_commandee` d'une commande fournisseur supérieure à 2 147 483 647 ⇒ **500** (SQL 1264, colonne `INT`) | **Corrigé** (étape 09) : 422 « Le champ quantité commandée doit être inférieur ou égal à 2147483647. » | `max="2147483647"` sur le champ |
| CF2 | Montant de commande fournisseur saisi avec une virgule (`"615,00"`) ⇒ deux messages | **Corrigé** (étape 09) : un seul message « Le champ montant doit être un nombre. » | Convertir la virgule en point avant l'envoi |
| CF3 | `PATCH /commandes-fournisseurs/{id}/annuler` renvoyait la commande sans `fournisseur`, `produit` ni `lots`, contrairement à la création et à la fiche | **Corrigé** (étape 09) : même structure pour création, fiche et annulation (`lots` = `[]` si aucun lot) ; la liste reste sans `lots` | Réutiliser le même composant d'affichage |
| L1 | `qte_initiale` d'un lot supérieure à 2 147 483 647 ⇒ **500** (SQL 1264) | **Corrigé** (étape 10) : 422 « Le champ quantité initiale doit être inférieur ou égal à 2147483647. » | `max="2147483647"` |
| MV1 | `qte_mouvement` supérieure à 2 147 483 647 ⇒ **500** (SQL 1264) | **Corrigé** (étape 10) : 422 « Le champ quantité doit être inférieur ou égal à 2147483647. » | `max="2147483647"` |
| MV2 | `ENTREE` portant `qte_actuelle` au-delà de 2 147 483 647 ⇒ **500** (SQL 1264 dans le trigger) | **Corrigé** (étape 10) : 422 « Le champ quantité ne peut pas dépasser N pour ce lot : sa quantité actuelle ne peut excéder 2147483647. » | Limiter à 2147483647 − `qte_actuelle` |
| L2 | Date de péremption invalide (`2026-02-30`, `22/12/2027`) ⇒ deux messages dont « postérieure à la date de réception » hors de propos | **Corrigé** (étape 10) : un seul message « … doit être une date valide. » | Utiliser `input type="date"` (format `AAAA-MM-JJ`) |
| L3 | Lot rattaché à une commande fournisseur mais daté d'avant cette commande : accepté | **Corrigé** (étape 10) : 422 « Le champ date de réception doit être une date postérieure ou égale à la date de la commande fournisseur (AAAA-MM-JJ). » | `min` = `date_cmd_fourn` sur la date de réception |
| R1 | `POST /mouvements` renvoyait `lot` sans `produit` | **Corrigé** (étape 10) : `lot.produit`, comme la liste et la fiche | Aucun |
| R3 | `GET /mouvements?origine=` avec une valeur inconnue renvoyait tous les mouvements | **Corrigé** (étape 10) : liste vide, comme `type_mouvement` inconnu | N'envoyer que `manuel` ou `vente` |
