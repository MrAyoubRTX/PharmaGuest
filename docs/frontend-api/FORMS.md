# Formulaires

Ce document décrit les 22 formulaires que l'API permet de construire. Les règles viennent des FormRequests (`app/Http/Requests/…`) ; le **libellé** est celui que le serveur utilise dans ses messages d'erreur (méthode `attributes()`). Utiliser le même libellé dans l'interface garantit des messages cohérents.

Les actions sans saisie (activer, désactiver, valider, annuler, remettre, supprimer) ne sont pas des formulaires mais des **boutons avec confirmation**. Elles sont listées au §23.

## Conventions communes

| Sujet | Règle |
|---|---|
| Envoi | `fetch` avec `Content-Type: application/json` ; corps = objet JSON plat (sauf `lignes` de la vente) |
| Dates | `<input type="date">` renvoie déjà `AAAA-MM-JJ`, le format attendu |
| Nombres | Envoyer des **nombres** JSON (`25`, `48.5`), pas des chaînes ; `step="0.01"` pour les montants, `step="1"` pour les quantités |
| Booléens | Envoyer `true` / `false` (case à cocher) |
| Champ facultatif vide | Envoyer `null` ou ne pas envoyer la clé. Une chaîne vide `""` est convertie en `null` par Laravel : elle échoue sur un champ obligatoire |
| Modification | `PUT` partiel : envoyer **seulement les champs modifiés**. Un champ obligatoire envoyé vide est refusé |
| Erreurs | 422 : afficher `errors[champ][0]` sous chaque champ ; 422 sans `errors` ou 409 : afficher `message` en haut du formulaire ([ERRORS.md](ERRORS.md)) |
| Bouton d'envoi | Désactivé pendant la requête, pour éviter un double envoi |
| Longueurs | Reporter `maxLength` côté HTML (valeurs ci-dessous) |

**Listes déroulantes à valeurs fixes** (valeurs exactes des ENUM de la base) :

| Liste | Valeurs envoyées → libellé proposé |
|---|---|
| Rôle | `ADMINISTRATEUR` → Administrateur, `PHARMACIEN` → Pharmacien, `PREPARATEUR` → Préparateur, `GESTIONNAIRE` → Gestionnaire de stock |
| Type de produit | `MEDICAMENT` → Médicament (TVA 0 %), `PARAPHARMACIE` → Parapharmacie (TVA 20 %) |
| Type de mouvement | `ENTREE` → Entrée, `SORTIE` → Sortie |
| Décision sur ordonnance | `ACCEPTEE` → Acceptée, `REFUSEE` → Refusée |
| Mode de paiement | `ESPECES` → Espèces, `CARTE` → Carte bancaire, `CHEQUE` → Chèque |

---

## 1. Connexion

| | |
|---|---|
| Objectif | Ouvrir une session (O02) |
| Endpoint | `POST /api/v1/auth/login` (public) |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `email_personnel` | Adresse e-mail | `email`, `autocomplete="username"` | oui | format e-mail, 100 max |
| `mot_de_passe` | Mot de passe | `password`, `autocomplete="current-password"` | oui | non vide |

Envoi : `{ "email_personnel": "k.benali@pharmagest.ma", "mot_de_passe": "Pharma2026" }`

Messages : 422 sous les champs (`L'adresse e-mail est obligatoire.`, `L'adresse e-mail n'est pas valide.`, `Le mot de passe est obligatoire.`) ; 401 `Identifiants incorrects.`, 403 `Ce compte est désactivé. Contactez un administrateur.` et 429 `Trop de tentatives. Réessayez dans 60 secondes.` en alerte au-dessus du formulaire.

## 2. Modifier mon compte

| | |
|---|---|
| Objectif | Le membre met à jour ses coordonnées (O03, RG85, RG87) |
| Endpoint | `PUT /api/v1/mon-compte` — préremplir avec `GET /api/v1/mon-compte` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `email_personnel` | e-mail | `email` | non vide si envoyé | 100 max |
| `tel_personnel` | téléphone | `tel` | non vide si envoyé | 20 max |
| `adresse_personnel` | adresse | `text` / `textarea` | non | 200 max, peut être vidée (`null`) |
| `date_naissance` | date de naissance | `date` | non vide si envoyé | `max` = hier |

