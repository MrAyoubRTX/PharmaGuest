# Parcours utilisateurs

Les parcours suivent le §7 du cahier des charges (workflows et fiches O01 à O22) et n'utilisent que des endpoints existants. Le projet compte **4 rôles**, sans autre catégorie d'utilisateur. Le « personnel » désigne l'ensemble des membres : chacun a un rôle, et le parcours commun « Mon compte » s'applique à tous.

## 1. Cycles de vie (statuts)

Les transitions sont imposées par les déclencheurs de la base. Une action qui ne respecte pas le cycle renvoie `422 Transition de statut interdite`.

**Commande (vente)**

```
                 valider (pharmacien)          préparation du dernier produit
  EN_ATTENTE ─────────────────────────► VALIDEE ──────────────────────────► PREPAREE
      │        (montant calculé,           (automatique, par la base)           │
      │         stock sorti)                                                   │ remettre (pharmacien,
      │ annuler (pharmacien)                                                   │ facture PAYEE requise)
      ▼                                                                        ▼
   ANNULEE                                                                   REMISE
```

- Les lignes ne sont modifiables qu'en `EN_ATTENTE`.
- La facture peut être établie dès `VALIDEE` (aussi en `PREPAREE` ou `REMISE`), une seule fois.
- Une commande validée ne s'annule plus (vente au comptoir, RG98).

**Ordonnance** : `EN_ATTENTE` ──vérifier──► `ACCEPTEE` ou `REFUSEE` (décision définitive). Seule une ordonnance `ACCEPTEE`, de moins de 3 mois, du même client et non utilisée par une autre commande non annulée peut être rattachée à une vente.

