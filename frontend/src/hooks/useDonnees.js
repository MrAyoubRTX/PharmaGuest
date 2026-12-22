import { useCallback, useEffect, useState } from 'react';

/**
 * Charge une ressource via une fonction de service (qui renvoie { message, data, meta }).
 * Renvoie { donnees, meta, chargement, erreur, recharger }.
 * `dependances` relance le chargement quand elles changent (filtres, identifiant…).
 */
export function useDonnees(charger, dependances = []) {
  const [etat, setEtat] = useState({ donnees: null, meta: null, chargement: true, erreur: '' });
  const [version, setVersion] = useState(0);

  useEffect(() => {
    let actif = true;
    setEtat((e) => ({ ...e, chargement: true, erreur: '' }));
    charger()
      .then((reponse) => {
        if (actif) setEtat({ donnees: reponse.data, meta: reponse.meta ?? null, chargement: false, erreur: '' });
      })
      .catch((err) => {
        if (actif) setEtat((e) => ({ ...e, chargement: false, erreur: err.message }));
      });
    return () => {
      actif = false;
    };
  }, [...dependances, version]); // `charger` change à chaque rendu : seules les dépendances comptent.

  const recharger = useCallback(() => setVersion((v) => v + 1), []);

  return { ...etat, recharger };
}