**Afficher en lecture seule, sans jamais les envoyer** : CIN, nom, prénom, ville, rôle, statut, date de création, champ du rôle. Leur présence dans le corps, même vide, provoque un 422 `Le champ … ne peut pas être modifié ici.`

Envoi (seulement ce qui a changé) : `{ "tel_personnel": "0670000001", "adresse_personnel": "8 rue Allal Ben Abdellah" }`

## 3. Changer mon mot de passe

| | |
|---|---|
| Objectif | O04, RG86 |
| Endpoint | `PUT /api/v1/mon-compte/mot-de-passe` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `ancien_mot_de_passe` | ancien mot de passe | `password`, `autocomplete="current-password"` | oui | non vide |
| `nouveau_mot_de_passe` | nouveau mot de passe | `password`, `autocomplete="new-password"` | oui | 8 caractères min, 1 majuscule, 1 minuscule, 1 chiffre, différent de l'ancien |
| `nouveau_mot_de_passe_confirmation` | (confirmation) | `password` | oui | identique au nouveau |

L'erreur de confirmation est renvoyée sur `nouveau_mot_de_passe` (`La confirmation du champ nouveau mot de passe ne correspond pas.`), pas sur le champ de confirmation. Après succès : prévenir l'utilisateur que **ses autres sessions ont été fermées**.

## 4. Créer un compte du personnel

| | |
|---|---|
| Objectif | O01 — administrateur |
| Endpoint | `POST /api/v1/personnel` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `role` | rôle | `select` (4 valeurs) | oui | **À placer en premier** : il détermine le champ spécifique affiché |
| `cin` | CIN | `text`, `autocapitalize="characters"` | oui | `^[A-Z]{1,2}[0-9]{1,10}$` après passage en majuscules, 12 max (le serveur met en majuscules et retire les espaces) |
| `nom_personnel` | nom | `text` | oui | 50 max |
| `prenom_personnel` | prénom | `text` | oui | 50 max |
| `date_naissance` | date de naissance | `date` | oui | antérieure à aujourd'hui |
| `ville` | ville | `text` | oui | 50 max |
| `adresse_personnel` | adresse | `text` | non | 200 max |
| `tel_personnel` | téléphone | `tel` | oui | 20 max |
| `email_personnel` | e-mail | `email` | oui | 100 max (unicité vérifiée par le serveur) |
| `mot_de_passe` | mot de passe | `password`, `autocomplete="new-password"` | oui | 8 min, majuscule, minuscule, chiffre |
| `mot_de_passe_confirmation` | (confirmation) | `password` | oui | identique |
| `date_nomination` | date de nomination | `date` | non | **seulement si** rôle = ADMINISTRATEUR |
| `numero_inscription_ordre` | numéro d'inscription à l'Ordre | `text` | non | **seulement si** PHARMACIEN, 30 max, unique |
| `numero_diplome` | numéro de diplôme | `text` | non | **seulement si** PREPARATEUR, 30 max |
| `depot_affecte` | dépôt affecté | `text` | non | **seulement si** GESTIONNAIRE, 50 max |

**Important** : n'envoyer que le champ spécifique du rôle choisi. Un champ spécifique d'un autre rôle, même `null` ou vide, provoque un 422 (`Le champ dépôt affecté concerne uniquement le rôle gestionnaire de stock.`). Si l'utilisateur change de rôle dans le formulaire, retirer les champs de l'ancien rôle de l'objet envoyé.

Pas de champ photo ni de case « actif » : le compte est toujours créé actif. Envoyer `actif`, `photo` ou `date_creation`, même `null`, provoque un 422 (`Le champ statut ne peut pas être envoyé à la création du compte.`).

## 5. Modifier un compte du personnel

