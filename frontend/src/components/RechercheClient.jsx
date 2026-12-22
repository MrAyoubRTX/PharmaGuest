import { useEffect, useId, useState } from 'react';
import { useDiffere } from '../hooks/useDiffere';
import { listerClients } from '../services/ventes';
import { nomComplet } from '../utils/format';

/** Choix d'un client par recherche (nom, prénom ou téléphone). `onChange(client | null)`. */
export default function RechercheClient({ valeur, onChange, libelle = 'Client', erreur, obligatoire, desactive, actionCreer }) {
  const id = useId();
  const [texte, setTexte] = useState('');
  const [resultats, setResultats] = useState([]);
  const [ouvert, setOuvert] = useState(false);
  const [chargement, setChargement] = useState(false);
  const recherche = useDiffere(texte, 250);

  useEffect(() => {
    if (!ouvert) return undefined;
    let actif = true;
    setChargement(true);
    listerClients({ q: recherche, par_page: 8 })
      .then(({ data }) => actif && setResultats(data))
      .catch(() => actif && setResultats([]))
      .finally(() => actif && setChargement(false));
    return () => {
      actif = false;
    };
  }, [recherche, ouvert]);

  return (
    <div className="champ">
      <label className="champ-libelle" htmlFor={id}>
        {libelle}
        {obligatoire && <span className="champ-obligatoire" aria-hidden="true">*</span>}
      </label>
      {valeur ? (
        <div className="choix-produit">
          <div>
            <span className="cellule-principale">{nomComplet(valeur)}</span>
            <span className="cellule-secondaire">{valeur.tel_client ?? 'Sans téléphone'}</span>
          </div>
          {!desactive && <button type="button" className="lien-bouton" onClick={() => onChange(null)}>Changer</button>}
        </div>
      ) : (
        <div className="recherche-zone">
          <input
            id={id}
            type="search"
            className="champ-saisie"
            placeholder="Nom, prénom ou téléphone…"
            value={texte}
            onChange={(e) => {
              setTexte(e.target.value);
              setOuvert(true);
            }}
            onFocus={() => setOuvert(true)}
            onBlur={() => setTimeout(() => setOuvert(false), 150)}
            aria-invalid={erreur ? 'true' : undefined}
            autoComplete="off"
          />
          {ouvert && (
            <ul className="recherche-resultats" role="listbox">
              {chargement && resultats.length === 0 && <li className="recherche-info">Recherche…</li>}
              {!chargement && resultats.length === 0 && <li className="recherche-info">Aucun client trouvé.</li>}
              {resultats.map((c) => (
                <li key={c.id_client}>
                  <button
                    type="button"
                    onMouseDown={(e) => e.preventDefault()}
                    onClick={() => {
                      onChange(c);
                      setTexte('');
                      setOuvert(false);
                    }}
                  >
                    <span>{nomComplet(c)}</span>
                    <span className="cellule-secondaire">{c.tel_client ?? 'Sans téléphone'}</span>
                  </button>
                </li>
              ))}
              {actionCreer && (
                <li>
                  <button type="button" onMouseDown={(e) => e.preventDefault()} onClick={() => { setOuvert(false); actionCreer(texte); }}>
                    <span className="lien-bouton">+ Enregistrer un nouveau client</span>
                  </button>
                </li>
              )}
            </ul>
          )}
        </div>
      )}
      {erreur && <span className="champ-erreur">{erreur}</span>}
    </div>
  );
}
