// Libellés français et couleurs des valeurs codées de l'API.
// Le ton (« ton ») correspond aux classes .badge-<ton> de components.css.

export const ROLES = {
  ADMINISTRATEUR: 'Administrateur',
  PHARMACIEN: 'Pharmacien',
  PREPARATEUR: 'Préparateur',
  GESTIONNAIRE: 'Gestionnaire de stock',
};

export const CHAMP_ROLE = {
  ADMINISTRATEUR: { cle: 'date_nomination', libelle: 'Date de nomination', type: 'date' },
  PHARMACIEN: { cle: 'numero_inscription_ordre', libelle: "N° d'inscription à l'Ordre", type: 'text', max: 30 },
  PREPARATEUR: { cle: 'numero_diplome', libelle: 'N° de diplôme', type: 'text', max: 30 },
  GESTIONNAIRE: { cle: 'depot_affecte', libelle: 'Dépôt affecté', type: 'text', max: 50 },
};

export const TYPES_PRODUIT = {
  MEDICAMENT: 'Médicament',
  PARAPHARMACIE: 'Parapharmacie',
};

export const STATUTS_COMMANDE = {
  EN_ATTENTE: { libelle: 'En attente', ton: 'info' },
  VALIDEE: { libelle: 'Validée', ton: 'primaire' },
  PREPAREE: { libelle: 'Préparée', ton: 'alerte' },
  REMISE: { libelle: 'Remise', ton: 'succes' },
  ANNULEE: { libelle: 'Annulée', ton: 'neutre' },
};

export const STATUTS_COMMANDE_FOURNISSEUR = {
  EN_COURS: { libelle: 'En cours', ton: 'info' },
  LIVREE: { libelle: 'Livrée', ton: 'succes' },
  ANNULEE: { libelle: 'Annulée', ton: 'neutre' },
};

export const STATUTS_ORDONNANCE = {
  EN_ATTENTE: { libelle: 'À vérifier', ton: 'alerte' },
  ACCEPTEE: { libelle: 'Acceptée', ton: 'succes' },
  REFUSEE: { libelle: 'Refusée', ton: 'danger' },
};

export const STATUTS_FACTURE = {
  EN_ATTENTE: { libelle: 'À payer', ton: 'alerte' },
  PAYEE: { libelle: 'Payée', ton: 'succes' },
  ANNULEE: { libelle: 'Annulée', ton: 'neutre' },
};

export const MODES_PAIEMENT = {
  ESPECES: 'Espèces',
  CARTE: 'Carte',
  CHEQUE: 'Chèque',
};

export const TYPES_MOUVEMENT = {
  ENTREE: { libelle: 'Entrée', ton: 'succes' },
  SORTIE: { libelle: 'Sortie', ton: 'danger' },
};

/** Transforme un dictionnaire de statuts en options de liste déroulante. */
export function options(dictionnaire) {
  return Object.entries(dictionnaire).map(([valeur, v]) => ({ valeur, libelle: typeof v === 'string' ? v : v.libelle }));
}