| | |
|---|---|
| Objectif | RG05 — administrateur |
| Endpoint | `PUT /api/v1/personnel/{cin}` — préremplir avec `GET /api/v1/personnel/{cin}` |

Champs modifiables : `nom_personnel`, `prenom_personnel`, `date_naissance`, `ville`, `adresse_personnel`, `tel_personnel`, `email_personnel` et **le champ du rôle actuel** (dans `details_role`), avec les mêmes règles qu'à la création. Afficher **en lecture seule** : CIN, rôle, statut. Le mot de passe a son propre formulaire (§6) ; le statut passe par les boutons Activer / Désactiver.

**Ne jamais envoyer** `cin`, `role`, `actif`, `mot_de_passe`, `photo` ni `date_creation` : leur présence, même `null` ou vide, provoque un 422 `Le champ … ne peut pas être modifié ici.` Même règle pour le champ spécifique d'un autre rôle (`… concerne uniquement le rôle …`). Envoyer de préférence les seuls champs modifiés.

## 6. Réinitialiser le mot de passe d'un membre

| | |
|---|---|
| Objectif | O05, RG88 — administrateur, sans l'ancien mot de passe |
| Endpoint | `PUT /api/v1/personnel/{cin}/mot-de-passe` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `mot_de_passe` | nouveau mot de passe | `password`, `autocomplete="new-password"` | oui | 8 min, majuscule, minuscule, chiffre |
| `mot_de_passe_confirmation` | (confirmation) | `password` | oui | identique |

Prévenir l'administrateur que le membre est **déconnecté partout**.

## 7. Catégorie (création / modification)

| | |
|---|---|
| Endpoints | `POST /api/v1/categories` ; `PUT /api/v1/categories/{id}` — gestionnaire |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `libelle` | libellé | `text` | oui | 80 max ; unicité vérifiée par le serveur **sans casse ni accents** (`Hygiène` existe ⇒ `hygiene` refusé : « Cette valeur de libellé est déjà utilisée. ») |
| `description` | description | `textarea`, `maxlength="1000"` | non | 1 000 caractères max (« Le champ description ne doit pas dépasser 1000 caractères. ») |

La réponse (création ou modification) a la même forme que la liste, `nombre_produits` compris : elle peut remplacer directement l'élément dans la liste affichée.

## 8. Produit (création / modification)

| | |
|---|---|
| Endpoints | `POST /api/v1/produits` ; `PUT /api/v1/produits/{id}` — gestionnaire |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `nom_commercial` | nom commercial | `text` | oui | 100 max |
| `type_produit` | type de produit | `select` ou boutons radio | oui | MEDICAMENT / PARAPHARMACIE |
| `id_categorie` | catégorie | `select` alimenté par `GET /categories` (`libelle`, valeur `id_categorie`) | oui | — |
| `forme` | forme | `text` | non | 50 max |
| `dosage` | dosage | `text` | non | 30 max |
| `prix_achat` | prix d'achat | `number`, `min="0"`, `step="0.01"` | oui | ≥ 0, 2 décimales max |
| `prix_vente` | prix de vente | `number`, `min="0"`, `step="0.01"` | oui | ≥ 0, 2 décimales max |
| `seuil_alerte` | seuil d'alerte | `number`, `min="0"`, `max="2147483647"`, `step="1"` | oui | entier entre 0 et 2 147 483 647 |
| `ordonnance_obligatoire` | ordonnance obligatoire | `checkbox` | oui | envoyer le booléen JSON `true` ou `false` (jamais absent à la création). Ne pas envoyer la chaîne `"true"` : elle est refusée |

Les prix sont reçus en chaînes (`"48.50"`). Pour préremplir le formulaire, les convertir avec `Number()`. Envoyer un nombre JSON ou une chaîne avec un **point** : `"26,50"` est refusé (« Le champ prix de vente doit être un nombre. »).

## 9. Fournisseur (création / modification)

