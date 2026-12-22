import { entier } from '../utils/format';

/** Pagination d'une liste de l'API (meta : page, par_page, total, derniere_page). */
export default function Pagination({ meta, onPage }) {
  if (!meta || meta.total === 0) return null;
  const debut = (meta.page - 1) * meta.par_page + 1;
  const fin = Math.min(meta.page * meta.par_page, meta.total);

  return (
    <div className="pagination">
      <span>
        {entier(debut)}–{entier(fin)} sur {entier(meta.total)}
      </span>
      {meta.derniere_page > 1 && (
        <div className="pagination-boutons">
          <button type="button" className="bouton bouton-petit" disabled={meta.page <= 1} onClick={() => onPage(meta.page - 1)}>
            Précédent
          </button>
          <span>Page {meta.page} / {meta.derniere_page}</span>
          <button
            type="button"
            className="bouton bouton-petit"
            disabled={meta.page >= meta.derniere_page}
            onClick={() => onPage(meta.page + 1)}
          >
            Suivant
          </button>
        </div>
      )}
    </div>
  );
}
