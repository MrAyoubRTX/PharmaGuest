import { useEffect } from 'react';
import { X } from 'lucide-react';

/** Fenêtre modale : fermeture par Échap, le bouton × ou un clic sur le voile. */
export default function Modale({ titre, onFermer, children, pied, large }) {
  useEffect(() => {
    const surTouche = (e) => e.key === 'Escape' && onFermer();
    document.addEventListener('keydown', surTouche);
    return () => document.removeEventListener('keydown', surTouche);
  }, [onFermer]);

  return (
    <div className="voile" onMouseDown={(e) => e.target === e.currentTarget && onFermer()}>
      <div className={`modale ${large ? 'modale-large' : ''}`} role="dialog" aria-modal="true" aria-label={titre}>
        <div className="modale-entete">
          <h2>{titre}</h2>
          <button type="button" className="fermer" onClick={onFermer} aria-label="Fermer"><X /></button>
        </div>
        <div className="modale-corps">{children}</div>
        {pied && <div className="modale-pied">{pied}</div>}
      </div>
    </div>
  );
}
