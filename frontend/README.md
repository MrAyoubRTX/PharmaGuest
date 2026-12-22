# PharmaGest — Frontend

Interface web de PharmaGest : React 19, Vite, React Router, Axios, CSS simple (aucun framework CSS).
Elle consomme uniquement l'API Laravel (`Backend/`), documentée dans `docs/frontend-api/`.

## Démarrage

```bash
# 1. API (dans Backend/)
php artisan serve            # http://localhost:8000

# 2. Frontend (dans frontend/)
npm install
cp .env.example .env         # VITE_API_URL=http://localhost:8000/api/v1
npm run dev                  # http://localhost:5173
```

Build de production : `npm run build` (sortie dans `dist/`), puis `npm run preview` pour le vérifier.

## Organisation

| Dossier | Contenu |
|---|---|
| `src/services/` | Accès à l'API. `http.js` : instance Axios unique (jeton Bearer, erreurs traduites, session expirée). Un fichier par domaine : `auth`, `personnel`, `catalogue`, `stock`, `ventes`. |
| `src/context/` | Session (`AuthContext`) et notifications (`NotificationContext`). |
| `src/hooks/` | `useDonnees` (chargement), `useListe` (liste paginée + filtres), `useFormulaire` (erreurs 422 par champ), `useDiffere`. |
| `src/routes/` | `AppRoutes` (routes et rôles), `RequireRole` (garde), `navigation.js` (menu par rôle). |
| `src/layouts/` | `AppLayout` : menu latéral, en-tête, contenu. |
| `src/components/` | Éléments réutilisables : champs, modale, confirmation, états, badges, pagination, recherche produit/client. |
| `src/pages/` | Une page par écran, rangées par module : `catalogue`, `stock`, `ventes`, `admin`. |
| `src/styles/` | `variables.css` (couleurs, espacements), `base`, `layout`, `components`, `pages`. |
| `src/utils/` | Formats (montants en MAD, dates), libellés des statuts, traduction des messages SQL. |

## Session et rôles

- Le jeton Sanctum est gardé en `sessionStorage` (durée 8 h, pas de renouvellement) : la session se ferme avec l'onglet.
- Un `401` ou un compte désactivé ramène à la connexion avec un message.
- Le menu et les routes suivent la matrice d'accès de l'API. Le contrôle réel reste côté serveur.

| Rôle | Écrans |
|---|---|
| Administrateur | Vue d'ensemble, Commandes (lecture), Personnel, Système |
| Pharmacien | Nouvelle vente, Commandes, Factures, Clients, Ordonnances, Catalogue (lecture) |
| Préparateur | À préparer, Commandes (lecture) |
| Gestionnaire | Alertes de stock, Lots, Mouvements, Commandes fournisseurs, Catalogue |

## Démonstration (soutenance)

Ordre de démarrage, dans trois terminaux :

```bash
# 1. MariaDB (XAMPP) : démarrer MySQL depuis le panneau XAMPP.

# 2. API Laravel
cd Backend
php artisan config:clear
php artisan serve                 # http://localhost:8000

# 3. Frontend
cd frontend
npm install                       # première fois seulement
npm run dev                       # http://localhost:5173
```

Points d'attention :

- Comptes, données et scénario de démonstration : voir `docs/DEMONSTRATION.md` (document interne, contient les mots de passe de démonstration).
- L'API n'a pas de route pour créer le premier administrateur : sur une base vide, il doit être ajouté une fois en base. Les autres comptes se créent ensuite depuis l'écran Personnel.
- La connexion est limitée à 5 tentatives par minute (réponse 429).

Parcours de démonstration conseillé :

1. **Gestionnaire** : catégories → produits → fournisseur → commande fournisseur → réception du lot (la commande passe à « Livrée ») → alertes de stock et péremptions → mouvement manuel.
2. **Pharmacien** : nouveau client → ordonnance acceptée → nouvelle vente (« Enregistrer et valider »).
3. **Préparateur** : file « À préparer » → « Marquer préparé » sur chaque produit.
4. **Pharmacien** : établir la facture → enregistrer le paiement → remettre au client.
5. **Restrictions** : un préparateur qui ouvre `/factures` arrive sur « Accès refusé » ; le menu ne montre que les écrans du rôle.
