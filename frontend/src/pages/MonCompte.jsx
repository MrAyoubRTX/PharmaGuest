import { useAuth } from '../context/AuthContext';
import { useNotification } from '../context/NotificationContext';
import { champsModifies, useFormulaire } from '../hooks/useFormulaire';
import { changerMotDePasse, modifierMonCompte } from '../services/auth';
import { CHAMP_ROLE, ROLES } from '../utils/libelles';
import { date, dateHeure, nomComplet, ouTiret } from '../utils/format';
import PageEntete from '../components/PageEntete';
import Champ from '../components/Champ';
import Alerte from '../components/Alerte';

const hier = () => new Date(Date.now() - 86400000).toISOString().slice(0, 10);

function profilModifiable(u) {
  return {
    email_personnel: u.email_personnel ?? '',
    tel_personnel: u.tel_personnel ?? '',
    adresse_personnel: u.adresse_personnel ?? '',
    date_naissance: u.date_naissance ?? '',
  };
}

export default function MonCompte() {
  const { utilisateur, setUtilisateur } = useAuth();
  const { notifier } = useNotification();
  const champRole = CHAMP_ROLE[utilisateur.role];
  const valeurRole = utilisateur.details_role?.[champRole.cle];

  const initiales = profilModifiable(utilisateur);
  const profil = useFormulaire(initiales);
  const mdp = useFormulaire({ ancien_mot_de_passe: '', nouveau_mot_de_passe: '', nouveau_mot_de_passe_confirmation: '' });

  async function enregistrerProfil(e) {
    e.preventDefault();
    const modifies = champsModifies(profil.valeurs, initiales);
    if (Object.keys(modifies).length === 0) {
      profil.setAlerte('Aucune modification à enregistrer.');
      return;
    }
    // Seule l'adresse peut être effacée (null) ; les autres champs ne peuvent pas être vides.
    if (modifies.adresse_personnel === '') modifies.adresse_personnel = null;
    const reponse = await profil.soumettre(() => modifierMonCompte(modifies));
    if (reponse) {
      setUtilisateur(reponse.data);
      profil.setValeurs(profilModifiable(reponse.data));
      notifier(reponse.message);
    }
  }

  async function enregistrerMotDePasse(e) {
    e.preventDefault();
    const reponse = await mdp.soumettre((v) => changerMotDePasse(v));
    if (reponse) {
      mdp.setValeurs({ ancien_mot_de_passe: '', nouveau_mot_de_passe: '', nouveau_mot_de_passe_confirmation: '' });
      notifier(reponse.message);
    }
  }

  return (
    <>
      <PageEntete titre="Mon compte" description="Vos informations personnelles et votre mot de passe." />

      <div className="grille-principale">
        <div className="pile">
          <section className="panneau">
            <div className="panneau-entete">
              <h2>Coordonnées</h2>
              <p>Seuls ces champs sont modifiables par vous.</p>
            </div>
            <form className="panneau-corps formulaire" onSubmit={enregistrerProfil} noValidate>
              <Alerte type="erreur">{profil.alerte}</Alerte>
              <div className="ligne-champs">
                <Champ formulaire={profil} name="email_personnel" libelle="Adresse e-mail" type="email" maxLength={100} obligatoire />
                <Champ formulaire={profil} name="tel_personnel" libelle="Téléphone" maxLength={20} obligatoire />
              </div>
              <div className="ligne-champs">
                <Champ formulaire={profil} name="date_naissance" libelle="Date de naissance" type="date" max={hier()} />
                <Champ formulaire={profil} name="adresse_personnel" libelle="Adresse" maxLength={200} aide="Laisser vide pour effacer." />
              </div>
              <div className="formulaire-actions">
                <button type="submit" className="bouton bouton-primaire" disabled={profil.envoi}>
                  {profil.envoi ? 'Enregistrement…' : 'Enregistrer'}
                </button>
              </div>
            </form>
          </section>

          <section className="panneau">
            <div className="panneau-entete">
              <h2>Mot de passe</h2>
              <p>Vos autres sessions seront fermées.</p>
            </div>
            <form className="panneau-corps formulaire" onSubmit={enregistrerMotDePasse} noValidate>
              <Alerte type="erreur">{mdp.alerte}</Alerte>
              <Champ formulaire={mdp} name="ancien_mot_de_passe" libelle="Mot de passe actuel" type="password" autoComplete="current-password" obligatoire />
              <div className="ligne-champs">
                <Champ
                  formulaire={mdp}
                  name="nouveau_mot_de_passe"
                  libelle="Nouveau mot de passe"
                  type="password"
                  autoComplete="new-password"
                  minLength={8}
                  aide="8 caractères minimum, avec une majuscule, une minuscule et un chiffre."
                  obligatoire
                />
                <Champ
                  formulaire={mdp}
                  name="nouveau_mot_de_passe_confirmation"
                  libelle="Confirmation"
                  type="password"
                  autoComplete="new-password"
                  obligatoire
                />
              </div>
              <div className="formulaire-actions">
                <button type="submit" className="bouton bouton-primaire" disabled={mdp.envoi}>
                  {mdp.envoi ? 'Modification…' : 'Changer le mot de passe'}
                </button>
              </div>
            </form>
          </section>
        </div>

        <aside className="panneau">
          <div className="panneau-entete">
            <h2>{nomComplet(utilisateur)}</h2>
          </div>
          <dl className="panneau-corps fiche">
            <dt>Rôle</dt>
            <dd>{ROLES[utilisateur.role]}</dd>
            <dt>CIN</dt>
            <dd className="mono">{utilisateur.cin}</dd>
            <dt>Ville</dt>
            <dd>{ouTiret(utilisateur.ville)}</dd>
            <dt>{champRole.libelle}</dt>
            <dd>{champRole.type === 'date' ? date(valeurRole) : ouTiret(valeurRole)}</dd>
            <dt>Compte créé le</dt>
            <dd>{dateHeure(utilisateur.date_creation)}</dd>
          </dl>
          <div className="panneau-pied texte-discret">
            Nom, prénom, CIN, ville et rôle ne sont modifiables que par un administrateur.
          </div>
        </aside>
      </div>
    </>
  );
}
