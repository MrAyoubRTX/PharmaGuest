import http, { nettoyer } from './http';

// Comptoir : clients, ordonnances, commandes, préparations et factures.
export const listerClients = (parametres) => http.get('/clients', { params: nettoyer(parametres) });
export const lireClient = (id) => http.get(`/clients/${id}`);
export const creerClient = (champs) => http.post('/clients', champs);
export const modifierClient = (id, champs) => http.put(`/clients/${id}`, champs);

export const listerOrdonnances = (parametres) => http.get('/ordonnances', { params: nettoyer(parametres) });
export const creerOrdonnance = (champs) => http.post('/ordonnances', champs);
export const verifierOrdonnance = (id, statut_ordonnance) => http.patch(`/ordonnances/${id}/verifier`, { statut_ordonnance });

export const listerCommandes = (parametres) => http.get('/commandes', { params: nettoyer(parametres) });
export const lireCommande = (id) => http.get(`/commandes/${id}`);
export const creerCommande = (champs) => http.post('/commandes', champs);
/** La clé id_ordonnance doit être présente, même à null (détacher). */
export const changerOrdonnanceCommande = (id, id_ordonnance) => http.patch(`/commandes/${id}/ordonnance`, { id_ordonnance });
export const validerCommande = (id) => http.patch(`/commandes/${id}/valider`);
export const annulerCommande = (id) => http.patch(`/commandes/${id}/annuler`);
export const remettreCommande = (id) => http.patch(`/commandes/${id}/remettre`);

export const ajouterLigne = (id, champs) => http.post(`/commandes/${id}/lignes`, champs);
export const modifierLigne = (id, idProduit, qte_vendue) => http.put(`/commandes/${id}/lignes/${idProduit}`, { qte_vendue });
export const retirerLigne = (id, idProduit) => http.delete(`/commandes/${id}/lignes/${idProduit}`);

export const listerPreparations = (parametres) => http.get('/preparations', { params: nettoyer(parametres) });
export const preparerProduit = (id, id_produit) => http.post(`/commandes/${id}/preparations`, { id_produit });

export const listerFactures = (parametres) => http.get('/factures', { params: nettoyer(parametres) });
export const lireFacture = (id) => http.get(`/factures/${id}`);
export const etablirFacture = (id_commande) => http.post('/factures', { id_commande });
export const payerFacture = (id, mode_paiement) => http.patch(`/factures/${id}/payer`, { mode_paiement });
