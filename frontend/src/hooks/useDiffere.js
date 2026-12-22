import { useEffect, useState } from 'react';

/** Valeur mise à jour après un court délai (recherche pendant la frappe). */
export function useDiffere(valeur, delai = 300) {
  const [differee, setDifferee] = useState(valeur);
  useEffect(() => {
    const minuteur = setTimeout(() => setDifferee(valeur), delai);
    return () => clearTimeout(minuteur);
  }, [valeur, delai]);
  return differee;
}
