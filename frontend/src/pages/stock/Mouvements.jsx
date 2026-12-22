import { useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useListe } from '../../hooks/useListe';
import { listerMouvements } from '../../services/stock';
import { TYPES_MOUVEMENT } from '../../utils/libelles';
import { dateHeure, entier, motif } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Onglets from '../../components/Onglets';
import { Etiquette, Statut } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';
import { FormulaireMouvement } from './communs';

const TYPES = [
  { valeur: '', libelle: 'Tous' },
  { valeur: 'ENTREE', libelle: 'Entrées' },
  { valeur: 'SORTIE', libelle: 'Sorties' },
];

/** Origine lisible : vente (sortie automatique), réception de lot ou saisie manuelle. */
export function origine(m) {
  if (m.id_commande) return `Vente N° ${m.id_commande}`;
  if (m.type_mouvement === 'ENTREE' && m.motif === 'Reception du lot') return 'Réception';
  return 'Manuel';
}

export default function Mouvements() {
  const { notifier } = useNotification();
  const [parametres, setParametres] = useSearchParams();
  const idLot = parametres.get('id_lot') ?? '';
  const liste = useListe(listerMouvements, { type_mouvement: '', origine: '', id_lot: idLot });
  const [saisie, setSaisie] = useState(false);

  function retirerFiltreLot() {
    setParametres({});
    liste.filtrer('id_lot', '');
  }

  return (
    <>
      <PageEntete
        titre="Mouvements de stock"
        description="Historique des entrées et sorties, du plus récent au plus ancien. Un mouvement n'est jamais modifié."
        actions={<button type="button" className="bouton bouton-primaire" onClick={() => setSaisie(true)}>Nouveau mouvement</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <Onglets libelle="Type" options={TYPES} valeur={liste.filtres.type_mouvement} onChange={(t) => liste.filtrer('type_mouvement', t)} />
          <select className="champ-saisie" aria-label="Origine" value={liste.filtres.origine} onChange={(e) => liste.filtrer('origine', e.target.value)}>
            <option value="">Toutes les origines</option>
            <option value="manuel">Gestionnaire (réceptions et saisies)</option>
            <option value="vente">Ventes</option>
          </select>
          {liste.filtres.id_lot && (
            <span className="etiquette">
              Lot N° {liste.filtres.id_lot}{' '}
              <button type="button" className="lien-bouton" onClick={retirerFiltreLot}>retirer</button>
            </span>
          )}
        </div>

        <Donnees etat={liste} vide={<Vide titre="Aucun mouvement pour ces critères." />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Type</th>
                  <th className="nombre">Quantité</th>
                  <th>Produit et lot</th>
                  <th>Motif</th>
                  <th>Origine</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((m) => (
                  <tr key={m.id_mouvement}>
                    <td className="mono">{dateHeure(m.date_mouvement)}</td>
                    <td><Statut statuts={TYPES_MOUVEMENT} valeur={m.type_mouvement} /></td>
                    <td className="nombre cellule-principale">{m.type_mouvement === 'SORTIE' ? '−' : '+'}{entier(m.qte_mouvement)}</td>
                    <td>
                      <span className="cellule-principale">{m.lot?.produit?.nom_commercial}</span>
                      <span className="cellule-secondaire">Lot {m.lot?.numero_lot}</span>
                    </td>
                    <td>{motif(m.motif)}</td>
                    <td>
                      <Etiquette>{origine(m)}</Etiquette>
                      {m.cin_gestionnaire && <span className="cellule-secondaire mono">{m.cin_gestionnaire}</span>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {saisie && (
        <FormulaireMouvement
          onFermer={() => setSaisie(false)}
          onEnregistre={({ message }) => {
            setSaisie(false);
            notifier(message);
            liste.recharger();
          }}
        />
      )}
    </>
  );
}
