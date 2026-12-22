import { useEffect, useId, useState } from 'react';
import { useDiffere } from '../hooks/useDiffere';
import { listerProduits } from '../services/catalogue';
import { TYPES_PRODUIT } from '../utils/libelles';

/**
 * Choix d'un produit par recherche dans le catalogue (GET /produits?q=).
 * `valeur` : produit choisi ou null ; `onChange(produit | null)`.
 */
export default function RechercheProduit({ valeur, onChange, libelle = 'Produit', erreur, obligatoire, desactive, aide, exclure = [] }) {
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
    listerProduits({ q: recherche, par_page: 8 })
      .then(({ data }) => actif && setResultats(data))
      .catch(() => actif && setResultats([]))
      .finally(() => actif && setChargement(false));
    return () => {
      actif = false;
    };
  }, [recherche, ouvert]);

  function choisir(produit) {
    onChange(produit);
    setTexte('');
    setOuvert(false);
  }

  const visibles = resultats.filter((p) => !exclure.includes(p.id_produit));

  return (
    <div className="champ">
      <label className="champ-libelle" htmlFor={id}>
        {libelle}
        {obligatoire && <span className="champ-obligatoire" aria-hidden="true">*</span>}
      </label>

      {valeur ? (
        <div className="choix-produit">
          <div>
            <span className="cellule-principale">{valeur.nom_commercial}</span>
            <span className="cellule-secondaire">
              {[valeur.forme, valeur.dosage, TYPES_PRODUIT[valeur.type_produit]].filter(Boolean).join(' · ')}
            </span>
          </div>
          {!desactive && (
            <button type="button" className="lien-bouton" onClick={() => onChange(null)}>Changer</button>
          )}
        </div>
      ) : (
        <div className="recherche-zone">
          <input
            id={id}
            type="search"
            className="champ-saisie"
            placeholder="Tapez le nom du produit…"
            value={texte}
            onChange={(e) => {
              setTexte(e.target.value);
              setOuvert(true);
            }}
            onFocus={() => setOuvert(true)}
            onBlur={() => setTimeout(() => setOuvert(false), 150)}
            aria-invalid={erreur ? 'true' : undefined}
            autoComplete="off"
            disabled={desactive}
          />
          {ouvert && (
            <ul className="recherche-resultats" role="listbox">
              {chargement && visibles.length === 0 && <li className="recherche-info">Recherche…</li>}
              {!chargement && visibles.length === 0 && <li className="recherche-info">Aucun produit trouvé.</li>}
              {visibles.map((p) => (
                <li key={p.id_produit}>
                  <button type="button" onMouseDown={(e) => e.preventDefault()} onClick={() => choisir(p)}>
                    <span>{p.nom_commercial}</span>
                    <span className="cellule-secondaire">{[p.forme, p.dosage].filter(Boolean).join(' · ') || TYPES_PRODUIT[p.type_produit]}</span>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
      {erreur ? <span className="champ-erreur">{erreur}</span> : aide && <span className="champ-aide">{aide}</span>}
    </div>
  );
}
