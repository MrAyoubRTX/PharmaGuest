import { Link } from 'react-router-dom';

/** Titre de page, courte description et actions principales. `fil` : [{ libelle, vers }]. */
export default function PageEntete({ titre, description, actions, fil }) {
  return (
    <>
      {fil && (
        <nav className="fil" aria-label="Fil d'Ariane">
          {fil.map((etape, i) => (
            <span key={etape.vers ?? etape.libelle}>
              {i > 0 && ' / '}
              {etape.vers ? <Link to={etape.vers}>{etape.libelle}</Link> : etape.libelle}
            </span>
          ))}
        </nav>
      )}
      <header className="page-entete">
        <div>
          <h1>{titre}</h1>
          {description && <p>{description}</p>}
        </div>
        {actions && <div className="page-actions">{actions}</div>}
      </header>
    </>
  );
}
