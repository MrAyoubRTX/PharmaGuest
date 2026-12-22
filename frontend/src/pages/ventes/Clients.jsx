import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useListe } from '../../hooks/useListe';
import { listerClients } from '../../services/ventes';
import { nomComplet, ouTiret } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import { Donnees, Vide } from '../../components/Etats';
import { FormulaireClient } from './communs';

export default function Clients() {
  const navigate = useNavigate();
  const { notifier } = useNotification();
  const liste = useListe(listerClients, { q: '' });
  const [creation, setCreation] = useState(false);
  const ouvrir = (id) => navigate(`/clients/${id}`);

  return (
    <>
      <PageEntete
        titre="Clients"
        description="Patients de la pharmacie, avec leurs ordonnances et leurs achats."
        actions={<button type="button" className="bouton bouton-primaire" onClick={() => setCreation(true)}>Nouveau client</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <input
            type="search"
            className="champ-saisie recherche"
            placeholder="Nom, prénom ou téléphone"
            aria-label="Rechercher un client"
            value={liste.filtres.q}
            onChange={(e) => liste.filtrer('q', e.target.value)}
          />
        </div>
        <Donnees etat={liste} vide={<Vide titre={liste.filtres.q ? 'Aucun client ne correspond.' : 'Aucun client enregistré.'} />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Client</th>
                  <th>Téléphone</th>
                  <th>E-mail</th>
                  <th>Adresse</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((c) => (
                  <tr key={c.id_client} className="ligne-cliquable" onClick={() => ouvrir(c.id_client)}>
                    <td>
                      <button type="button" className="lien-bouton" onClick={() => ouvrir(c.id_client)}>{nomComplet(c)}</button>
                    </td>
                    <td className="mono">{ouTiret(c.tel_client)}</td>
                    <td>{ouTiret(c.email_client)}</td>
                    <td className="texte-secondaire">{ouTiret(c.adresse_client)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {creation && (
        <FormulaireClient
          onFermer={() => setCreation(false)}
          onEnregistre={({ message, data }) => {
            setCreation(false);
            notifier(message);
            ouvrir(data.id_client);
          }}
        />
      )}
    </>
  );
}
