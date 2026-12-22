/**
 * Carte statistique : titre, icône discrète, valeur principale et complément facultatif.
 * `icone` : composant Lucide (ex. ShoppingCart).
 */
export default function CarteStat({ titre, valeur, complement, icone: Icone }) {
  return (
    <div className="carte-stat">
      <div className="carte-stat-entete">
        <span>{titre}</span>
        {Icone && (
          <span className="carte-stat-icone" aria-hidden="true">
            <Icone />
          </span>
        )}
      </div>
      <div className="carte-stat-valeur">{valeur}</div>
      {complement && <div className="carte-stat-complement">{complement}</div>}
    </div>
  );
}
