/*
 * Graphiques simples en HTML et CSS (aucune bibliothèque) :
 * - BarresHorizontales : une valeur par catégorie (ex. commandes par statut) ;
 * - BarresEmpilees : deux parts par catégorie (ex. comptes actifs / désactivés) ;
 * - Colonnes : une valeur dans le temps (ex. commandes par jour).
 * Chaque graphique a une étiquette par valeur et un tableau des données, pour ne pas
 * dépendre de la couleur seule.
 */

const pourcentage = (valeur, total) => (total > 0 ? Math.round((valeur / total) * 100) : 0);

/** Tableau des données, replié par défaut, pour lire les chiffres exacts. */
function TableauDonnees({ colonnes, lignes }) {
  return (
    <details className="graphique-donnees">
      <summary>Voir les données</summary>
      <div className="tableau-conteneur">
        <table className="tableau">
          <thead>
            <tr>
              {colonnes.map((c, i) => (
                <th key={c} className={i > 0 ? 'nombre' : undefined}>{c}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {lignes.map((l) => (
              <tr key={l[0]}>
                {l.map((v, i) => (
                  <td key={i} className={i > 0 ? 'nombre' : undefined}>{v}</td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </details>
  );
}

/** `donnees` : [{ libelle, valeur }] ; `format` : affichage d'une valeur. */
export function BarresHorizontales({ donnees, format = String, libelleValeur = 'Valeur' }) {
  const total = donnees.reduce((s, d) => s + d.valeur, 0);
  const max = Math.max(...donnees.map((d) => d.valeur), 0);

  return (
    <div className="graphique">
      <ul className="barres">
        {donnees.map((d) => (
          <li key={d.libelle} className="barre-ligne">
            <span className="barre-libelle">{d.libelle}</span>
            <span className="barre-piste">
              {/* largeur proportionnelle à la plus grande valeur */}
              <span className="barre-remplissage" style={{ width: `${max > 0 ? (d.valeur / max) * 100 : 0}%` }} />
            </span>
            <span className="barre-valeur">
              {format(d.valeur)} <span className="texte-discret">· {pourcentage(d.valeur, total)} %</span>
            </span>
          </li>
        ))}
      </ul>
      <TableauDonnees
        colonnes={['Catégorie', libelleValeur, 'Part']}
        lignes={donnees.map((d) => [d.libelle, format(d.valeur), `${pourcentage(d.valeur, total)} %`])}
      />
    </div>
  );
}

/**
 * `donnees` : [{ libelle, principal, complement }] ;
 * `legende` : [libellé de la part principale, libellé du complément].
 */
export function BarresEmpilees({ donnees, legende }) {
  const max = Math.max(...donnees.map((d) => d.principal + d.complement), 0);

  return (
    <div className="graphique">
      <div className="legende">
        <span className="legende-element"><span className="legende-pastille" />{legende[0]}</span>
        <span className="legende-element"><span className="legende-pastille legende-pastille-neutre" />{legende[1]}</span>
      </div>
      <ul className="barres">
        {donnees.map((d) => (
          <li key={d.libelle} className="barre-ligne">
            <span className="barre-libelle">{d.libelle}</span>
            <span className="barre-piste barre-piste-empilee">
              {d.principal > 0 && <span className="barre-remplissage" style={{ width: `${(d.principal / max) * 100}%` }} />}
              {d.complement > 0 && (
                <span className="barre-remplissage barre-remplissage-neutre" style={{ width: `${(d.complement / max) * 100}%` }} />
              )}
            </span>
            <span className="barre-valeur">
              {d.principal} <span className="texte-discret">/ {d.principal + d.complement}</span>
            </span>
          </li>
        ))}
      </ul>
      <TableauDonnees
        colonnes={['Catégorie', legende[0], legende[1], 'Total']}
        lignes={donnees.map((d) => [d.libelle, d.principal, d.complement, d.principal + d.complement])}
      />
    </div>
  );
}

/**
 * Colonnes dans le temps. `donnees` : [{ cle, libelle, court, valeur }] ;
 * `court` : libellé affiché sous l'axe (les autres restent dans la bulle et le tableau).
 */
export function Colonnes({ donnees, format = String, libelleValeur = 'Valeur', libellePeriode = 'Période' }) {
  const max = Math.max(...donnees.map((d) => d.valeur), 0);
  // Pas de libellé sous chaque colonne quand il y en a beaucoup : un sur cinq environ.
  const pas = donnees.length > 12 ? Math.ceil(donnees.length / 6) : 1;

  return (
    <div className="graphique">
      <div className="colonnes-zone">
        <div className="colonnes-axe" aria-hidden="true">
          <span>{format(max)}</span>
          <span>{format(0)}</span>
        </div>
        <div className="colonnes" role="list">
          {donnees.map((d, i) => (
            <div key={d.cle} className="colonne" role="listitem" tabIndex={0} aria-label={`${d.libelle} : ${format(d.valeur)}`}>
              <span className="colonne-bulle" aria-hidden="true">
                <strong>{format(d.valeur)}</strong>
                <span>{d.libelle}</span>
              </span>
              <span className="colonne-piste">
                <span className="colonne-barre" style={{ height: `${max > 0 ? (d.valeur / max) * 100 : 0}%` }} />
              </span>
              <span className="colonne-libelle" aria-hidden="true">{i % pas === 0 ? d.court : ''}</span>
            </div>
          ))}
        </div>
      </div>
      <TableauDonnees colonnes={[libellePeriode, libelleValeur]} lignes={donnees.map((d) => [d.libelle, format(d.valeur)])} />
    </div>
  );
}
