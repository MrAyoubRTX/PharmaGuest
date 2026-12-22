/** Pastille de statut. `statuts` : dictionnaire { VALEUR: { libelle, ton } } de utils/libelles.js. */
export function Statut({ statuts, valeur }) {
  const statut = statuts[valeur] ?? { libelle: valeur ?? '—', ton: 'neutre' };
  return <span className={`badge badge-${statut.ton}`}>{statut.libelle}</span>;
}

export function Badge({ ton = 'neutre', children }) {
  return <span className={`badge badge-${ton}`}>{children}</span>;
}

export function Etiquette({ children }) {
  return <span className="etiquette">{children}</span>;
}