**Facture** : `EN_ATTENTE` ──payer (mode de paiement)──► `PAYEE`. La valeur `ANNULEE` existe dans la base mais **aucune action ne la produit** (voir [README.md](README.md#incohérences-et-informations-manquantes)).

**Commande fournisseur** : `EN_COURS` ──réception d'un lot (automatique)──► `LIVREE`, ou `EN_COURS` ──annuler──► `ANNULEE`. Une commande fournisseur ne livre qu'un lot.

**Compte du personnel** : actif ⇄ inactif (activer / désactiver), jamais supprimé. Il reste toujours au moins un administrateur actif.

## 2. Parcours commun à tous les rôles

| Étape | Action | API | Remarque |
|---|---|---|---|
| 1 | Se connecter | `POST /auth/login` | Rediriger selon `personnel.role` |
| 2 | Restaurer la session au rechargement | `GET /auth/me` | 401 : retour à la connexion |
| 3 | Consulter son compte | `GET /mon-compte` | |
| 4 | Modifier e-mail, téléphone, adresse, date de naissance | `PUT /mon-compte` | O03 ; le reste est en lecture seule |
| 5 | Changer son mot de passe | `PUT /mon-compte/mot-de-passe` | O04 ; les autres sessions sont fermées |
| 6 | Se déconnecter | `POST /auth/logout` | |

## 3. Administrateur

**Permissions** : comptes du personnel, informations du système, consultation des commandes (§7.9).

### 3.1 Créer un compte (O01)

1. Liste du personnel : `GET /personnel?q=&role=&actif=`.
2. « Nouveau membre » : formulaire [FORMS §4](FORMS.md#4-créer-un-compte-du-personnel), en choisissant d'abord le rôle.
3. `POST /personnel` → 201. La fiche du rôle est créée automatiquement ; le compte est actif.
4. Communiquer au membre son e-mail et son mot de passe initial (hors application).

### 3.2 Modifier un compte

`GET /personnel/{cin}` → formulaire [FORMS §5](FORMS.md#5-modifier-un-compte-du-personnel) → `PUT /personnel/{cin}`. Le rôle ne change jamais : pour un changement de poste, créer un nouveau compte et désactiver l'ancien.

### 3.3 Activer / désactiver (O06)

Sur la fiche ou dans la liste : `PATCH /personnel/{cin}/desactiver` ou `/activer`. La désactivation déconnecte immédiatement le membre partout. Refus possible : `Il doit rester au moins un administrateur actif`.

### 3.4 Réinitialiser un mot de passe oublié (O05)

Le membre prévient l'administrateur → [FORMS §6](FORMS.md#6-réinitialiser-le-mot-de-passe-dun-membre) → `PUT /personnel/{cin}/mot-de-passe` → le membre se reconnecte avec le nouveau mot de passe.

### 3.5 Consulter le système (tableau de bord)

| Bloc | API |
|---|---|
| Application, base de données, sécurité | `GET /systeme` |
| Comptes par rôle et par statut | `GET /systeme/comptes` |
| Sessions ouvertes (paginées) | `GET /systeme/sessions` |
| Commandes par statut (total et aujourd'hui) | `GET /systeme/commandes` |

### 3.6 Consulter les commandes

`GET /commandes?statut=&date=&id_client=` puis `GET /commandes/{id}`. Lecture seule : aucun bouton d'action pour ce rôle.

## 4. Pharmacien

**Permissions** : clients, ordonnances, ventes (création, validation, annulation, remise), factures et paiement, lecture du catalogue et des fournisseurs, consultation des commandes.

### 4.1 Vente sans ordonnance

| Étape | Action | API |
|---|---|---|
| 1 | Chercher le client, ou le créer | `GET /clients?q=…` / `POST /clients` |
| 2 | Composer le panier | `GET /produits?q=…` (recherche) |
| 3 | Créer la commande | `POST /commandes` → `EN_ATTENTE` |
| 4 | Corriger si besoin | `POST /commandes/{id}/lignes`, `PUT …/lignes/{id_produit}`, `DELETE …/lignes/{id_produit}` |
| 5 | Valider | `PATCH /commandes/{id}/valider` → `VALIDEE` ; `montant_commande` est maintenant calculé ; le stock est sorti |
| 6 | Établir la facture | `POST /factures` `{ "id_commande": id }` → `EN_ATTENTE` |
| 7 | *(le préparateur prépare : voir §5)* | |
| 8 | Encaisser | `PATCH /factures/{id}/payer` `{ "mode_paiement": "ESPECES" }` → `PAYEE` |
| 9 | Remettre au client | `PATCH /commandes/{id}/remettre` (commande `PREPAREE` + facture `PAYEE`) → `REMISE` |

Les étapes 6 et 8 peuvent avoir lieu pendant la préparation. La remise (9) exige les deux.

### 4.2 Vente avec ordonnance (produit à `ordonnance_obligatoire: true`)

| Étape | Action | API |
|---|---|---|
| 1 | Client | `GET /clients?q=…` / `POST /clients` |
| 2 | Enregistrer l'ordonnance présentée | `POST /ordonnances` → `EN_ATTENTE` |
| 3 | La vérifier | `PATCH /ordonnances/{id}/verifier` `{ "statut_ordonnance": "ACCEPTEE" }` |
| 4 | Créer la commande avec l'ordonnance | `POST /commandes` avec `id_ordonnance` ; **ou** créer sans, puis `PATCH /commandes/{id}/ordonnance` |
| 5 | Valider, facturer, encaisser, remettre | comme au §4.1, étapes 5 à 9 |

Sans ordonnance acceptée, la validation renvoie `Ordonnance obligatoire : au moins un produit de la commande l'exige`. Si l'ordonnance est refusée, le produit qui l'exige ne peut pas être vendu : le retirer de la commande (`DELETE …/lignes/{id_produit}`) ou annuler la commande.

### 4.3 Annuler une vente

Seulement en `EN_ATTENTE` : `PATCH /commandes/{id}/annuler`. L'ordonnance rattachée redevient utilisable.

### 4.4 Gérer les clients

Liste `GET /clients?q=`, fiche `GET /clients/{id}` (avec ses ordonnances et ses commandes), modification `PUT /clients/{id}`. Pas de suppression.

### 4.5 Suivre les factures

`GET /factures?statut=EN_ATTENTE` (à encaisser), `GET /factures/{id}`. Pour imprimer une facture complète avec le client, combiner `GET /factures/{id}` et `GET /commandes/{id_commande}`.

### 4.6 Consulter le catalogue

`GET /produits`, `GET /categories`, `GET /fournisseurs` (lecture seule).

## 5. Préparateur

**Permissions** : préparation des produits, consultation des commandes.

| Étape | Action | API |
|---|---|---|
| 1 | Ouvrir la file des commandes à préparer (les plus anciennes d'abord) | `GET /preparations` (commandes `VALIDEE`) |
| 2 | Ouvrir une commande | données déjà dans la file, ou `GET /commandes/{id}` |
| 3 | Pour chaque produit prêt, cliquer « Préparé » | `POST /commandes/{id}/preparations` `{ "id_produit": … }` |
| 4 | Au dernier produit : message `Produit préparé : la commande est prête.`, statut `PREPAREE` | retirer la commande de la file, recharger `GET /preparations` |

Une préparation est définitive (ni modifiable ni supprimable). La file ne se met pas à jour toute seule : prévoir un bouton « Actualiser » ou un rechargement périodique (non imposé par le cahier).

## 6. Gestionnaire de stock

**Permissions** : catégories, produits, fournisseurs (écriture), commandes fournisseurs, lots, mouvements, surveillance du stock.

### 6.1 Catalogue

| Action | API |
|---|---|
| Catégories : lister, créer, modifier, supprimer | `GET/POST /categories`, `PUT/DELETE /categories/{id}` |
| Produits : lister, créer, modifier, supprimer | `GET/POST /produits`, `PUT/DELETE /produits/{id}` |
| Fournisseurs : lister, créer, modifier, supprimer | `GET/POST /fournisseurs`, `PUT/DELETE /fournisseurs/{id}` |

Une suppression est refusée (409) dès que l'élément est utilisé.

### 6.2 Approvisionnement (O09 → O10)

| Étape | Action | API |
|---|---|---|
| 1 | Repérer les besoins | `GET /stock/faible` |
| 2 | Commander au fournisseur (un produit par commande) | `POST /commandes-fournisseurs` → `EN_COURS` |
| 3 | Suivre les commandes en cours | `GET /commandes-fournisseurs?statut=EN_COURS` |
| 4 | À la livraison, réceptionner le lot en le liant à la commande | `POST /lots` avec `id_cmd_fourn` → mouvement d'entrée créé, commande `LIVREE` |
| 5 | Annuler une commande non livrée | `PATCH /commandes-fournisseurs/{id}/annuler` |

Un lot peut aussi être reçu **sans** commande fournisseur (`id_cmd_fourn` absent).

### 6.3 Mouvements manuels (O11)

`GET /lots?id_produit=…&disponible=1` → choisir le lot → `POST /mouvements` (entrée ou sortie, avec motif). Historique : `GET /mouvements?origine=manuel|vente`, détail d'un lot `GET /lots/{id}`.

### 6.4 Surveillance (O12)

| Écran | API |
|---|---|
| Produits sous le seuil d'alerte | `GET /stock/faible` |
| Lots périmés ou bientôt périmés | `GET /stock/peremptions?jours=30` |

## 7. Vue d'ensemble : une vente complète entre les rôles

```
Pharmacien   : client → (ordonnance → vérifier) → commande → [valider] ──► facture ──► payer ─┐
                                                       │                                        │
Base         :                                         └─ montant + sortie de stock              │
                                                                                                 │
Préparateur  :                       file /preparations → préparer chaque produit ─► PREPAREE ───┤
                                                                                                 ▼
Pharmacien   :                                                                 remettre ──► REMISE
Administrateur :                      consulte à tout moment /commandes et /systeme/commandes
Gestionnaire :  surveille /stock/faible et /stock/peremptions, réapprovisionne
```

Ce parcours a été exécuté de bout en bout sur la base de test pour produire les exemples de [API_ENDPOINTS.md](API_ENDPOINTS.md).
