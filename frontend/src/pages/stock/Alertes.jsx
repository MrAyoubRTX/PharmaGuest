import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { listerPeremptions, listerStockFaible } from '../../services/stock';
import { entier, joursAvant } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Onglets from '../../components/Onglets';
import { Donnees, Vide } from '../../components/Etats';
import { FormulaireMouvement, Peremption } from './communs';

const HORIZONS = [7, 30, 60, 90].map((j) => ({ valeur: j, libelle: `${j} jours` }));

/** Jauge stock / seuil : vide en rouge, sinon ambre (tous les produits listés sont sous le seuil). */
function Niveau({ stock, seuil }) {
  const ratio = seuil > 0 ? Math.min(stock / seuil, 1) : 0;
  return (
    <div className={`niveau ${stock === 0 ? 'niveau-vide' : ''}`} title={`${stock} / ${seuil}`}>
      <div className="niveau-remplissage" style={{ width: `${Math.max(ratio * 100, stock === 0 ? 100 : 4)}%` }} />
    </div>
  );
}

/** `compact` : sans la jauge, pour un panneau étroit (vue d'ensemble). */
export function TableauStockFaible({ produits, limite, compact = false }) {
  const visibles = limite ? produits.slice(0, limite) : produits;
  return (
    <div className="tableau-conteneur">
      <table className="tableau">
        <thead>
          <tr>
            <th>Produit</th>
            <th className="nombre">{compact ? 'Stock' : 'Stock disponible'}</th>
            <th className="nombre">Seuil</th>
            {!compact && <th><span className="sr-only">Niveau</span></th>}
            <th className="cellule-actions"><span className="sr-only">Action</span></th>
          </tr>
        </thead>
        <tbody>
          {visibles.map((p) => (
            <tr key={p.id_produit}>
              <td className="cellule-principale">{p.nom_commercial}</td>
              <td className={`nombre ${p.stock_disponible === 0 ? 'texte-danger' : 'texte-alerte'}`}>{entier(p.stock_disponible)}</td>
              <td className="nombre texte-secondaire">{entier(p.seuil_alerte)}</td>
              {!compact && <td><Niveau stock={p.stock_disponible} seuil={p.seuil_alerte} /></td>}
              <td className="cellule-actions">
                <Link to={`/approvisionnement?produit=${p.id_produit}`} className="bouton bouton-petit">Commander</Link>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export default function Alertes() {
  const { notifier } = useNotification();
  const faible = useDonnees(listerStockFaible);
  const [jours, setJours] = useState(30);
  const peremptions = useDonnees(() => listerPeremptions(jours), [jours]);
  const [sortie, setSortie] = useState(null);

  const perimes = peremptions.donnees?.filter((l) => joursAvant(l.date_peremption) <= 0) ?? [];
  const proches = peremptions.donnees?.filter((l) => joursAvant(l.date_peremption) > 0) ?? [];

  return (
    <>
      <PageEntete
        titre="Alertes de stock"
        description="Produits sous leur seuil d'alerte et lots périmés ou proches de la péremption."
      />

      <div className="pile">
        <section className="panneau">
          <div className="panneau-entete">
            <div>
              <h2>Stock faible</h2>
              <p>Stock non périmé inférieur ou égal au seuil. Les commandes fournisseurs en cours ne sont pas déduites.</p>
            </div>
          </div>
          <Donnees etat={faible} vide={<Vide titre="Aucun produit sous son seuil d'alerte." />}>
            <TableauStockFaible produits={faible.donnees ?? []} />
          </Donnees>
        </section>

        <section className="panneau">
          <div className="panneau-entete">
            <div>
              <h2>Péremptions</h2>
              <p>Lots encore en stock, périmés ou qui périment dans l'horizon choisi.</p>
            </div>
            <Onglets libelle="Horizon" options={HORIZONS} valeur={jours} onChange={setJours} />
          </div>
          <Donnees etat={peremptions} vide={<Vide titre={`Aucun lot ne périme dans les ${jours} prochains jours.`} />}>
            <div className="tableau-conteneur">
              <table className="tableau">
                <thead>
                  <tr>
                    <th>Produit</th>
                    <th>N° de lot</th>
                    <th>Péremption</th>
                    <th className="nombre">En stock</th>
                    <th className="cellule-actions"><span className="sr-only">Action</span></th>
                  </tr>
                </thead>
                <tbody>
                  {[...perimes, ...proches].map((l) => (
                    <tr key={l.id_lot}>
                      <td className="cellule-principale">{l.produit?.nom_commercial}</td>
                      <td>{l.numero_lot}</td>
                      <td><Peremption valeur={l.date_peremption} /></td>
                      <td className="nombre">{entier(l.qte_actuelle)}</td>
                      <td className="cellule-actions">
                        {joursAvant(l.date_peremption) <= 0 && (
                          <button type="button" className="bouton bouton-petit" onClick={() => setSortie(l)}>Sortir du stock</button>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Donnees>
        </section>
      </div>

      {sortie && (
        <FormulaireMouvement
          lotInitial={sortie}
          typeInitial="SORTIE"
          motifInitial="Destruction lot périmé"
          qteInitiale={sortie.qte_actuelle}
          onFermer={() => setSortie(null)}
          onEnregistre={({ message }) => {
            setSortie(null);
            notifier(message);
            peremptions.recharger();
            faible.recharger();
          }}
        />
      )}
    </>
  );
}
