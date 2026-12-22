import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { useListe } from '../../hooks/useListe';
import { lireLot, listerLots } from '../../services/stock';
import { TYPES_MOUVEMENT } from '../../utils/libelles';
import { date, dateHeure, entier, motif } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Modale from '../../components/Modale';
import RechercheProduit from '../../components/RechercheProduit';
import { Statut } from '../../components/Badge';
import { Chargement, Donnees, Erreur, Vide } from '../../components/Etats';
import { FormulaireMouvement, FormulaireReception, Peremption } from './communs';

export default function Lots() {
  const { notifier } = useNotification();
  const liste = useListe(listerLots, { id_produit: '', disponible: '1' });
  const [produit, setProduit] = useState(null);
  const [reception, setReception] = useState(false);
  const [detail, setDetail] = useState(null);
  const [mouvement, setMouvement] = useState(null);

  function filtrerProduit(p) {
    setProduit(p);
    liste.filtrer('id_produit', p?.id_produit ?? '');
  }

  return (
    <>
      <PageEntete
        titre="Lots"
        description="Lots reçus, triés par date de péremption (le plus proche d'abord)."
        actions={<button type="button" className="bouton bouton-primaire" onClick={() => setReception(true)}>Réceptionner un lot</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <div className="recherche">
            <RechercheProduit libelle="Filtrer par produit" valeur={produit} onChange={filtrerProduit} />
          </div>
          <label className="case">
            <input
              type="checkbox"
              checked={liste.filtres.disponible === '1'}
              onChange={(e) => liste.filtrer('disponible', e.target.checked ? '1' : '')}
            />
            Uniquement les lots en stock
          </label>
        </div>

        <Donnees etat={liste} vide={<Vide titre="Aucun lot pour ces critères." />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>N° de lot</th>
                  <th>Produit</th>
                  <th>Réception</th>
                  <th>Péremption</th>
                  <th className="nombre">En stock</th>
                  <th className="nombre">Reçu</th>
                  <th>Commande</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((l) => (
                  <tr key={l.id_lot} className="ligne-cliquable" onClick={() => setDetail(l.id_lot)}>
                    <td>
                      <button type="button" className="lien-bouton" onClick={() => setDetail(l.id_lot)}>{l.numero_lot}</button>
                    </td>
                    <td className="cellule-principale">{l.produit?.nom_commercial}</td>
                    <td className="mono">{date(l.date_reception)}</td>
                    <td><Peremption valeur={l.date_peremption} /></td>
                    <td className={`nombre ${l.qte_actuelle === 0 ? 'texte-discret' : 'cellule-principale'}`}>{entier(l.qte_actuelle)}</td>
                    <td className="nombre texte-secondaire">{entier(l.qte_initiale)}</td>
                    <td className="mono texte-secondaire">{l.id_cmd_fourn ? `N° ${l.id_cmd_fourn}` : 'Hors commande'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {reception && (
        <FormulaireReception
          onFermer={() => setReception(false)}
          onEnregistre={({ message }) => {
            setReception(false);
            notifier(message);
            liste.recharger();
          }}
        />
      )}

      {detail && (
        <DetailLot
          id={detail}
          onFermer={() => setDetail(null)}
          onMouvement={(lot) => {
            setDetail(null);
            setMouvement(lot);
          }}
        />
      )}

      {mouvement && (
        <FormulaireMouvement
          lotInitial={mouvement}
          onFermer={() => setMouvement(null)}
          onEnregistre={({ message }) => {
            setMouvement(null);
            notifier(message);
            liste.recharger();
          }}
        />
      )}
    </>
  );
}

function DetailLot({ id, onFermer, onMouvement }) {
  const etat = useDonnees(() => lireLot(id), [id]);
  const l = etat.donnees;

  return (
    <Modale
      titre={l ? `Lot ${l.numero_lot}` : 'Lot'}
      onFermer={onFermer}
      large
      pied={l && <button type="button" className="bouton bouton-primaire" onClick={() => onMouvement(l)}>Nouveau mouvement</button>}
    >
      {etat.chargement && !l && <Chargement />}
      {etat.erreur && <Erreur message={etat.erreur} onReessayer={etat.recharger} />}
      {l && (
        <>
          <dl className="fiche">
            <dt>Produit</dt>
            <dd>{l.produit.nom_commercial}</dd>
            <dt>En stock</dt>
            <dd><strong>{entier(l.qte_actuelle)}</strong> sur {entier(l.qte_initiale)} reçus</dd>
            <dt>Réception</dt>
            <dd>{date(l.date_reception)}</dd>
            <dt>Péremption</dt>
            <dd><Peremption valeur={l.date_peremption} /></dd>
            <dt>Commande fournisseur</dt>
            <dd>{l.id_cmd_fourn ? `N° ${l.id_cmd_fourn}` : 'Hors commande'}</dd>
            <dt>Réceptionné par</dt>
            <dd className="mono">{l.cin_gestionnaire}</dd>
          </dl>

          <div className="entete-section mt-4">
            <h3>Historique des mouvements</h3>
            <Link to={`/stock/mouvements?id_lot=${l.id_lot}`}>Voir dans les mouvements</Link>
          </div>
          <table className="tableau mt-2">
            <thead>
              <tr>
                <th>Date</th>
                <th>Type</th>
                <th className="nombre">Quantité</th>
                <th>Motif</th>
              </tr>
            </thead>
            <tbody>
              {l.mouvements.map((m) => (
                <tr key={m.id_mouvement}>
                  <td className="mono">{dateHeure(m.date_mouvement)}</td>
                  <td><Statut statuts={TYPES_MOUVEMENT} valeur={m.type_mouvement} /></td>
                  <td className="nombre">{m.type_mouvement === 'SORTIE' ? '−' : '+'}{entier(m.qte_mouvement)}</td>
                  <td>{motif(m.motif)}{m.id_commande && <span className="cellule-secondaire">Vente N° {m.id_commande}</span>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </>
      )}
    </Modale>
  );
}
