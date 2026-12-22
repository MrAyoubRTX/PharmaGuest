import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { useListe } from '../../hooks/useListe';
import { listerCommandes } from '../../services/ventes';
import { STATUTS_COMMANDE, options } from '../../utils/libelles';
import { dateHeure, montant, nomComplet } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Onglets from '../../components/Onglets';
import { Statut } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';

const ONGLETS = [{ valeur: '', libelle: 'Toutes' }, ...options(STATUTS_COMMANDE)];

export default function Commandes() {
  const navigate = useNavigate();
  const { aLeRole } = useAuth();
  const liste = useListe(listerCommandes, { statut: '', date: '' });
  const ouvrir = (id) => navigate(`/commandes/${id}`);

  return (
    <>
      <PageEntete
        titre="Commandes"
        description="Ventes au comptoir, de la plus récente à la plus ancienne."
        actions={aLeRole('PHARMACIEN') && <button type="button" className="bouton bouton-primaire" onClick={() => navigate('/ventes/nouvelle')}>Nouvelle vente</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <Onglets libelle="Statut" options={ONGLETS} valeur={liste.filtres.statut} onChange={(s) => liste.filtrer('statut', s)} />
          <input
            type="date"
            className="champ-saisie"
            aria-label="Jour de la commande"
            value={liste.filtres.date}
            onChange={(e) => liste.filtrer('date', e.target.value)}
          />
          {liste.filtres.date && (
            <button type="button" className="bouton bouton-discret bouton-petit" onClick={() => liste.filtrer('date', '')}>Tous les jours</button>
          )}
        </div>
        <Donnees etat={liste} vide={<Vide titre="Aucune commande pour ces critères." />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>N°</th>
                  <th>Date</th>
                  <th>Client</th>
                  <th className="nombre">Montant</th>
                  <th>Statut</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((c) => (
                  <tr key={c.id_commande} className="ligne-cliquable" onClick={() => ouvrir(c.id_commande)}>
                    <td className="mono">
                      <button type="button" className="lien-bouton" onClick={() => ouvrir(c.id_commande)}>{c.id_commande}</button>
                    </td>
                    <td className="mono">{dateHeure(c.date_commande)}</td>
                    <td className="cellule-principale">{nomComplet(c.client)}</td>
                    <td className="nombre">
                      {c.statut_commande === 'EN_ATTENTE' || c.statut_commande === 'ANNULEE' ? <span className="texte-discret">—</span> : montant(c.montant_commande)}
                    </td>
                    <td><Statut statuts={STATUTS_COMMANDE} valeur={c.statut_commande} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>
    </>
  );
}
