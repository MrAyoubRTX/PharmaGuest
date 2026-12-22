import { useState } from 'react';
import { CircleHelp, TriangleAlert } from 'lucide-react';
import Modale from './Modale';
import Alerte from './Alerte';

/**
 * Demande de confirmation avant une action importante.
 * - `onConfirmer` renvoie une promesse ; une erreur de l'API est affichée dans la fenêtre.
 * - `danger` : action destructive (bouton rouge, icône d'avertissement).
 * - `libelleRetour` : texte du bouton qui ferme sans rien faire (« Annuler » par défaut).
 */
export default function Confirmation({
  titre,
  children,
  libelle = 'Confirmer',
  libelleRetour = 'Annuler',
  danger,
  onConfirmer,
  onFermer,
}) {
  const [envoi, setEnvoi] = useState(false);
  const [erreur, setErreur] = useState('');
  const Icone = danger ? TriangleAlert : CircleHelp;

  async function confirmer() {
    setEnvoi(true);
    setErreur('');
    try {
      await onConfirmer();
      onFermer();
    } catch (err) {
      setErreur(err.message);
      setEnvoi(false);
    }
  }

  return (
    <Modale
      titre={titre}
      onFermer={onFermer}
      pied={
        <>
          <button type="button" className="bouton" onClick={onFermer} disabled={envoi}>{libelleRetour}</button>
          <button
            type="button"
            className={`bouton ${danger ? 'bouton-danger-plein' : 'bouton-primaire'}`}
            onClick={confirmer}
            disabled={envoi}
          >
            {envoi ? 'Patientez…' : libelle}
          </button>
        </>
      }
    >
      <div className={`confirmation ${danger ? 'confirmation-danger' : ''}`}>
        <span className="confirmation-icone" aria-hidden="true"><Icone /></span>
        <div className="confirmation-texte">
          {erreur && <Alerte type="erreur">{erreur}</Alerte>}
          <div className={erreur ? 'mt-4' : undefined}>{children}</div>
        </div>
      </div>
    </Modale>
  );
}

/**
 * Confirmation de suppression, identique dans toute l'application.
 * `element` : « ce produit », « cette catégorie »… ; `nom` : nom ou référence affiché.
 */
export function ConfirmationSuppression({ element, nom, onConfirmer, onFermer, children }) {
  return (
    <Confirmation titre="Confirmer la suppression" libelle="Supprimer" danger onConfirmer={onConfirmer} onFermer={onFermer}>
      <p>
        Voulez-vous vraiment supprimer {element}
        {nom ? <> « <strong>{nom}</strong> »</> : ''} ?
      </p>
      <p className="texte-secondaire">Cette action est irréversible.</p>
      {children}
    </Confirmation>
  );
}
