import { useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { useNotification } from '../../context/NotificationContext';
import { useListe } from '../../hooks/useListe';
import { useFormulaire, videsEnNull } from '../../hooks/useFormulaire';
import { creerFournisseur, listerFournisseurs, modifierFournisseur, supprimerFournisseur } from '../../services/catalogue';
import { ouTiret } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Champ from '../../components/Champ';
import Modale from '../../components/Modale';
import { ConfirmationSuppression } from '../../components/Confirmation';
import Alerte from '../../components/Alerte';
import Pagination from '../../components/Pagination';
import { Donnees, Vide } from '../../components/Etats';

export default function Fournisseurs() {
  const { aLeRole } = useAuth();
  const gestion = aLeRole('GESTIONNAIRE');
  const { notifier } = useNotification();
  const liste = useListe(listerFournisseurs, { q: '' });
  const [edition, setEdition] = useState(null);
  const [suppression, setSuppression] = useState(null);

  return (
    <>
      <PageEntete
        titre="Fournisseurs"
        description="Laboratoires et grossistes répartiteurs."
        actions={gestion && <button type="button" className="bouton bouton-primaire" onClick={() => setEdition({})}>Nouveau fournisseur</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <input
            type="search"
            className="champ-saisie recherche"
            placeholder="Rechercher par raison sociale"
            aria-label="Rechercher un fournisseur"
            value={liste.filtres.q}
            onChange={(e) => liste.filtrer('q', e.target.value)}
          />
        </div>

        <Donnees etat={liste} vide={<Vide titre={liste.filtres.q ? 'Aucun fournisseur ne correspond.' : 'Aucun fournisseur enregistré.'} />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Raison sociale</th>
                  <th>Contact</th>
                  <th>Téléphone</th>
                  <th>E-mail</th>
                  <th>Adresse</th>
                  {gestion && <th className="cellule-actions"><span className="sr-only">Actions</span></th>}
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((f) => (
                  <tr key={f.id_fournisseur}>
                    <td className="cellule-principale">{f.raison_sociale}</td>
                    <td>{ouTiret(f.contact)}</td>
                    <td className="mono">{f.tel_fournisseur ? <a href={`tel:${f.tel_fournisseur}`}>{f.tel_fournisseur}</a> : '—'}</td>
                    <td>{f.email_fournisseur ? <a href={`mailto:${f.email_fournisseur}`}>{f.email_fournisseur}</a> : '—'}</td>
                    <td className="texte-secondaire">{ouTiret(f.adresse_fournisseur)}</td>
                    {gestion && (
                      <td className="cellule-actions">
                        <button type="button" className="bouton bouton-discret bouton-petit" onClick={() => setEdition(f)}>Modifier</button>
                        <button type="button" className="bouton bouton-discret bouton-petit bouton-danger" onClick={() => setSuppression(f)}>Supprimer</button>
                      </td>
                    )}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {edition && (
        <FormulaireFournisseur
          fournisseur={edition}
          onFermer={() => setEdition(null)}
          onEnregistre={(message) => {
            setEdition(null);
            notifier(message);
            liste.recharger();
          }}
        />
      )}

      {suppression && (
        <ConfirmationSuppression
          element="ce fournisseur"
          nom={suppression.raison_sociale}
          onFermer={() => setSuppression(null)}
          onConfirmer={async () => {
            const { message } = await supprimerFournisseur(suppression.id_fournisseur);
            notifier(message);
            liste.recharger();
          }}
        >
          <p className="texte-discret mt-2">Impossible dès qu'une commande fournisseur existe, même annulée.</p>
        </ConfirmationSuppression>
      )}
    </>
  );
}

function FormulaireFournisseur({ fournisseur, onFermer, onEnregistre }) {
  const creation = !fournisseur.id_fournisseur;
  const f = useFormulaire({
    raison_sociale: fournisseur.raison_sociale ?? '',
    contact: fournisseur.contact ?? '',
    tel_fournisseur: fournisseur.tel_fournisseur ?? '',
    email_fournisseur: fournisseur.email_fournisseur ?? '',
    adresse_fournisseur: fournisseur.adresse_fournisseur ?? '',
  });

  async function soumettre(e) {
    e.preventDefault();
    const champs = videsEnNull(f.valeurs);
    const reponse = await f.soumettre(() =>
      creation ? creerFournisseur(champs) : modifierFournisseur(fournisseur.id_fournisseur, champs),
    );
    if (reponse) onEnregistre(reponse.message);
  }

  return (
    <Modale titre={creation ? 'Nouveau fournisseur' : 'Modifier le fournisseur'} onFermer={onFermer}>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <Champ formulaire={f} name="raison_sociale" libelle="Raison sociale" maxLength={100} obligatoire autoFocus />
        <div className="ligne-champs">
          <Champ formulaire={f} name="contact" libelle="Interlocuteur" maxLength={100} />
          <Champ formulaire={f} name="tel_fournisseur" libelle="Téléphone" type="tel" maxLength={20} />
        </div>
        <Champ formulaire={f} name="email_fournisseur" libelle="E-mail" type="email" maxLength={100} />
        <Champ formulaire={f} name="adresse_fournisseur" libelle="Adresse" maxLength={200} />
        <div className="formulaire-actions">
          <button type="button" className="bouton" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton bouton-primaire" disabled={f.envoi}>
            {f.envoi ? 'Enregistrement…' : 'Enregistrer'}
          </button>
        </div>
      </form>
    </Modale>
  );
}
