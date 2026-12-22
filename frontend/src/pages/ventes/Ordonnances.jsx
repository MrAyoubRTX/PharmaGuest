import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useListe } from '../../hooks/useListe';
import { listerOrdonnances, verifierOrdonnance } from '../../services/ventes';
import { STATUTS_ORDONNANCE, options } from '../../utils/libelles';
import { date, nomComplet } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Onglets from '../../components/Onglets';
import Modale from '../../components/Modale';
import Alerte from '../../components/Alerte';
import { Statut } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';
import { FormulaireOrdonnance } from './communs';

const ONGLETS = [...options(STATUTS_ORDONNANCE), { valeur: '', libelle: 'Toutes' }];

/** Décision définitive du pharmacien sur une ordonnance à vérifier (O14, RG73). */
export function VerificationOrdonnance({ ordonnance, onFermer, onVerifiee }) {
  const [envoi, setEnvoi] = useState(false);
  const [erreur, setErreur] = useState('');

  async function decider(statut) {
    setEnvoi(true);
    setErreur('');
    try {
      const { message } = await verifierOrdonnance(ordonnance.id_ordonnance, statut);
      onVerifiee(message);
    } catch (err) {
      setErreur(err.message);
      setEnvoi(false);
    }
  }

  return (
    <Modale
      titre="Vérifier l'ordonnance"
      onFermer={onFermer}
      pied={
        <>
          <button type="button" className="bouton bouton-danger" onClick={() => decider('REFUSEE')} disabled={envoi}>Refuser</button>
          <button type="button" className="bouton bouton-primaire" onClick={() => decider('ACCEPTEE')} disabled={envoi}>Accepter</button>
        </>
      }
    >
      <Alerte type="erreur">{erreur}</Alerte>
      <dl className="fiche">
        <dt>Médecin</dt>
        <dd>{ordonnance.medecin_prescripteur}</dd>
        <dt>Date</dt>
        <dd>{date(ordonnance.date_ordonnance)}</dd>
        {ordonnance.client && (
          <>
            <dt>Client</dt>
            <dd>{nomComplet(ordonnance.client)}</dd>
          </>
        )}
      </dl>
      <p className="texte-secondaire mt-4">La décision est définitive et votre nom sera enregistré.</p>
    </Modale>
  );
}

export default function Ordonnances() {
  const { notifier } = useNotification();
  const liste = useListe(listerOrdonnances, { statut: 'EN_ATTENTE' });
  const [creation, setCreation] = useState(false);
  const [verification, setVerification] = useState(null);

  return (
    <>
      <PageEntete
        titre="Ordonnances"
        description="Une ordonnance acceptée de moins de 3 mois justifie une seule vente."
        actions={<button type="button" className="bouton bouton-primaire" onClick={() => setCreation(true)}>Nouvelle ordonnance</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <Onglets libelle="Statut" options={ONGLETS} valeur={liste.filtres.statut} onChange={(s) => liste.filtrer('statut', s)} />
        </div>
        <Donnees
          etat={liste}
          vide={<Vide titre={liste.filtres.statut === 'EN_ATTENTE' ? 'Aucune ordonnance à vérifier.' : 'Aucune ordonnance.'} />}
        >
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Client</th>
                  <th>Médecin prescripteur</th>
                  <th>Statut</th>
                  <th className="cellule-actions"><span className="sr-only">Action</span></th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((o) => (
                  <tr key={o.id_ordonnance}>
                    <td className="mono">{date(o.date_ordonnance)}</td>
                    <td><Link to={`/clients/${o.id_client}`}>{nomComplet(o.client)}</Link></td>
                    <td>{o.medecin_prescripteur}</td>
                    <td><Statut statuts={STATUTS_ORDONNANCE} valeur={o.statut_ordonnance} /></td>
                    <td className="cellule-actions">
                      {o.statut_ordonnance === 'EN_ATTENTE' && (
                        <button type="button" className="bouton bouton-petit" onClick={() => setVerification(o)}>Vérifier</button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {creation && (
        <FormulaireOrdonnance
          onFermer={() => setCreation(false)}
          onEnregistre={({ message }) => {
            setCreation(false);
            notifier(message);
            liste.recharger();
          }}
        />
      )}
      {verification && (
        <VerificationOrdonnance
          ordonnance={verification}
          onFermer={() => setVerification(null)}
          onVerifiee={(message) => {
            setVerification(null);
            notifier(message);
            liste.recharger();
          }}
        />
      )}
    </>
  );
}