| | |
|---|---|
| Endpoints | `POST /api/v1/fournisseurs` ; `PUT /api/v1/fournisseurs/{id}` — gestionnaire |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `raison_sociale` | raison sociale | `text` | oui | 100 max. Aucun contrôle de doublon : le serveur accepte un nom déjà utilisé (afficher éventuellement un avertissement côté React à partir de `GET /fournisseurs?q=`) |
| `contact` | contact | `text` | non | 100 max |
| `tel_fournisseur` | téléphone | `tel` | non | 20 max ; envoyer la valeur du champ telle quelle (**chaîne**), jamais convertie en nombre ; aucun format imposé |
| `email_fournisseur` | e-mail | `email` | non | 100 max |
| `adresse_fournisseur` | adresse | `textarea` | non | 200 max |

Le bouton « Supprimer » échoue (409) dès que le fournisseur a reçu une commande, même annulée : prévoir le message « Ce fournisseur a des commandes : il ne peut pas être supprimé. »

## 10. Commande fournisseur

| | |
|---|---|
| Objectif | O09 — gestionnaire ; un seul produit par commande |
| Endpoint | `POST /api/v1/commandes-fournisseurs` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `id_fournisseur` | fournisseur | `select` ← `GET /fournisseurs?par_page=100` | oui | — |
| `id_produit` | produit | `select` ou recherche ← `GET /produits?q=…` | oui | — |
| `qte_commandee` | quantité commandée | `number`, `min="1"`, `max="2147483647"`, `step="1"` | oui | entier entre 1 et 2147483647 |
| `montant_cmd_fourn` | montant | `number`, `min="0"`, `max="99999999.99"`, `step="0.01"` | oui | ≥ 0, 2 décimales max, **point décimal** (convertir `,` en `.` avant l'envoi). Suggestion : préremplir avec quantité × `prix_achat` (modifiable) |
| `date_cmd_fourn` | date de commande | `date`, `max` = aujourd'hui | non (défaut : aujourd'hui) | pas dans le futur |
| `date_livraison_prevue` | date de livraison prévue | `date` | non | ≥ date de commande |

**Comportements à refléter**

- **Montant libre (O1)** : l'API ne calcule pas le montant et ne le compare pas au prix d'achat. Un préremplissage côté frontend reste une simple aide.
- Le statut et le gestionnaire ne se saisissent pas : la commande est créée `EN_COURS` au nom de l'utilisateur connecté.
- **Pas de formulaire de modification** : une commande ne se modifie ni ne se supprime (405). Afficher le bouton **« Annuler la commande »** uniquement si `statut_cmd_fourn = EN_COURS` (sinon 422 « Seule une commande fournisseur en cours peut être annulée. »). Demander une confirmation : l'annulation est définitive.
- La création, la fiche et l'annulation renvoient la même structure (`fournisseur`, `produit`, `lots`) : mettre à jour l'affichage directement avec la réponse.
- La réception d'un lot rattaché (formulaire §11) passe la commande à `LIVREE` ; recharger la commande ensuite.

## 11. Réception d'un lot

| | |
|---|---|
| Objectif | O10, RG96 — gestionnaire |
| Endpoint | `POST /api/v1/lots` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `id_produit` | produit | `select` ou recherche ← `GET /produits` | oui | — |
| `id_cmd_fourn` | commande fournisseur | `select` ← `GET /commandes-fournisseurs?statut=EN_COURS&id_produit={id_produit}` + option « Aucune » | non | doit concerner le même produit |
| `numero_lot` | numéro de lot | `text` | oui | 30 max |
| `qte_initiale` | quantité initiale | `number`, `min="1"`, `max="2147483647"`, `step="1"` | oui | entier entre 1 et 2147483647 (suggestion : préremplir avec `qte_commandee`). **O2** : une quantité différente de `qte_commandee` est acceptée et la commande passe quand même à `LIVREE` ; afficher un avertissement non bloquant si elles diffèrent |
| `date_reception` | date de réception | `date`, `max` = aujourd'hui ; si une commande est choisie, `min` = `date_cmd_fourn` | non (défaut : aujourd'hui) | pas dans le futur ; **≥ date de la commande fournisseur** si `id_cmd_fourn` est choisi |
| `date_peremption` | date de péremption | `date`, `min` = lendemain de la réception | oui | **strictement après** la date de réception |

