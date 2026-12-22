import http, { nettoyer } from './http';

// Catalogue : catégories, produits, fournisseurs (gestionnaire ; lecture pour le pharmacien).
export const listerCategories = () => http.get('/categories'); // non paginée
export const creerCategorie = (champs) => http.post('/categories', champs);
export const modifierCategorie = (id, champs) => http.put(`/categories/${id}`, champs);
export const supprimerCategorie = (id) => http.delete(`/categories/${id}`);

export const listerProduits = (parametres) => http.get('/produits', { params: nettoyer(parametres) });
export const lireProduit = (id) => http.get(`/produits/${id}`);
export const creerProduit = (champs) => http.post('/produits', champs);
export const modifierProduit = (id, champs) => http.put(`/produits/${id}`, champs);
export const supprimerProduit = (id) => http.delete(`/produits/${id}`);

export const listerFournisseurs = (parametres) => http.get('/fournisseurs', { params: nettoyer(parametres) });
export const creerFournisseur = (champs) => http.post('/fournisseurs', champs);
export const modifierFournisseur = (id, champs) => http.put(`/fournisseurs/${id}`, champs);
export const supprimerFournisseur = (id) => http.delete(`/fournisseurs/${id}`);
