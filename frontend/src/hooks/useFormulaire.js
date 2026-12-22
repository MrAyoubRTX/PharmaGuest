import { useState } from 'react';
import { ApiError } from '../services/http';

/**
 * État d'un formulaire relié à l'API.
 * - valeurs / changer : champs contrôlés (name = clé de l'API) ;
 * - erreurs : premier message de chaque champ renvoyé en 422 ;
 * - alerte : message général (refus métier, 403, 409…) ;
 * - soumettre(action) : exécute l'action et répartit les erreurs.
 */
export function useFormulaire(initiales) {
  const [valeurs, setValeurs] = useState(initiales);
  const [erreurs, setErreurs] = useState({});
  const [alerte, setAlerte] = useState('');
  const [envoi, setEnvoi] = useState(false);

  function changer(evenement) {
    const { name, value, type, checked } = evenement.target;
    setValeurs((v) => ({ ...v, [name]: type === 'checkbox' ? checked : value }));
  }

  function definir(nom, valeur) {
    setValeurs((v) => ({ ...v, [nom]: valeur }));
  }

  async function soumettre(action) {
    setEnvoi(true);
    setErreurs({});
    setAlerte('');
    try {
      return await action(valeurs);
    } catch (err) {
      if (err instanceof ApiError && err.erreurs) {
        setErreurs(Object.fromEntries(Object.entries(err.erreurs).map(([champ, messages]) => [champ, messages[0]])));
        setAlerte('Certains champs sont à corriger.');
      } else {
        setAlerte(err.message);
      }
      return undefined;
    } finally {
      setEnvoi(false);
    }
  }

  return { valeurs, setValeurs, changer, definir, erreurs, setErreurs, alerte, setAlerte, envoi, soumettre };
}

/** Remplace les chaînes vides par null (champs facultatifs). */
export function videsEnNull(objet) {
  return Object.fromEntries(Object.entries(objet).map(([cle, valeur]) => [cle, valeur === '' ? null : valeur]));
}

/** Ne garde que les champs différents des valeurs initiales (modifications partielles). */
export function champsModifies(valeurs, initiales) {
  return Object.fromEntries(
    Object.entries(valeurs).filter(([cle, valeur]) => (valeur ?? '') !== (initiales[cle] ?? '')),
  );
}