**Comportements à refléter**

- **Lot déjà périmé** : une péremption passée est acceptée (régularisation). Afficher un avertissement non bloquant (« Ce lot est déjà périmé : il ne sera pas vendu. ») si `date_peremption` ≤ aujourd'hui.
- **Quantité reçue (O2)** : jamais comparée à la quantité commandée par l'API ; avertissement non bloquant côté frontend.
- Un lot ne se modifie pas et ne se supprime pas : vérifier la saisie avant l'envoi ; une erreur de quantité se corrige ensuite par un mouvement manuel (§12).
- Ne proposer dans `id_cmd_fourn` que les commandes `EN_COURS` du produit choisi : une commande livrée ou annulée est refusée (422).

Après succès : la quantité actuelle est fixée, le mouvement d'entrée est créé et la commande fournisseur passe à LIVREE. Rafraîchir ces listes.

## 12. Mouvement de stock manuel

| | |
|---|---|
| Objectif | O11 — gestionnaire (casse, inventaire…) |
| Endpoint | `POST /api/v1/mouvements` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `id_lot` | lot | `select` ← `GET /lots?id_produit=…&disponible=1` pour une SORTIE, `GET /lots?id_produit=…` pour une ENTREE (un lot vide peut être réalimenté) ; afficher `numero_lot`, `date_peremption` (signaler les lots périmés), `qte_actuelle` | oui | — |
| `type_mouvement` | type de mouvement | boutons radio ENTREE / SORTIE | oui | — |
| `qte_mouvement` | quantité | `number`, `min="1"`, `max="2147483647"`, `step="1"` | oui | entier entre 1 et 2147483647 ; pour une SORTIE, ≤ `qte_actuelle` du lot (sinon `Stock insuffisant`) ; pour une ENTREE, ≤ 2147483647 − `qte_actuelle` |
| `motif` | motif | `text`, `maxlength="200"` | oui | 200 max ; texte libre (casse, perte, destruction de périmés, correction d'inventaire…) |

Un mouvement est **définitif** : il n'est ni modifiable ni supprimable. Demander une confirmation avant l'envoi. Une erreur se corrige par un mouvement inverse. Les mouvements sur un lot périmé sont acceptés. La réponse contient `lot.produit` avec la nouvelle `qte_actuelle` : mettre l'affichage à jour directement.

## 13. Client (création / modification)

| | |
|---|---|
| Endpoints | `POST /api/v1/clients` ; `PUT /api/v1/clients/{id}` — pharmacien |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `nom_client` | nom | `text` | oui | 50 max |
| `prenom_client` | prénom | `text` | oui | 50 max |
| `tel_client` | téléphone | `tel` | non | 20 max |
| `email_client` | e-mail | `email` | non | 100 max |
| `adresse_client` | adresse | `textarea` | non | 200 max |

Conseil : proposer aussi la création rapide d'un client (nom + prénom) dans une fenêtre, depuis le formulaire de vente.

## 14. Enregistrer une ordonnance

| | |
|---|---|
| Objectif | O14 — pharmacien ; créée EN_ATTENTE |
| Endpoint | `POST /api/v1/ordonnances` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `id_client` | client | recherche ← `GET /clients?q=…` | oui | — |
| `medecin_prescripteur` | médecin prescripteur | `text` | oui | 100 max |
| `date_ordonnance` | date de l'ordonnance | `date`, `max` = aujourd'hui | oui | pas dans le futur ; **avertir** si elle date de plus de 3 mois (elle sera refusée lors de la vente, RG94) |

## 15. Vérifier une ordonnance

| | |
|---|---|
| Objectif | O14 — décision définitive |
| Endpoint | `PATCH /api/v1/ordonnances/{id}/verifier` |

| Champ API | Libellé | Type HTML | Obligatoire |
|---|---|---|---|
| `statut_ordonnance` | décision | deux boutons « Accepter » (`ACCEPTEE`) / « Refuser » (`REFUSEE`) | oui |

Afficher seulement pour une ordonnance `EN_ATTENTE`, avec confirmation, car la décision est définitive.

## 16. Nouvelle vente (commande avec lignes)

| | |
|---|---|
| Objectif | O15 — pharmacien ; vente au comptoir |
| Endpoint | `POST /api/v1/commandes` |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `id_client` | client | recherche ← `GET /clients?q=…` + bouton « Nouveau client » | oui | — |
| `id_ordonnance` | ordonnance | `select` ← `GET /ordonnances?id_client={id}&statut=ACCEPTEE` + option « Aucune » | non | n'afficher que les ordonnances de moins de 3 mois |
| `lignes` | lignes | tableau dynamique (ajouter / retirer une ligne) | oui | au moins 1 ligne |
| `lignes[i].id_produit` | produit | recherche ← `GET /produits?q=…` | oui | pas deux fois le même produit |
| `lignes[i].qte_vendue` | quantité | `number`, `min="1"`, `step="1"` | oui | entier ≥ 1 |

Envoi :

```json
{ "id_client": 1, "id_ordonnance": null, "lignes": [ { "id_produit": 1, "qte_vendue": 2 }, { "id_produit": 2, "qte_vendue": 1 } ] }
```

Conseils :
- Afficher pour chaque ligne le **prix de vente** (`prix_vente`), le sous-total et un **total estimé**. Le serveur ne calcule `montant_commande` qu'à la validation : il renvoie `"0.00"` avant.
- Si un produit a `ordonnance_obligatoire: true`, signaler qu'une ordonnance acceptée est nécessaire. La validation sera refusée sans elle.
- Le stock **n'est pas visible** du pharmacien. Un stock insuffisant n'apparaît qu'au moment de valider (`Stock insuffisant`).
- Les erreurs des lignes arrivent sur `lignes.{index}.id_produit` et `lignes.{index}.qte_vendue` : les afficher sur la bonne ligne.

## 17. Ajouter un produit à une commande en attente

| | |
|---|---|
| Endpoint | `POST /api/v1/commandes/{id}/lignes` — commande EN_ATTENTE |

| Champ API | Libellé | Type HTML | Obligatoire | Validation frontend |
|---|---|---|---|---|
| `id_produit` | produit | recherche ← `GET /produits?q=…` (exclure les produits déjà dans la commande) | oui | — |
| `qte_vendue` | quantité | `number`, `min="1"` | oui | entier ≥ 1 |

## 18. Modifier la quantité d'une ligne

| | |
|---|---|
| Endpoint | `PUT /api/v1/commandes/{id}/lignes/{id_produit}` — commande EN_ATTENTE |

| Champ API | Libellé | Type HTML | Obligatoire |
|---|---|---|---|
| `qte_vendue` | quantité | `number`, `min="1"`, saisie dans la ligne du tableau | oui |

Retirer une ligne : bouton « Retirer » → `DELETE /api/v1/commandes/{id}/lignes/{id_produit}`.

## 19. Rattacher ou détacher l'ordonnance d'une commande

| | |
|---|---|
| Objectif | O16 — commande EN_ATTENTE |
| Endpoint | `PATCH /api/v1/commandes/{id}/ordonnance` |

| Champ API | Libellé | Type HTML | Obligatoire |
|---|---|---|---|
| `id_ordonnance` | ordonnance | `select` ← `GET /ordonnances?id_client={id_client de la commande}&statut=ACCEPTEE` + option « Aucune » (`null`) | la **clé** est obligatoire, même à `null` |

Envoi : `{ "id_ordonnance": 1 }` ou `{ "id_ordonnance": null }`. Sans la clé : 422 `Le champ ordonnance doit être présent.`

## 20. Préparer un produit

| | |
|---|---|
| Objectif | O19 — préparateur |
| Endpoint | `POST /api/v1/commandes/{id}/preparations` |

| Champ API | Libellé | Type HTML | Obligatoire |
|---|---|---|---|
| `id_produit` | produit | **un bouton « Préparé » par ligne** de la commande ; masqué si le produit figure déjà dans `preparations` | oui |

La liste vient de `GET /preparations`. Produits restant à préparer = `lignes[].id_produit` sauf `preparations[].id_produit`. Quand le message vaut `Produit préparé : la commande est prête.` (statut `PREPAREE`), retirer la commande de la file.

## 21. Établir la facture

| | |
|---|---|
| Objectif | O20 — pharmacien |
| Endpoint | `POST /api/v1/factures` |

| Champ API | Libellé | Type HTML | Obligatoire |
|---|---|---|---|
| `id_commande` | commande | **bouton « Établir la facture »** sur le détail d'une commande VALIDEE, PREPAREE ou REMISE dont `facture` vaut `null` | oui |

Aucune saisie de montant : HT, TVA et TTC sont calculés et figés par le serveur. Il n'existe pas de liste « commandes sans facture » : partir du détail de la commande.

## 22. Enregistrer le paiement

| | |
|---|---|
| Objectif | O21 — pharmacien |
| Endpoint | `PATCH /api/v1/factures/{id}/payer` — facture EN_ATTENTE |

| Champ API | Libellé | Type HTML | Obligatoire |
|---|---|---|---|
| `mode_paiement` | mode de paiement | boutons radio ESPECES / CARTE / CHEQUE | oui |

Afficher le **montant TTC** de manière bien visible au-dessus du choix.

## 23. Actions sans saisie (boutons avec confirmation)

| Action | Endpoint | Condition d'affichage du bouton |
|---|---|---|
| Activer un compte | `PATCH /personnel/{cin}/activer` | `actif === false` |
| Désactiver un compte | `PATCH /personnel/{cin}/desactiver` | `actif === true` (le serveur refuse pour le dernier administrateur actif) |
| Supprimer catégorie / produit / fournisseur | `DELETE …/{id}` | toujours (le serveur renvoie 409 si l'élément est utilisé) ; pour une catégorie, si `nombre_produits > 0`, avertir avant |
| Annuler une commande fournisseur | `PATCH /commandes-fournisseurs/{id}/annuler` | `statut_cmd_fourn === 'EN_COURS'` |
| Valider une commande | `PATCH /commandes/{id}/valider` | `statut_commande === 'EN_ATTENTE'` |
| Annuler une commande | `PATCH /commandes/{id}/annuler` | `statut_commande === 'EN_ATTENTE'` |
| Remettre au client | `PATCH /commandes/{id}/remettre` | `statut_commande === 'PREPAREE'` **et** `facture.statut_facture === 'PAYEE'` |
| Se déconnecter | `POST /auth/logout` | toujours |

## 24. Formulaires de filtre et de recherche (listes)

| Liste | Filtres possibles (query string) |
|---|---|
| Personnel | `q` (CIN, nom, prénom, e-mail), `role`, `actif` |
| Produits | `q` (nom commercial), `id_categorie`, `type_produit`, `ordonnance_obligatoire` |
| Fournisseurs | `q` (raison sociale) |
| Clients | `q` (nom, prénom, téléphone) |
| Ordonnances | `statut`, `id_client` |
| Commandes | `statut`, `id_client`, `date` (AAAA-MM-JJ) |
| Factures | `statut`, `id_commande` |
| Commandes fournisseurs | `statut`, `id_fournisseur`, `id_produit` |
| Lots | `id_produit`, `disponible=1` |
| Mouvements | `id_lot`, `type_mouvement`, `origine` (`manuel` \| `vente`) |
| Péremptions | `jours` (1 à 365, défaut 30) |

Aucune liste ne propose de **tri** au choix : l'ordre est fixé par le serveur et indiqué dans [API_ENDPOINTS.md](API_ENDPOINTS.md).
