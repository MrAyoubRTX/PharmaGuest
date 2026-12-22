import axios from 'axios';
import { traduireMessage } from '../utils/messages';

// Client HTTP unique de l'application : URL de l'API, jeton Bearer et erreurs.
// Authentification Sanctum par jeton (pas de cookie) : voir docs/frontend-api/AUTHENTICATION.md.

const CLE_JETON = 'pharmagest_jeton';
const COMPTE_DESACTIVE = 'Ce compte est désactivé. Contactez un administrateur.';

// sessionStorage : le jeton disparaît à la fermeture de l'onglet (poste de comptoir partagé).
export const jeton = {
  lire: () => sessionStorage.getItem(CLE_JETON),
  ecrire: (valeur) => sessionStorage.setItem(CLE_JETON, valeur),
  effacer: () => sessionStorage.removeItem(CLE_JETON),
};

/** Erreur de l'API : code HTTP, message français et erreurs de champs (422). */
export class ApiError extends Error {
  constructor(status, message, erreurs = null) {
    super(message);
    this.status = status;
    this.erreurs = erreurs; // { champ: ['message', …] } ou null
  }
}

// Fonction appelée quand la session n'est plus valable (branchée par le contexte d'authentification).
let surSessionPerdue = () => {};
export function quandSessionPerdue(fonction) {
  surSessionPerdue = fonction;
}

const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
  timeout: 20000,
});

http.interceptors.request.use((config) => {
  const valeur = jeton.lire();
  if (valeur) config.headers.Authorization = `Bearer ${valeur}`;
  return config;
});

http.interceptors.response.use(
  (reponse) => reponse.data, // { message, data, meta? }
  (erreur) => {
    if (!erreur.response) {
      return Promise.reject(new ApiError(0, 'Serveur injoignable. Vérifiez que l’API est démarrée et votre connexion.'));
    }

    const { status, data } = erreur.response;
    const brut = data?.message;
    // Un message 500 n'est jamais affiché tel quel (il peut contenir du SQL en mode debug).
    const message = status >= 500 || !brut ? 'Erreur du serveur. Réessayez dans un instant.' : traduireMessage(brut);

    const estConnexion = erreur.config?.url === '/auth/login';
    const sessionPerdue = !estConnexion && (status === 401 || (status === 403 && brut === COMPTE_DESACTIVE));
    if (sessionPerdue) {
      jeton.effacer();
      surSessionPerdue(status === 401 ? 'Votre session a expiré. Reconnectez-vous.' : brut);
    }

    return Promise.reject(new ApiError(status, message, data?.errors ?? null));
  },
);

/** Retire les clés vides des paramètres de liste (filtres non renseignés). */
export function nettoyer(parametres = {}) {
  return Object.fromEntries(Object.entries(parametres).filter(([, v]) => v !== '' && v !== null && v !== undefined));
}

export default http;
