# Système de design (CSS classique)

Recommandations pour une interface de gestion de pharmacie **claire, sobre et rapide à utiliser au comptoir**. Le cahier des charges ne fixe aucune charte graphique : tout ce document est une **proposition**. Contraintes respectées : React en JavaScript, **CSS classique uniquement** (pas de Tailwind, de Bootstrap ni d'autre framework), variables CSS natives.

## 1. Principes

1. **Lisibilité avant tout** : texte de 15 px minimum, contrastes conformes WCAG AA (4,5:1 pour le texte), aucune information portée par la couleur seule (toujours un libellé).
2. **Peu de couleurs** : une couleur principale (vert pharmacie), des neutres, et quatre couleurs d'état réservées aux statuts et aux alertes.
3. **Actions évidentes** : un seul bouton principal par écran ; les actions définitives (valider, désactiver, enregistrer un mouvement) demandent une confirmation.
4. **Densité maîtrisée** : des tableaux compacts pour les listes, des formulaires aérés pour la saisie.

## 2. Palette

| Rôle | Variable | Valeur | Usage |
|---|---|---|---|
| Principale | `--c-primaire` | `#0F766E` | Boutons principaux, liens, élément actif du menu |
| Principale foncée | `--c-primaire-fonce` | `#115E59` | Survol des boutons |
| Principale claire | `--c-primaire-clair` | `#CCFBF1` | Fond de l'élément de menu actif, surlignage |
| Barre latérale | `--c-sidebar` | `#134E4A` | Fond de la sidebar (texte `#F0FDFA`) |
| Texte | `--c-texte` | `#0F172A` | Texte courant |
| Texte secondaire | `--c-texte-2` | `#475569` | Libellés, aides, métadonnées |
| Bordures | `--c-bordure` | `#E2E8F0` | Cadres, séparateurs de tableau |
| Fond de page | `--c-fond` | `#F8FAFC` | Arrière-plan de l'application |
| Surface | `--c-surface` | `#FFFFFF` | Cartes, tableaux, formulaires |
| Succès | `--c-succes` / `--c-succes-fond` | `#15803D` / `#DCFCE7` | Payée, Acceptée, Remise, Livrée, Actif |
| Avertissement | `--c-avert` / `--c-avert-fond` | `#B45309` / `#FEF3C7` | En attente, péremption proche |
| Danger | `--c-danger` / `--c-danger-fond` | `#B91C1C` / `#FEE2E2` | Refusée, stock faible, périmé, erreurs |
| Information | `--c-info` / `--c-info-fond` | `#1D4ED8` / `#DBEAFE` | Validée, En cours |
| Neutre | `--c-neutre` / `--c-neutre-fond` | `#475569` / `#F1F5F9` | Annulée, Inactif |

Chaque couleur d'état est employée **en texte foncé sur son fond clair** (contraste supérieur à 4,5:1).

## 3. Typographie et espacements

- Police : pile système (aucun téléchargement) : `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`.
- Chiffres alignés dans les tableaux et les montants : `font-variant-numeric: tabular-nums`.

| Élément | Taille | Graisse |
|---|---|---|
| Titre de page (`h1`) | 24 px | 600 |
| Titre de section / carte (`h2`) | 18 px | 600 |
| Texte courant | 15 px | 400 |
| Libellés, en-têtes de tableau | 13 px | 600, capitales légères |
| Petits textes (aides, métadonnées) | 13 px | 400 |
| Indicateur de tableau de bord | 28 px | 700 |

Espacements sur une échelle de 4 px : 4, 8, 12, 16, 24, 32, 48. Rayons : 6 px (champs, boutons), 10 px (cartes).

## 4. Fichier de variables (`src/styles/variables.css`)

```css
:root {
  --c-primaire: #0F766E;  --c-primaire-fonce: #115E59;  --c-primaire-clair: #CCFBF1;
  --c-sidebar: #134E4A;   --c-sidebar-texte: #F0FDFA;
  --c-texte: #0F172A;     --c-texte-2: #475569;
  --c-bordure: #E2E8F0;   --c-fond: #F8FAFC;            --c-surface: #FFFFFF;
  --c-succes: #15803D;    --c-succes-fond: #DCFCE7;
  --c-avert: #B45309;     --c-avert-fond: #FEF3C7;
  --c-danger: #B91C1C;    --c-danger-fond: #FEE2E2;
  --c-info: #1D4ED8;      --c-info-fond: #DBEAFE;
  --c-neutre: #475569;    --c-neutre-fond: #F1F5F9;

  --police: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  --e-1: 4px; --e-2: 8px; --e-3: 12px; --e-4: 16px; --e-5: 24px; --e-6: 32px;
  --rayon: 6px; --rayon-carte: 10px;
  --ombre: 0 1px 2px rgba(15, 23, 42, .06), 0 1px 3px rgba(15, 23, 42, .08);
  --largeur-sidebar: 240px;
}
```

## 5. Base (`src/styles/base.css`)

```css
*, *::before, *::after { box-sizing: border-box; }
html { font-size: 15px; }
body { margin: 0; font-family: var(--police); color: var(--c-texte); background: var(--c-fond); line-height: 1.5; }
h1 { font-size: 1.6rem; font-weight: 600; margin: 0 0 var(--e-5); }
h2 { font-size: 1.2rem; font-weight: 600; margin: 0 0 var(--e-4); }
a { color: var(--c-primaire); }
:focus-visible { outline: 3px solid var(--c-primaire); outline-offset: 2px; }
.nombre, td.nombre { font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
```

## 6. Mise en page et barre latérale

Structure : barre latérale fixe à gauche, en-tête en haut (nom et rôle de l'utilisateur, bouton Déconnexion), contenu principal.

```css
.app { display: grid; grid-template-columns: var(--largeur-sidebar) 1fr; min-height: 100vh; }
.sidebar { background: var(--c-sidebar); color: var(--c-sidebar-texte); padding: var(--e-4) var(--e-3); position: sticky; top: 0; height: 100vh; overflow-y: auto; }
.sidebar__logo { font-weight: 700; font-size: 1.15rem; padding: var(--e-2) var(--e-3) var(--e-5); }
.sidebar__lien { display: flex; align-items: center; gap: var(--e-3); padding: var(--e-2) var(--e-3); border-radius: var(--rayon); color: inherit; text-decoration: none; }
.sidebar__lien:hover { background: rgba(255, 255, 255, .08); }
.sidebar__lien.actif { background: var(--c-primaire-clair); color: var(--c-sidebar); font-weight: 600; }
.entete { display: flex; justify-content: space-between; align-items: center; padding: var(--e-3) var(--e-5); background: var(--c-surface); border-bottom: 1px solid var(--c-bordure); }
.contenu { padding: var(--e-5); max-width: 1400px; }
```

Le menu est construit selon le rôle ([AUTHENTICATION.md §6](AUTHENTICATION.md#pages-et-routes-react-proposées-par-rôle)). Ordre conseillé :

| Rôle | Entrées du menu |
|---|---|
| Administrateur | Tableau de bord système · Personnel · Commandes · Mon compte |
| Pharmacien | Nouvelle vente · Commandes · Clients · Ordonnances · Factures · Catalogue (lecture) · Mon compte |
| Préparateur | À préparer · Commandes · Mon compte |
| Gestionnaire | Alertes de stock · Produits · Catégories · Fournisseurs · Approvisionnement · Lots · Mouvements · Mon compte |

## 7. Composants (`src/styles/composants.css`)

### Boutons

```css
.bouton { display: inline-flex; align-items: center; gap: var(--e-2); padding: 9px 16px; border-radius: var(--rayon); border: 1px solid transparent; font: inherit; font-weight: 600; cursor: pointer; }
.bouton:disabled { opacity: .55; cursor: not-allowed; }
.bouton--primaire { background: var(--c-primaire); color: #fff; }
.bouton--primaire:hover:not(:disabled) { background: var(--c-primaire-fonce); }
.bouton--secondaire { background: var(--c-surface); color: var(--c-texte); border-color: var(--c-bordure); }
.bouton--secondaire:hover:not(:disabled) { background: var(--c-neutre-fond); }
.bouton--danger { background: var(--c-danger); color: #fff; }
.bouton--lien { background: none; color: var(--c-primaire); padding: 0; }
```

Usage : **primaire** = action principale de l'écran (Enregistrer, Valider la commande, Encaisser) ; **secondaire** = Annuler ou Retour ; **danger** = Désactiver, Supprimer, Annuler la commande.

### Champs de formulaire

```css
.formulaire { display: grid; gap: var(--e-4); max-width: 720px; }
.formulaire__ligne { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--e-4); }
.champ { display: grid; gap: var(--e-1); }
.champ__libelle { font-size: .87rem; font-weight: 600; color: var(--c-texte-2); }
.champ__libelle abbr { color: var(--c-danger); text-decoration: none; }
.champ__saisie { padding: 9px 12px; border: 1px solid var(--c-bordure); border-radius: var(--rayon); font: inherit; background: var(--c-surface); }
.champ__saisie:focus { border-color: var(--c-primaire); outline: none; box-shadow: 0 0 0 3px var(--c-primaire-clair); }
.champ__saisie[aria-invalid="true"] { border-color: var(--c-danger); }
.champ__erreur { font-size: .87rem; color: var(--c-danger); }
.champ__aide { font-size: .87rem; color: var(--c-texte-2); }
.champ__saisie[readonly] { background: var(--c-neutre-fond); color: var(--c-texte-2); }
```

Marquer les champs obligatoires d'un astérisque `*` et afficher les champs non modifiables en **lecture seule** (CIN, rôle…).

### Tableaux

```css
.tableau-cadre { background: var(--c-surface); border: 1px solid var(--c-bordure); border-radius: var(--rayon-carte); overflow-x: auto; }
.tableau { width: 100%; border-collapse: collapse; }
.tableau th { text-align: left; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; color: var(--c-texte-2); background: var(--c-neutre-fond); padding: 10px 12px; }
.tableau td { padding: 10px 12px; border-top: 1px solid var(--c-bordure); vertical-align: middle; }
.tableau tbody tr:hover { background: #F8FAFC; }
.tableau .actions { text-align: right; white-space: nowrap; }
.barre-filtres { display: flex; flex-wrap: wrap; gap: var(--e-3); align-items: end; margin-bottom: var(--e-4); }
.pagination { display: flex; justify-content: space-between; align-items: center; padding: var(--e-3) var(--e-4); color: var(--c-texte-2); }
```

Montants et quantités alignés à droite (`.nombre`) ; statuts en badges ; actions de ligne à droite.

### Cartes et tableau de bord

```css
.carte { background: var(--c-surface); border: 1px solid var(--c-bordure); border-radius: var(--rayon-carte); padding: var(--e-5); box-shadow: var(--ombre); }
.grille-cartes { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--e-4); }
.indicateur__valeur { font-size: 1.9rem; font-weight: 700; font-variant-numeric: tabular-nums; }
.indicateur__libelle { color: var(--c-texte-2); font-size: .87rem; }
```

Exemples d'indicateurs : comptes actifs et inactifs, sessions valides (`/systeme/comptes`) ; commandes du jour par statut (`/systeme/commandes`) ; nombre de produits en stock faible et de lots qui périment bientôt (gestionnaire).

### Alertes et notifications

```css
.alerte { padding: var(--e-3) var(--e-4); border-radius: var(--rayon); border-left: 4px solid; margin-bottom: var(--e-4); }
.alerte--erreur { background: var(--c-danger-fond); border-color: var(--c-danger); color: var(--c-danger); }
.alerte--succes { background: var(--c-succes-fond); border-color: var(--c-succes); color: var(--c-succes); }
.alerte--avert  { background: var(--c-avert-fond);  border-color: var(--c-avert);  color: var(--c-avert); }
.notification { position: fixed; right: var(--e-5); bottom: var(--e-5); background: var(--c-texte); color: #fff; padding: var(--e-3) var(--e-4); border-radius: var(--rayon); box-shadow: var(--ombre); }
```

Une alerte en haut du formulaire sert aux erreurs générales (422 métier, 409, 403…). Une notification brève (3 à 4 s) sert aux messages de succès (`message` de l'API).

<a id="badges-de-statut"></a>
### Badges de statut

```css
.badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .8rem; font-weight: 600; white-space: nowrap; }
.badge--succes { background: var(--c-succes-fond); color: var(--c-succes); }
.badge--avert  { background: var(--c-avert-fond);  color: var(--c-avert); }
.badge--danger { background: var(--c-danger-fond); color: var(--c-danger); }
.badge--info   { background: var(--c-info-fond);   color: var(--c-info); }
.badge--neutre { background: var(--c-neutre-fond); color: var(--c-neutre); }
.badge--primaire { background: var(--c-primaire-clair); color: var(--c-primaire-fonce); }
```

| Objet | Valeur API | Libellé | Badge |
|---|---|---|---|
| Commande | `EN_ATTENTE` | En attente | avert |
| | `VALIDEE` | Validée | info |
| | `PREPAREE` | Préparée | primaire |
| | `REMISE` | Remise | succes |
| | `ANNULEE` | Annulée | neutre |
| Facture | `EN_ATTENTE` | À payer | avert |
| | `PAYEE` | Payée | succes |
| | `ANNULEE` | Annulée | neutre |
| Ordonnance | `EN_ATTENTE` | À vérifier | avert |
| | `ACCEPTEE` | Acceptée | succes |
| | `REFUSEE` | Refusée | danger |
| Commande fournisseur | `EN_COURS` | En cours | info |
| | `LIVREE` | Livrée | succes |
| | `ANNULEE` | Annulée | neutre |
| Mouvement | `ENTREE` / `SORTIE` | Entrée / Sortie | succes / avert |
| Compte | `actif: true` / `false` | Actif / Inactif | succes / neutre |
| Produit | `ordonnance_obligatoire: true` | Sur ordonnance | danger |
| | `type_produit` | Médicament / Parapharmacie | neutre / info |
| Lot | `date_peremption` dépassée / ≤ 30 jours | Périmé / Péremption proche | danger / avert |

## 8. Responsive

| Écran | Largeur | Comportement |
|---|---|---|
| Ordinateur | ≥ 1200 px | Sidebar complète (240 px), tableaux complets, formulaires sur 2 colonnes |
| Tablette | 768 à 1199 px | Sidebar réduite aux icônes (72 px, libellé au survol ou en infobulle), formulaires sur 1 ou 2 colonnes |
| Mobile | < 768 px | Sidebar masquée, ouverte par un bouton « Menu » ; tableaux transformés en cartes ; boutons sur toute la largeur |

```css
@media (max-width: 1199px) {
  :root { --largeur-sidebar: 72px; }
  .sidebar__texte, .sidebar__logo-texte { display: none; }
}
@media (max-width: 767px) {
  .app { grid-template-columns: 1fr; }
  .sidebar { position: fixed; inset: 0 auto 0 0; width: 260px; transform: translateX(-100%); transition: transform .2s; z-index: 20; }
  .sidebar.ouverte { transform: none; }
  .sidebar .sidebar__texte { display: inline; }
  .contenu { padding: var(--e-4); }
  .formulaire .bouton { width: 100%; justify-content: center; }
  /* Tableau => cartes : chaque <td> porte data-label="Libellé" */
  .tableau thead { display: none; }
  .tableau tr { display: block; border-top: 1px solid var(--c-bordure); padding: var(--e-2) 0; }
  .tableau td { display: flex; justify-content: space-between; gap: var(--e-3); border: 0; padding: 6px 12px; }
  .tableau td::before { content: attr(data-label); font-weight: 600; color: var(--c-texte-2); }
}
```

## 9. Écrans clés : disposition conseillée

| Écran | Disposition |
|---|---|
| **Nouvelle vente** (pharmacien) | À gauche, recherche du client puis recherche des produits ; à droite, un panier fixe (lignes, quantités modifiables, total **estimé**, ordonnance, bouton « Créer la commande »). Après création : boutons « Valider », « Annuler ». |
| **Détail d'une commande** | En-tête : n°, date, badge de statut, client, ordonnance. Tableau des lignes (produit, quantité, prix unitaire, sous-total, état de préparation). Encart facture (n°, HT, TVA, TTC, statut, mode). Boutons d'action selon le statut et le rôle ([FORMS.md §23](FORMS.md#23-actions-sans-saisie-boutons-avec-confirmation)). |
| **À préparer** (préparateur) | Liste de cartes, une par commande (la plus ancienne en haut), avec la liste des produits et un gros bouton « Préparé » par produit, utilisable sur tablette. |
| **Alertes de stock** (gestionnaire) | Deux cartes côte à côte : « Stock faible » (tableau produit, seuil, stock) et « Péremptions » (sélecteur 30 / 60 / 90 jours). |
| **Tableau de bord système** (administrateur) | Grille de cartes indicateurs, puis tableau des sessions valides paginé. |
| **Connexion** | Carte centrée de 380 px : logo, e-mail, mot de passe, bouton principal pleine largeur, zone d'alerte. |

## 10. Accessibilité

- Chaque champ a un `<label>` visible. Les erreurs sont reliées au champ (`aria-invalid`, texte juste en dessous).
- Les alertes portent `role="alert"`. Les boutons d'icône seule ont un `aria-label`.
- Tout est utilisable au clavier ; le focus reste visible (`:focus-visible`).
- Les statuts ont toujours un **texte** en plus de la couleur.
