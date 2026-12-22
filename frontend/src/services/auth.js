import http from './http';

// Authentification et compte du membre connecté (tous les rôles).
export const connexion = (email_personnel, mot_de_passe) => http.post('/auth/login', { email_personnel, mot_de_passe });
export const deconnexion = () => http.post('/auth/logout');
export const moi = () => http.get('/auth/me');

/** N'envoyer que les champs modifiés (email, téléphone, adresse, date de naissance). */
export const modifierMonCompte = (champs) => http.put('/mon-compte', champs);
export const changerMotDePasse = (champs) => http.put('/mon-compte/mot-de-passe', champs);
