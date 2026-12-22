/** Filtre segmenté : options [{ valeur, libelle }]. La valeur '' signifie « tous ». */
export default function Onglets({ options, valeur, onChange, libelle }) {
  return (
    <div className="onglets" role="group" aria-label={libelle}>
      {options.map((o) => (
        <button
          key={o.valeur}
          type="button"
          className={`onglet ${valeur === o.valeur ? 'actif' : ''}`}
          aria-pressed={valeur === o.valeur}
          onClick={() => onChange(o.valeur)}
        >
          {o.libelle}
        </button>
      ))}
    </div>
  );
}
