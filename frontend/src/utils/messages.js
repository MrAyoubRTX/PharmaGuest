// Messages bruts des déclencheurs SQL (sans accents) et texte affiché à la place.
// Source : docs/frontend-api/ERRORS.md §4.2 (correspondance exacte de la chaîne).
const TRADUCTIONS = {
  'Il doit rester au moins un administrateur actif': 'Impossible : il doit rester au moins un administrateur actif.',
  'I3/I4 : ordonnance non acceptee ou autre client': "L'ordonnance doit être acceptée et appartenir au client de la commande.",
  'Ordonnance perimee (plus de 3 mois)': 'Cette ordonnance a plus de 3 mois : elle est périmée.',
  'Ordonnance deja utilisee par une autre commande': 'Cette ordonnance est déjà utilisée par une autre commande.',
  'Commande validee : non modifiable': 'La commande est validée : elle ne peut plus être modifiée.',
  'Transition de statut interdite': "Action impossible dans l'état actuel de la commande.",
  'RG44 : commande sans ligne': 'Ajoutez au moins un produit avant de valider.',
  "Ordonnance obligatoire : au moins un produit de la commande l'exige":
    'Un produit de la commande exige une ordonnance : rattachez-en une.',
  'Stock insuffisant': 'Stock insuffisant pour ce produit.',
  'Remise impossible : facture payee requise': 'La facture doit être payée avant la remise.',
  'Commande cloturee': "La commande n'est plus modifiable.",
  'Ligne non modifiable': "La commande n'est plus modifiable.",
  'Preparation possible seulement pour une commande validee': 'Seule une commande validée peut être préparée.',
  'I2 : commande non validee': 'La commande doit être validée avant la facturation.',
  'I5 : produit different de la commande fournisseur': 'Le produit du lot ne correspond pas à la commande fournisseur.',
  'Commande fournisseur deja livree ou annulee': 'Cette commande fournisseur est déjà livrée ou annulée.',
};

export function traduireMessage(message) {
  return TRADUCTIONS[message] ?? message;
}
