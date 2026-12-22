import http, { nettoyer } from './http';

// Administrateur : comptes du personnel et informations du système.
export const listerPersonnel = (parametres) => http.get('/personnel', { params: nettoyer(parametres) });
export const lireMembre = (cin) => http.get(`/personnel/${encodeURIComponent(cin)}`);
export const creerMembre = (champs) => http.post('/personnel', champs);
/** Modification partielle : n'envoyer que les champs modifiés. */
export const modifierMembre = (cin, champs) => http.put(`/personnel/${encodeURIComponent(cin)}`, champs);
export const activerMembre = (cin) => http.patch(`/personnel/${encodeURIComponent(cin)}/activer`);
export const desactiverMembre = (cin) => http.patch(`/personnel/${encodeURIComponent(cin)}/desactiver`);
export const reinitialiserMotDePasse = (cin, champs) => http.put(`/personnel/${encodeURIComponent(cin)}/mot-de-passe`, champs);

export const lireSysteme = () => http.get('/systeme');
export const lireComptes = () => http.get('/systeme/comptes');
export const listerSessions = (parametres) => http.get('/systeme/sessions', { params: nettoyer(parametres) });
export const lireCommandesParStatut = () => http.get('/systeme/commandes');
