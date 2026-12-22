import { useState } from 'react';
import { useDonnees } from './useDonnees';
import { useDiffere } from './useDiffere';

/**
 * Liste paginée de l'API avec filtres.
 * `lister(parametres)` : fonction de service. `q` (recherche) est différée pendant la frappe.
 * Changer un filtre revient à la page 1.
 */
export function useListe(lister, filtresInitiaux = {}, parPage = 15) {
  const [filtres, setFiltres] = useState(filtresInitiaux);
  const [page, setPage] = useState(1);
  const q = useDiffere(filtres.q ?? '');

  const parametres = { ...filtres, q, page, par_page: parPage };
  const etat = useDonnees(() => lister(parametres), [JSON.stringify(parametres)]);

  function filtrer(nom, valeur) {
    setFiltres((f) => ({ ...f, [nom]: valeur }));
    setPage(1);
  }

  return { ...etat, filtres, filtrer, page, setPage };
}
