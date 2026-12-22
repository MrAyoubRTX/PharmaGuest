# Guide d'intégration React

Le guide vise un frontend **React + JavaScript (sans TypeScript) + CSS classique**, appelant l'API avec `fetch`. Les extraits sont des modèles à recopier : aucun projet React n'est créé ici. Les seules bibliothèques supposées sont `react`, `react-dom` et `react-router-dom` (v6 ou plus) ; le projet peut être créé avec Vite (`npm create vite@latest frontend -- --template react`).

## 1. Configuration

`frontend/.env` (Vite) :

```
VITE_API_URL=http://localhost:8000/api/v1
```

Démarrer le backend avec `php artisan serve` (port 8000, d'après `APP_URL`) et le frontend avec `npm run dev` (port 5173). Le CORS du backend autorise toutes les origines ([AUTHENTICATION.md §5](AUTHENTICATION.md#5-cors-et-appels-depuis-react)).

Arborescence proposée :

```
src/
  api/client.js          appel fetch unique (jeton, JSON, erreurs)
  api/endpoints.js       fonctions par ressource (facultatif)
  auth/AuthContext.jsx   utilisateur connecté, login, logout
  auth/RequireRole.jsx   protection des routes
  hooks/useListe.js      listes paginées + filtres
  components/            Bouton, Champ, Tableau, Pagination, Badge, Alerte…
  pages/                 une page par écran (voir AUTHENTICATION.md §6)
  utils/format.js        montants, dates, libellés des statuts
  styles/                variables.css, base.css, composants.css (voir DESIGN_SYSTEM.md)
```

## 2. Le client API (`src/api/client.js`)

Un seul point d'entrée pour toutes les requêtes. Il ajoute le jeton, transforme la réponse en objet et lève une erreur structurée.

```js
const BASE = import.meta.env.VITE_API_URL;
const CLE_JETON = 'pharmagest_jeton';

export const jeton = {
  lire: () => sessionStorage.getItem(CLE_JETON),
  ecrire: (t) => sessionStorage.setItem(CLE_JETON, t),
  effacer: () => sessionStorage.removeItem(CLE_JETON),
};

/** Erreur renvoyée par l'API : status, message (français) et errors (422 de validation). */
export class ApiError extends Error {
  constructor(status, message, errors = null) {
    super(message);
    this.status = status;
    this.errors = errors; // { champ: ["message", ...] } ou null
  }
}

// Appelé quand la session n'est plus valable (branché par AuthContext).
let surSessionPerdue = () => {};
export const onSessionPerdue = (fn) => { surSessionPerdue = fn; };

export async function api(chemin, { method = 'GET', body, query } = {}) {
  const url = new URL(BASE + chemin);
  Object.entries(query ?? {}).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
  });

  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  const t = jeton.lire();
  if (t) headers.Authorization = `Bearer ${t}`;

  let reponse;
  try {
    reponse = await fetch(url, { method, headers, body: body !== undefined ? JSON.stringify(body) : undefined });
  } catch {
    throw new ApiError(0, 'Serveur injoignable. Vérifiez votre connexion.');
  }

  const json = await reponse.json().catch(() => null);

  if (reponse.ok) return json; // { message, data, meta? }

  const message = reponse.status >= 500 || !json?.message
    ? 'Erreur du serveur, réessayez.'      // ne jamais afficher un message 500 brut
    : json.message;

  // Session expirée, révoquée ou compte désactivé : on déconnecte.
  const sessionPerdue =
    (reponse.status === 401 && chemin !== '/auth/login') ||
    (reponse.status === 403 && message === 'Ce compte est désactivé. Contactez un administrateur.' && chemin !== '/auth/login');
  if (sessionPerdue) {
    jeton.effacer();
    surSessionPerdue(message);
  }

  throw new ApiError(reponse.status, message, json?.errors ?? null);
}
```

Exemples d'utilisation :

```js
const { data: produits, meta } = await api('/produits', { query: { q: 'doli', page: 1 } });
const { data: client } = await api('/clients', { method: 'POST', body: { nom_client: 'Alaoui', prenom_client: 'Fatima Zahra' } });
await api(`/commandes/${id}/valider`, { method: 'PATCH' });
```

## 3. Connexion, déconnexion et session (`src/auth/AuthContext.jsx`)

```jsx
import { createContext, useContext, useEffect, useState } from 'react';
import { api, jeton, onSessionPerdue } from '../api/client';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [utilisateur, setUtilisateur] = useState(null); // objet "personnel" de l'API
  const [chargement, setChargement] = useState(true);   // restauration en cours
  const [messageSession, setMessageSession] = useState('');

  // Restaurer la session au chargement de l'application.
  useEffect(() => {
    onSessionPerdue((message) => { setUtilisateur(null); setMessageSession(message); });
    if (!jeton.lire()) { setChargement(false); return; }
    api('/auth/me')
      .then(({ data }) => setUtilisateur(data))
      .catch(() => jeton.effacer())
      .finally(() => setChargement(false));
  }, []);

  async function connecter(email_personnel, mot_de_passe) {
    const { data } = await api('/auth/login', { method: 'POST', body: { email_personnel, mot_de_passe } });
    jeton.ecrire(data.token);
    setMessageSession('');
    setUtilisateur(data.personnel);
    return data.personnel;
  }

  async function deconnecter() {
    try { await api('/auth/logout', { method: 'POST' }); } catch { /* déjà invalide : sans importance */ }
    jeton.effacer();
    setUtilisateur(null);
  }

  return (
    <AuthContext.Provider value={{ utilisateur, setUtilisateur, chargement, messageSession, connecter, deconnecter }}>
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);
```

Dans la page de connexion, intercepter `ApiError` : `status === 422` → `err.errors` sous les champs ; 401, 403 ou 429 → `err.message` dans une alerte. Après le succès, rediriger selon `personnel.role` ([AUTHENTICATION.md §6](AUTHENTICATION.md#pages-et-routes-react-proposées-par-rôle)).

Après `PUT /mon-compte`, appeler `setUtilisateur(data)` pour mettre à jour l'en-tête.

## 4. Routes protégées par rôle

```jsx
// src/auth/RequireRole.jsx
import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from './AuthContext';

export default function RequireRole({ roles }) {
  const { utilisateur, chargement } = useAuth();
  const location = useLocation();
  if (chargement) return <p className="chargement">Chargement…</p>;
  if (!utilisateur) return <Navigate to="/connexion" replace state={{ depuis: location }} />;
  if (roles && !roles.includes(utilisateur.role)) return <Navigate to="/acces-refuse" replace />;
  return <Outlet />;
}
```

```jsx
// src/App.jsx (extrait)
<Routes>
  <Route path="/connexion" element={<Connexion />} />
  <Route element={<RequireRole />}>                          {/* tout membre connecté */}
    <Route path="/mon-compte" element={<MonCompte />} />
    <Route element={<RequireRole roles={['ADMINISTRATEUR']} />}>
      <Route path="/personnel" element={<ListePersonnel />} />
      <Route path="/systeme" element={<Systeme />} />
    </Route>
    <Route element={<RequireRole roles={['ADMINISTRATEUR', 'PHARMACIEN', 'PREPARATEUR']} />}>
      <Route path="/commandes" element={<ListeCommandes />} />
      <Route path="/commandes/:id" element={<DetailCommande />} />
    </Route>
    <Route element={<RequireRole roles={['PHARMACIEN']} />}>
      <Route path="/ventes/nouvelle" element={<NouvelleVente />} />
      <Route path="/clients" element={<ListeClients />} />
    </Route>
    <Route element={<RequireRole roles={['GESTIONNAIRE', 'PHARMACIEN']} />}>
      <Route path="/catalogue/produits" element={<ListeProduits />} />
    </Route>
    <Route element={<RequireRole roles={['PREPARATEUR']} />}>
      <Route path="/preparations" element={<FilePreparations />} />
    </Route>
    {/* … gestionnaire : stock, lots, mouvements, approvisionnement */}
  </Route>
</Routes>
```

Les **menus** de la barre latérale se construisent avec la même liste de rôles : une entrée n'apparaît que si `roles.includes(utilisateur.role)`. Les **boutons d'écriture** du catalogue (Créer, Modifier, Supprimer) ne s'affichent que pour `GESTIONNAIRE`, puisque le pharmacien n'a que la lecture.

Cette protection n'est qu'un confort d'interface : la vraie sécurité reste côté serveur (403).

## 5. Réponses, erreurs et formulaires

Modèle de formulaire avec les erreurs du serveur :

```jsx
import { useState } from 'react';
import { api, ApiError } from '../api/client';

export function FormulaireClient({ onCree }) {
  const [valeurs, setValeurs] = useState({ nom_client: '', prenom_client: '', tel_client: '', email_client: '', adresse_client: '' });
  const [erreurs, setErreurs] = useState({});     // { champ: "message" }
  const [alerte, setAlerte] = useState('');       // message général (422 métier, 409…)
  const [envoi, setEnvoi] = useState(false);

  const changer = (e) => setValeurs({ ...valeurs, [e.target.name]: e.target.value });

  async function soumettre(e) {
    e.preventDefault();
    setEnvoi(true); setErreurs({}); setAlerte('');
    try {
      const { data, message } = await api('/clients', { method: 'POST', body: valeurs });
      onCree?.(data, message);
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        // 422 de validation : premier message de chaque champ
        setErreurs(Object.fromEntries(Object.entries(err.errors).map(([c, m]) => [c, m[0]])));
      } else {
        setAlerte(err.message);
      }
    } finally {
      setEnvoi(false);
    }
  }

  return (
    <form onSubmit={soumettre} noValidate className="formulaire">
      {alerte && <div className="alerte alerte--erreur" role="alert">{alerte}</div>}
      <label className="champ">
        <span className="champ__libelle">Nom <abbr title="obligatoire">*</abbr></span>
        <input name="nom_client" value={valeurs.nom_client} onChange={changer} maxLength={50} required
               aria-invalid={!!erreurs.nom_client} className="champ__saisie" />
        {erreurs.nom_client && <span className="champ__erreur">{erreurs.nom_client}</span>}
      </label>
      {/* … autres champs sur le même modèle */}
      <button className="bouton bouton--primaire" disabled={envoi}>{envoi ? 'Enregistrement…' : 'Enregistrer'}</button>
    </form>
  );
}
```

Règles :

- **Chaîne vide** : pour un champ facultatif, envoyer `null` ou supprimer la clé (`""` devient `null` côté serveur, ce qui revient au même).
- **Modification** : comparer avec les valeurs initiales et n'envoyer que les champs modifiés. Indispensable pour « Mon compte » et « Personnel », où les autres champs sont interdits.
- **Lignes de vente** : l'erreur `lignes.2.qte_vendue` correspond à la 3ᵉ ligne du tableau `lignes`.
- **Messages des déclencheurs** (sans accents) : passer `err.message` par une table de correspondance ([ERRORS.md §4.2](ERRORS.md#42-messages-des-déclencheurs-sql-renvoyés-tels-quels-sans-accents)).
- **Succès** : afficher `message` dans une notification brève (« Client enregistré. ») et mettre à jour la liste avec `data`.

## 6. États de chargement

Pour chaque écran, prévoir quatre états : **chargement** (squelette ou « Chargement… »), **erreur** (alerte avec bouton « Réessayer »), **vide** (« Aucun résultat ») et **données**. Pendant une action (valider, payer…), désactiver le bouton concerné et y afficher « … en cours ».

## 7. Pagination, filtres et recherche <a id="pagination"></a>

Les listes paginées renvoient :

```json
"meta": { "page": 1, "par_page": 15, "total": 42, "derniere_page": 3 }
```

Paramètres : `page` (défaut 1) et `par_page` (1 à 100, défaut 15). Les listes **non paginées** sont `GET /categories`, `GET /stock/faible` et `GET /stock/peremptions` : pas de `meta`.

```js
// src/hooks/useListe.js
import { useEffect, useState } from 'react';
import { api } from '../api/client';

export function useListe(chemin, filtresInitiaux = {}) {
  const [filtres, setFiltres] = useState({ page: 1, par_page: 15, ...filtresInitiaux });
  const [etat, setEtat] = useState({ chargement: true, erreur: '', donnees: [], meta: null });

  useEffect(() => {
    let actif = true;
    setEtat((e) => ({ ...e, chargement: true, erreur: '' }));
    api(chemin, { query: filtres })
      .then(({ data, meta }) => actif && setEtat({ chargement: false, erreur: '', donnees: data, meta: meta ?? null }))
      .catch((err) => actif && setEtat({ chargement: false, erreur: err.message, donnees: [], meta: null }));
    return () => { actif = false; }; // ignore une réponse arrivée après un nouveau filtre
  }, [chemin, JSON.stringify(filtres)]);

  // Changer un filtre revient à la page 1.
  const filtrer = (f) => setFiltres((ancien) => ({ ...ancien, ...f, page: f.page ?? 1 }));
  return { ...etat, filtres, filtrer };
}
```

```jsx
const { donnees, meta, chargement, erreur, filtres, filtrer } = useListe('/produits');
// Recherche avec un délai, pour ne pas appeler l'API à chaque frappe :
useEffect(() => { const t = setTimeout(() => filtrer({ q: saisie }), 300); return () => clearTimeout(t); }, [saisie]);
// Pagination :
<Pagination page={meta?.page} derniere={meta?.derniere_page} onPage={(p) => filtrer({ page: p })} />
```

Filtres disponibles par liste : [FORMS.md §24](FORMS.md#24-formulaires-de-filtre-et-de-recherche-listes). Il n'y a **pas de tri au choix** : l'ordre est imposé par le serveur.

## 8. Listes déroulantes alimentées par l'API

| Liste | Source | Méthode conseillée |
|---|---|---|
| Catégories | `GET /categories` (non paginée, en cache côté serveur) | Charger une fois, garder en mémoire, recharger après création ou modification |
| Fournisseurs | `GET /fournisseurs?par_page=100` | `select` simple ; au-delà de 100, passer à une recherche `q` |
| Produits | `GET /produits?q=…&par_page=10` | Champ de recherche avec suggestions (autocomplétion) |
| Clients | `GET /clients?q=…&par_page=10` | Autocomplétion + bouton « Nouveau client » |
| Ordonnances d'un client | `GET /ordonnances?id_client={id}&statut=ACCEPTEE` | Recharger quand le client change ; masquer celles de plus de 3 mois (`date_ordonnance`) |
| Commandes fournisseurs ouvertes d'un produit | `GET /commandes-fournisseurs?statut=EN_COURS&id_produit={id}` | Recharger quand le produit change (formulaire lot) |
| Lots disponibles d'un produit | `GET /lots?id_produit={id}&disponible=1` | Afficher `numero_lot — péremption — qté` |
| Rôles, types, modes de paiement… | valeurs fixes | Constantes dans le code ([FORMS.md](FORMS.md#conventions-communes)) |

```jsx
function SelectCategorie({ value, onChange }) {
  const [options, setOptions] = useState([]);
  useEffect(() => { api('/categories').then(({ data }) => setOptions(data)); }, []);
  return (
    <select value={value ?? ''} onChange={(e) => onChange(e.target.value ? Number(e.target.value) : null)} className="champ__saisie">
      <option value="">— Choisir —</option>
      {options.map((c) => <option key={c.id_categorie} value={c.id_categorie}>{c.libelle}</option>)}
    </select>
  );
}
```

Les identifiants sont des **nombres** côté API : convertir la valeur du `select` (`Number(...)`). Le CIN est une chaîne.

## 9. Formatage des données reçues

| Donnée | Format reçu | Affichage conseillé |
|---|---|---|
| Montants (`prix_*`, `montant_*`, `tva`) | chaîne `"217.90"` | `new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD' }).format(Number(v))`. La devise n'est pas précisée par le cahier : le dirham marocain est une hypothèse |
| Quantités, seuils | entier | tel quel |
| Dates seules (`date_naissance`, `date_peremption`…) | `"2027-12-22"` | `new Date(v + 'T00:00:00').toLocaleDateString('fr-FR')` (sans décalage horaire) |
| Date et heure (`date_commande`, `date_mouvement`, `date_preparation`, `expires_at`…) | ISO 8601 **UTC** `"2026-12-22T18:46:54+00:00"` | `new Date(v).toLocaleString('fr-FR', { timeZone: 'Africa/Casablanca' })` |
| Booléens (`actif`, `ordonnance_obligatoire`) | `true` / `false` | badge ou icône |
| Statuts (ENUM) | `"EN_ATTENTE"`… | libellé et couleur ([DESIGN_SYSTEM.md](DESIGN_SYSTEM.md#badges-de-statut)) |

```js
// src/utils/format.js
export const LIBELLES_STATUT = {
  EN_ATTENTE: 'En attente', VALIDEE: 'Validée', PREPAREE: 'Préparée', REMISE: 'Remise', ANNULEE: 'Annulée',
  ACCEPTEE: 'Acceptée', REFUSEE: 'Refusée', PAYEE: 'Payée', EN_COURS: 'En cours', LIVREE: 'Livrée',
  ENTREE: 'Entrée', SORTIE: 'Sortie',
};
export const LIBELLES_ROLE = {
  ADMINISTRATEUR: 'Administrateur', PHARMACIEN: 'Pharmacien', PREPARATEUR: 'Préparateur', GESTIONNAIRE: 'Gestionnaire de stock',
};
export const montant = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD' }).format(Number(v ?? 0));
export const dateHeure = (v) => (v ? new Date(v).toLocaleString('fr-FR', { timeZone: 'Africa/Casablanca' }) : '—');
export const date = (v) => (v ? new Date(`${v}T00:00:00`).toLocaleDateString('fr-FR') : '—');
```

## 10. Points d'attention propres à PharmaGest

1. **Total d'une vente en attente** : `montant_commande` vaut `"0.00"` jusqu'à la validation. Afficher un total calculé côté React (`qte_vendue × prix_unitaire` des `lignes`) avec la mention « estimé ».
2. **Après une action sur une commande**, utiliser la commande renvoyée dans `data` : elle reflète les changements faits par la base (statut, montant, date de remise). Les réponses des lignes et des préparations ne contiennent que `lignes` (et `preparations`) : recharger `GET /commandes/{id}` pour afficher le client, l'ordonnance et la facture.
3. **Stock** : le pharmacien n'y a pas accès. Un `Stock insuffisant` à la validation est le seul signal : l'afficher clairement et proposer de modifier les quantités.
4. **Préparation** : la file `GET /preparations` ne se rafraîchit pas seule ; prévoir un bouton « Actualiser ».
5. **Fuseau horaire** : le serveur est en UTC (`/systeme` → `fuseau_horaire: "UTC"`). Le filtre `date` des commandes et le « aujourd'hui » de `/systeme/commandes` sont des dates UTC.
6. **Expiration** : 8 heures après la connexion, la prochaine requête renvoie 401. On peut prévenir l'utilisateur avant, grâce à `expires_at` reçu au login (non renvoyé par `/auth/me` : le conserver dans `sessionStorage`).
