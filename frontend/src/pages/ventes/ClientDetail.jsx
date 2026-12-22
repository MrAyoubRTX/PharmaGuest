import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { lireClient } from '../../services/ventes';
import { STATUTS_COMMANDE, STATUTS_ORDONNANCE } from '../../utils/libelles';
import { date, dateHeure, montant, nomComplet, ouTiret } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import { Statut } from '../../components/Badge';
import { Chargement, Erreur, Vide } from '../../components/Etats';
import { FormulaireClient, FormulaireOrdonnance } from './communs';
import { VerificationOrdonnance } from './Ordonnances';

export default function ClientDetail() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { notifier } = useNotification();
  const etat = useDonnees(() => lireClient(id), [id]);
  const [fenetre, setFenetre] = useState(null); // 'modifier' | 'ordonnance' | { verifier: ordonnance }
  const c = etat.donnees;

  if (etat.chargement && !c) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;

  function apres(message) {
    setFenetre(null);
    notifier(message);
    etat.recharger();
  }

  return (
    <>
      <PageEntete
        fil={[{ libelle: 'Clients', vers: '/clients' }, { libelle: nomComplet(c) }]}
        titre={nomComplet(c)}
        actions={
          <>
            <button type="button" className="bouton" onClick={() => setFenetre('modifier')}>Modifier</button>
            <button type="button" className="bouton bouton-primaire" onClick={() => navigate(`/ventes/nouvelle?client=${c.id_client}`)}>
              Nouvelle vente
            </button>
          </>
        }
      />

      <div className="grille-principale">
        <div className="pile">
          <section className="panneau">
            <div className="panneau-entete">
              <h2>Ordonnances</h2>
              <button type="button" className="bouton bouton-petit" onClick={() => setFenetre('ordonnance')}>Nouvelle ordonnance</button>
            </div>
            {c.ordonnances.length === 0 ? (
              <Vide titre="Aucune ordonnance." />
            ) : (
              <div className="tableau-conteneur">
                <table className="tableau">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Médecin</th>
                      <th>Statut</th>
                      <th className="cellule-actions"><span className="sr-only">Action</span></th>
                    </tr>
                  </thead>
                  <tbody>
                    {c.ordonnances.map((o) => (
                      <tr key={o.id_ordonnance}>
                        <td className="mono">{date(o.date_ordonnance)}</td>
                        <td>{o.medecin_prescripteur}</td>
                        <td><Statut statuts={STATUTS_ORDONNANCE} valeur={o.statut_ordonnance} /></td>
                        <td className="cellule-actions">
                          {o.statut_ordonnance === 'EN_ATTENTE' && (
                            <button type="button" className="bouton bouton-petit" onClick={() => setFenetre({ verifier: o })}>Vérifier</button>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>

          <section className="panneau">
            <div className="panneau-entete"><h2>Achats</h2></div>
            {c.commandes.length === 0 ? (
              <Vide titre="Aucun achat." />
            ) : (
              <div className="tableau-conteneur">
                <table className="tableau">
                  <thead>
                    <tr>
                      <th>N°</th>
                      <th>Date</th>
                      <th className="nombre">Montant</th>
                      <th>Statut</th>
                    </tr>
                  </thead>
                  <tbody>
                    {c.commandes.map((cmd) => (
                      <tr key={cmd.id_commande}>
                        <td className="mono"><Link to={`/commandes/${cmd.id_commande}`}>{cmd.id_commande}</Link></td>
                        <td className="mono">{dateHeure(cmd.date_commande)}</td>
                        <td className="nombre">{cmd.statut_commande === 'EN_ATTENTE' ? '—' : montant(cmd.montant_commande)}</td>
                        <td><Statut statuts={STATUTS_COMMANDE} valeur={cmd.statut_commande} /></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>
        </div>

        <aside className="panneau">
          <div className="panneau-entete"><h2>Coordonnées</h2></div>
          <dl className="panneau-corps fiche">
            <dt>Téléphone</dt>
            <dd className="mono">{ouTiret(c.tel_client)}</dd>
            <dt>E-mail</dt>
            <dd>{ouTiret(c.email_client)}</dd>
            <dt>Adresse</dt>
            <dd>{ouTiret(c.adresse_client)}</dd>
          </dl>
        </aside>
      </div>

      {fenetre === 'modifier' && (
        <FormulaireClient client={c} onFermer={() => setFenetre(null)} onEnregistre={({ message }) => apres(message)} />
      )}
      {fenetre === 'ordonnance' && (
        <FormulaireOrdonnance clientInitial={c} onFermer={() => setFenetre(null)} onEnregistre={({ message }) => apres(message)} />
      )}
      {fenetre?.verifier && (
        <VerificationOrdonnance ordonnance={fenetre.verifier} onFermer={() => setFenetre(null)} onVerifiee={apres} />
      )}
    </>
  );
}
