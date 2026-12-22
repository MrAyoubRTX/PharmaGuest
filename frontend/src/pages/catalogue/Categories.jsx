import { useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { useFormulaire, videsEnNull } from '../../hooks/useFormulaire';
import { creerCategorie, listerCategories, modifierCategorie, supprimerCategorie } from '../../services/catalogue';
import { ouTiret } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Champ from '../../components/Champ';
import Modale from '../../components/Modale';
import { ConfirmationSuppression } from '../../components/Confirmation';
import Alerte from '../../components/Alerte';
import { Donnees, Vide } from '../../components/Etats';

export default function Categories() {
  const { aLeRole } = useAuth();
  const gestion = aLeRole('GESTIONNAIRE');
  const etat = useDonnees(listerCategories);
  const [edition, setEdition] = useState(null); // null | {} (création) | catégorie
  const [suppression, setSuppression] = useState(null);
  const { notifier } = useNotification();

  return (
    <>
      <PageEntete
        titre="Catégories"
        description="Classement des produits du catalogue."
        actions={gestion && <button type="button" className="bouton bouton-primaire" onClick={() => setEdition({})}>Nouvelle catégorie</button>}
      />

      <section className="panneau">
        <Donnees etat={etat} vide={<Vide titre="Aucune catégorie.">{gestion && 'Créez la première catégorie pour classer les produits.'}</Vide>}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Libellé</th>
                  <th>Description</th>
                  <th className="nombre">Produits</th>
                  {gestion && <th className="cellule-actions"><span className="sr-only">Actions</span></th>}
                </tr>
              </thead>
              <tbody>
                {etat.donnees?.map((c) => (
                  <tr key={c.id_categorie}>
                    <td className="cellule-principale">{c.libelle}</td>
                    <td className="texte-secondaire">{ouTiret(c.description)}</td>
                    <td className="nombre">{c.nombre_produits}</td>
                    {gestion && (
                      <td className="cellule-actions">
                        <button type="button" className="bouton bouton-discret bouton-petit" onClick={() => setEdition(c)}>Modifier</button>
                        <button
                          type="button"
                          className="bouton bouton-discret bouton-petit bouton-danger"
                          onClick={() => setSuppression(c)}
                          disabled={c.nombre_produits > 0}
                          title={c.nombre_produits > 0 ? 'Une catégorie qui contient des produits ne peut pas être supprimée.' : undefined}
                        >
                          Supprimer
                        </button>
                      </td>
                    )}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
      </section>

      {edition && (
        <FormulaireCategorie
          categorie={edition}
          onFermer={() => setEdition(null)}
          onEnregistre={(message) => {
            setEdition(null);
            notifier(message);
            etat.recharger();
          }}
        />
      )}

      {suppression && (
        <ConfirmationSuppression
          element="cette catégorie"
          nom={suppression.libelle}
          onFermer={() => setSuppression(null)}
          onConfirmer={async () => {
            const { message } = await supprimerCategorie(suppression.id_categorie);
            notifier(message);
            etat.recharger();
          }}
        />
      )}
    </>
  );
}

function FormulaireCategorie({ categorie, onFermer, onEnregistre }) {
  const creation = !categorie.id_categorie;
  const f = useFormulaire({ libelle: categorie.libelle ?? '', description: categorie.description ?? '' });

  async function soumettre(e) {
    e.preventDefault();
    const champs = videsEnNull(f.valeurs);
    const reponse = await f.soumettre(() =>
      creation ? creerCategorie(champs) : modifierCategorie(categorie.id_categorie, champs),
    );
    if (reponse) onEnregistre(reponse.message);
  }

  return (
    <Modale titre={creation ? 'Nouvelle catégorie' : 'Modifier la catégorie'} onFermer={onFermer}>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <Champ formulaire={f} name="libelle" libelle="Libellé" maxLength={80} obligatoire autoFocus aide="Unique, sans tenir compte des majuscules ni des accents." />
        <Champ formulaire={f} name="description" libelle="Description" as="textarea" maxLength={1000} />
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
