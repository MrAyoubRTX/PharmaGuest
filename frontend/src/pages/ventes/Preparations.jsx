import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { listerPreparations, preparerProduit } from '../../services/ventes';
import { dateHeure, entier, nomComplet } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Alerte from '../../components/Alerte';
import { Badge } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';

/** File des commandes validées à préparer (O19), les plus anciennes d'abord. */
export default function Preparations() {
  const { notifier } = useNotification();
  const [page, setPage] = useState(1);
  const etat = useDonnees(() => listerPreparations({ page, par_page: 10 }), [page]);
  const [encours, setEncours] = useState(null); // `${id_commande}-${id_produit}`
  const [erreur, setErreur] = useState('');

  async function preparer(commande, ligne) {
    setEncours(`${commande.id_commande}-${ligne.id_produit}`);
    setErreur('');
    try {
      const { message } = await preparerProduit(commande.id_commande, ligne.id_produit);
      notifier(message);
      etat.recharger();
    } catch (err) {
      setErreur(err.message);
    } finally {
      setEncours(null);
    }
  }

  return (
    <>
      <PageEntete
        titre="À préparer"
        description="Commandes validées, de la plus ancienne à la plus récente. Une commande est prête quand tous ses produits sont préparés."
        actions={<button type="button" className="bouton" onClick={etat.recharger}>Actualiser</button>}
      />
      <Alerte type="erreur">{erreur}</Alerte>

      <Donnees etat={etat} vide={<section className="panneau"><Vide titre="Aucune commande à préparer.">Les nouvelles commandes validées apparaîtront ici.</Vide></section>}>
        <div className="pile">
          {etat.donnees?.map((c) => {
            const faits = new Set(c.preparations.map((p) => p.id_produit));
            return (
              <section key={c.id_commande} className="panneau">
                <div className="panneau-entete">
                  <div>
                    <h2>
                      <Link to={`/commandes/${c.id_commande}`}>Commande N° {c.id_commande}</Link>
                    </h2>
                    <p>{nomComplet(c.client)} · validée, passée le {dateHeure(c.date_commande)}</p>
                  </div>
                  <Badge ton={faits.size === 0 ? 'neutre' : 'alerte'}>{entier(faits.size)} / {entier(c.lignes.length)} préparé(s)</Badge>
                </div>
                <div className="tableau-conteneur">
                  <table className="tableau">
                    <thead>
                      <tr>
                        <th>Produit</th>
                        <th className="nombre">Quantité</th>
                        <th className="cellule-actions"><span className="sr-only">Action</span></th>
                      </tr>
                    </thead>
                    <tbody>
                      {c.lignes.map((l) => (
                        <tr key={l.id_produit}>
                          <td>
                            <span className="cellule-principale">{l.produit.nom_commercial}</span>
                            <span className="cellule-secondaire">{[l.produit.forme, l.produit.dosage].filter(Boolean).join(' · ')}</span>
                          </td>
                          <td className="nombre cellule-principale">{entier(l.qte_vendue)}</td>
                          <td className="cellule-actions">
                            {faits.has(l.id_produit) ? (
                              <Badge ton="succes">Préparé</Badge>
                            ) : (
                              <button
                                type="button"
                                className="bouton bouton-petit bouton-primaire"
                                disabled={encours !== null}
                                onClick={() => preparer(c, l)}
                              >
                                {encours === `${c.id_commande}-${l.id_produit}` ? 'Enregistrement…' : 'Marquer préparé'}
                              </button>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </section>
            );
          })}
          <Pagination meta={etat.meta} onPage={setPage} />
        </div>
      </Donnees>
    </>
  );
}
