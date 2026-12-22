import { CircleAlert, Inbox } from 'lucide-react';

/** États d'une zone de données : chargement, erreur, vide. */
export function Chargement({ texte = 'Chargement…' }) {
  return (
    <div className="etat" aria-busy="true">
      <span className="chargeur" />
      <span>{texte}</span>
    </div>
  );
}

export function Erreur({ message, onReessayer }) {
  return (
    <div className="etat etat-erreur" role="alert">
      <span className="etat-icone" aria-hidden="true"><CircleAlert /></span>
      <p className="etat-titre">Impossible de charger ces données.</p>
      <p>{message}</p>
      {onReessayer && <button type="button" className="bouton" onClick={onReessayer}>Réessayer</button>}
    </div>
  );
}

export function Vide({ titre, children }) {
  return (
    <div className="etat">
      <span className="etat-icone" aria-hidden="true"><Inbox /></span>
      <p className="etat-titre">{titre}</p>
      {children && <div className="mt-2">{children}</div>}
    </div>
  );
}

/**
 * Affiche l'état d'un useDonnees : chargement, erreur, vide, sinon le contenu.
 * `vide` : élément affiché quand la liste est vide.
 */
export function Donnees({ etat, vide, children }) {
  if (etat.chargement && !etat.donnees) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;
  if (Array.isArray(etat.donnees) && etat.donnees.length === 0) return vide ?? <Vide titre="Aucun résultat." />;
  return children;
}
