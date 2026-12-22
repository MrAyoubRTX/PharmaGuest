import http, { nettoyer } from './http';

// Gestionnaire : approvisionnement, lots, mouvements et surveillance du stock.
export const listerCommandesFournisseurs = (parametres) => http.get('/commandes-fournisseurs', { params: nettoyer(parametres) });
export const lireCommandeFournisseur = (id) => http.get(`/commandes-fournisseurs/${id}`);
export const creerCommandeFournisseur = (champs) => http.post('/commandes-fournisseurs', champs);
export const annulerCommandeFournisseur = (id) => http.patch(`/commandes-fournisseurs/${id}/annuler`);

export const listerLots = (parametres) => http.get('/lots', { params: nettoyer(parametres) });
export const lireLot = (id) => http.get(`/lots/${id}`);
export const receptionnerLot = (champs) => http.post('/lots', champs);

export const listerMouvements = (parametres) => http.get('/mouvements', { params: nettoyer(parametres) });
export const creerMouvement = (champs) => http.post('/mouvements', champs);

export const listerStockFaible = () => http.get('/stock/faible'); // non paginée
export const listerPeremptions = (jours) => http.get('/stock/peremptions', { params: { jours } }); // non paginée
