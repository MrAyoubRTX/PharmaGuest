// Mise en forme des valeurs renvoyées par l'API (dates ISO, montants en chaînes).

const formatMontant = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatEntier = new Intl.NumberFormat('fr-FR');
const formatDate = new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
const formatDateHeure = new Intl.DateTimeFormat('fr-FR', {
  day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
});

/** "1520.00" => "1 520,00 MAD" (devise supposée : dirham, voir README M10). */
export function montant(valeur) {
  if (valeur === null || valeur === undefined || valeur === '') return '—';
  return `${formatMontant.format(Number(valeur))} MAD`;
}

export function entier(valeur) {
  if (valeur === null || valeur === undefined) return '—';
  return formatEntier.format(valeur);
}

/** "2026-12-22" (date seule) => "22/12/2026", sans décalage de fuseau. */
export function date(valeur) {
  if (!valeur) return '—';
  if (/^\d{4}-\d{2}-\d{2}$/.test(valeur)) {
    const [a, m, j] = valeur.split('-');
    return `${j}/${m}/${a}`;
  }
  return formatDate.format(new Date(valeur));
}

/** "2026-12-22T18:46:53+00:00" => "22/12/2026 19:46" (heure locale du poste). */
export function dateHeure(valeur) {
  if (!valeur) return '—';
  return formatDateHeure.format(new Date(valeur));
}

/** Date du jour au format AAAA-MM-JJ (UTC, comme le serveur). */
export function aujourdhui() {
  return new Date().toISOString().slice(0, 10);
}

/** Nombre de jours entre aujourd'hui (UTC) et une date AAAA-MM-JJ (négatif si passée). */
export function joursAvant(valeur) {
  if (!valeur) return null;
  const cible = Date.parse(`${valeur}T00:00:00Z`);
  const jour = Date.parse(`${aujourdhui()}T00:00:00Z`);
  return Math.round((cible - jour) / 86400000);
}

export function nomComplet(personne) {
  if (!personne) return '—';
  const prenom = personne.prenom_personnel ?? personne.prenom_client ?? '';
  const nom = personne.nom_personnel ?? personne.nom_client ?? '';
  return `${prenom} ${nom}`.trim() || '—';
}

export function initiales(personne) {
  const prenom = personne?.prenom_personnel ?? '';
  const nom = personne?.nom_personnel ?? '';
  return `${prenom.charAt(0)}${nom.charAt(0)}`.toUpperCase() || '?';
}

/** Valeur affichée pour un champ facultatif vide. */
export function ouTiret(valeur) {
  return valeur === null || valeur === undefined || valeur === '' ? '—' : valeur;
}

/** Motif d'un mouvement : les motifs écrits par les triggers SQL sont sans accents. */
const MOTIFS_SQL = { 'Reception du lot': 'Réception du lot' };
export function motif(valeur) {
  return MOTIFS_SQL[valeur] ?? valeur;
}

/** Date d'il y a 3 mois calendaires (AAAA-MM-JJ), comme CURRENT_DATE - INTERVAL 3 MONTH en SQL. */
export function ilYaTroisMois() {
  const d = new Date(`${aujourdhui()}T00:00:00Z`);
  const annee = d.getUTCFullYear();
  const mois = d.getUTCMonth() - 3;
  const dernierJour = new Date(Date.UTC(annee, mois + 1, 0)).getUTCDate();
  return new Date(Date.UTC(annee, mois, Math.min(d.getUTCDate(), dernierJour))).toISOString().slice(0, 10);
}
