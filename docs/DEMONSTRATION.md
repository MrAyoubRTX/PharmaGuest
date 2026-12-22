# PharmaGest — Guide de démonstration

> Document interne à l'équipe : il contient des mots de passe de démonstration.
> Ne pas le publier ni l'envoyer en dehors du groupe.

Base utilisée : `pharmagest` (base de développement). Données créées le 22/12/2026, entièrement par l'API
(validations, triggers et rôles appliqués), sauf le premier administrateur, ajouté par le modèle `Personnel`
car l'API n'a pas de route pour créer le premier compte.

Tout ce qui est fictif est repérable : CIN `DM…`, e-mails `@demo.pharmagest.ma`, fournisseurs « (démo) »,
lots `DEMO-…`, numéros `DEMO-ORD-…` et `DEMO-DIP-…`.

## Démarrage

```bash
# 1. MariaDB : démarrer MySQL depuis le panneau XAMPP.

# 2. API (dossier Backend)
php artisan config:clear
php artisan serve            # http://localhost:8000

# 3. Interface (dossier frontend)
npm run dev                  # http://localhost:5173
```

## Comptes

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@demo.pharmagest.ma` | `DemoAdmin2026` |
| Gestionnaire de stock | `gestionnaire@demo.pharmagest.ma` | `DemoStock2026` |
| Pharmacien | `pharmacien@demo.pharmagest.ma` | `DemoPharma2026` |
| Préparateur | `preparateur@demo.pharmagest.ma` | `DemoPrepa2026` |

La connexion est limitée à **5 tentatives par minute** : éviter d'enchaîner trop vite les changements de compte.

## Données

**Catalogue** — 5 catégories, 8 produits.

| Produit | Type | Ordonnance | Prix de vente | Seuil | État du stock |
|---|---|---|---|---|---|
| Doliprane 1000 mg | Médicament | non | 18,90 | 20 | 194 (lot DEMO-DOL-01) |
| Efferalgan 500 mg | Médicament | non | 21,50 | 15 | 38 + **lot périmé** DEMO-EFF-01 (12) |
| Augmentin 1 g | Médicament | **oui** | 72,00 | 10 | 29, péremption dans 25 jours |
| Amoxicilline 500 mg | Médicament | **oui** | 34,50 | 10 | **7 (sous le seuil)**, péremption dans 7 jours |
| Crème hydratante visage | Parapharmacie | non | 95,00 | 5 | 18 |
| Écran solaire SPF 50+ | Parapharmacie | non | 139,00 | 5 | **3 (sous le seuil)**, réassort en cours |
| Vitamine C 1000 mg | Parapharmacie | non | 39,90 | 8 | **0**, commande en cours |
| Dentifrice dents sensibles | Parapharmacie | non | 29,50 | 6 | **3 (sous le seuil)** |

Les délais de péremption sont comptés depuis le 22/12/2026 : ils diminuent avec le temps.

**Approvisionnement** — 2 fournisseurs, 6 commandes fournisseurs : 3 livrées (avec leur lot), 2 en cours
(Écran solaire, Vitamine C), 1 annulée. 8 lots, 1 sortie manuelle (« Boîtes endommagées à la réception »).

**Patients** — 5 clients, 5 ordonnances :

| Client | Médecin | Statut |
|---|---|---|
| Fatima Zahra Alaoui | Dr Mounir Chraibi (20/12) | Acceptée, utilisée par la vente N° 17 |
| Omar Bennani | Dr Sanaa Berrada (21/12) | Acceptée, utilisée par la vente N° 18 |
| Khadija El Fassi | Dr Adil Kettani (22/12) | **À vérifier** |
| Hamza Chraibi | Dr Rachid Ouazzani (17/12) | Refusée |
| Fatima Zahra Alaoui | Dr Mounir Chraibi (22/12) | **Acceptée, libre** : pour une vente d'Augmentin en direct |

**Ventes**

| N° | Client | Statut | Facture |
|---|---|---|---|
| 17 | Fatima Zahra Alaoui | Remise | FAC-2026-000017, payée par carte (109,80 MAD, TVA 0) |
| 18 | Omar Bennani | Préparée, **prête à remettre** | FAC-2026-000018, payée en espèces (148,50 MAD dont TVA 19,00) |
| 19 | Khadija El Fassi | Validée, **1 produit sur 2 préparé** | — |
| 20 | Hamza Chraibi | Préparée | FAC-2026-000020, **à encaisser** (149,40 MAD) |
| 21 | Meryem Lahlou | **En attente** (contient la Vitamine C, sans stock) | — |
| 22 | Omar Bennani | Annulée | — |

## Scénario conseillé (environ 10 minutes)

1. **Connexion et rôles** — Se connecter avec chaque compte : le menu et la vue d'ensemble changent selon le rôle.
2. **Gestionnaire** — Vue d'ensemble : 4 produits sous le seuil, 1 lot périmé, 2 commandes en cours.
   - Alertes → « Sortir du stock » sur le lot périmé DEMO-EFF-01 (quantité préremplie).
   - Commandes fournisseurs → ouvrir la commande Vitamine C → « Réceptionner le lot » : la commande passe à « Livrée ».
   - Produits → « Nouveau produit » ; Catégories → créer ou modifier une catégorie.
3. **Pharmacien** — Ordonnances → vérifier l'ordonnance de Khadija El Fassi.
   - Commande N° 21 → « Valider » : refus « Stock insuffisant » (Vitamine C). Après la réception de l'étape 2, la validation passe ;
     sinon retirer la Vitamine C puis valider.
   - Nouvelle vente pour Fatima Zahra Alaoui avec Augmentin : rattacher l'ordonnance libre du 22/12, « Enregistrer et valider ».
4. **Préparateur** — À préparer : terminer la commande N° 19 et la nouvelle vente.
5. **Pharmacien** — Commande N° 20 : enregistrer le paiement, puis « Remettre au client ».
   Commande N° 19 : établir la facture, encaisser, remettre. Ouvrir une facture pour montrer HT / TVA / TTC.
6. **Restrictions** — En préparateur, ouvrir `/factures` → « Accès refusé ». En pharmacien, le catalogue est en lecture seule.
7. **Administrateur** — Personnel : créer un compte, le désactiver, réinitialiser un mot de passe. Système : état de la base.

## Remettre les données à zéro

Les ventes de démonstration modifient le stock. Pour rejouer la démonstration, il faut vider puis recréer les données
de `pharmagest` : opération à décider en équipe (aucune commande destructive n'est fournie ici).
