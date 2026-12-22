import { useState } from 'react';
import { useParams } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { champsModifies, useFormulaire } from '../../hooks/useFormulaire';
import { activerMembre, desactiverMembre, lireMembre, modifierMembre, reinitialiserMotDePasse } from '../../services/personnel';
import { CHAMP_ROLE, ROLES } from '../../utils/libelles';
import { date, dateHeure, nomComplet, ouTiret } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Modale from '../../components/Modale';
import Confirmation from '../../components/Confirmation';
import Champ from '../../components/Champ';
import Alerte from '../../components/Alerte';
import { Chargement, Erreur } from '../../components/Etats';
import { StatutCompte } from './Personnel';

export default function MembreDetail() {
  const { cin } = useParams();
  const { utilisateur } = useAuth();
  const { notifier } = useNotification();
  const etat = useDonnees(() => lireMembre(cin), [cin]);
  const [fenetre, setFenetre] = useState(null); // 'modifier' | 'activation' | 'mot-de-passe'
  const m = etat.donnees;

  if (etat.chargement && !m) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;

  const champRole = CHAMP_ROLE[m.role];
  const valeurRole = m.details_role?.[champRole.cle];
  const soiMeme = m.cin === utilisateur.cin;

  function apres(message) {
    setFenetre(null);
    notifier(message);
    etat.recharger();
  }

  return (
    <>
      <PageEntete
        fil={[{ libelle: 'Personnel', vers: '/personnel' }, { libelle: nomComplet(m) }]}
        titre={nomComplet(m)}
        description={`${ROLES[m.role]} · CIN ${m.cin}`}
        actions={
          <>
            <button type="button" className="bouton" onClick={() => setFenetre('mot-de-passe')}>Réinitialiser le mot de passe</button>
            <button type="button" className={`bouton ${m.actif ? 'bouton-danger' : ''}`} onClick={() => setFenetre('activation')}>
              {m.actif ? 'Désactiver' : 'Réactiver'}
            </button>
            <button type="button" className="bouton bouton-primaire" onClick={() => setFenetre('modifier')}>Modifier</button>
          </>
        }
      />

      <div className="grille-principale">
        <section className="panneau">
          <div className="panneau-entete"><h2>Informations</h2></div>
          <dl className="panneau-corps fiche">
            <dt>Prénom et nom</dt>
            <dd>{nomComplet(m)}</dd>
            <dt>E-mail</dt>
            <dd>{m.email_personnel}</dd>
            <dt>Téléphone</dt>
            <dd className="mono">{m.tel_personnel}</dd>
            <dt>Date de naissance</dt>
            <dd>{date(m.date_naissance)}</dd>
            <dt>Ville</dt>
            <dd>{m.ville}</dd>
            <dt>Adresse</dt>
            <dd>{ouTiret(m.adresse_personnel)}</dd>
            <dt>{champRole.libelle}</dt>
            <dd>{champRole.type === 'date' ? date(valeurRole) : ouTiret(valeurRole)}</dd>
          </dl>
        </section>
        <aside className="panneau">
          <div className="panneau-entete"><h2>Compte</h2></div>
          <dl className="panneau-corps fiche">
            <dt>Statut</dt>
            <dd><StatutCompte actif={m.actif} /></dd>
            <dt>Rôle</dt>
            <dd>{ROLES[m.role]}</dd>
            <dt>Créé le</dt>
            <dd>{dateHeure(m.date_creation)}</dd>
          </dl>
          <div className="panneau-pied texte-discret">
            La désactivation et la réinitialisation du mot de passe ferment toutes les sessions du membre.
          </div>
        </aside>
      </div>

      {fenetre === 'modifier' && <FormulaireModification membre={m} onFermer={() => setFenetre(null)} onEnregistre={apres} />}
      {fenetre === 'mot-de-passe' && <FormulaireMotDePasse membre={m} onFermer={() => setFenetre(null)} onEnregistre={apres} />}
      {fenetre === 'activation' && (
        <Confirmation
          titre={m.actif ? 'Désactiver le compte' : 'Réactiver le compte'}
          libelle={m.actif ? 'Désactiver' : 'Réactiver'}
          danger={m.actif}
          onFermer={() => setFenetre(null)}
          onConfirmer={async () => {
            const { message } = await (m.actif ? desactiverMembre(m.cin) : activerMembre(m.cin));
            notifier(message);
            etat.recharger();
          }}
        >
          {m.actif ? (
            <>
              <p>{nomComplet(m)} ne pourra plus se connecter et sera déconnecté immédiatement.</p>
              {soiMeme && <p className="texte-alerte">Il s'agit de votre propre compte : vous serez déconnecté.</p>}
            </>
          ) : (
            <p>{nomComplet(m)} pourra de nouveau se connecter.</p>
          )}
        </Confirmation>
      )}
    </>
  );
}

const hier = () => new Date(Date.now() - 86400000).toISOString().slice(0, 10);

function FormulaireModification({ membre, onFermer, onEnregistre }) {
  const champRole = CHAMP_ROLE[membre.role];
  const initiales = {
    nom_personnel: membre.nom_personnel ?? '',
    prenom_personnel: membre.prenom_personnel ?? '',
    email_personnel: membre.email_personnel ?? '',
    tel_personnel: membre.tel_personnel ?? '',
    date_naissance: membre.date_naissance ?? '',
    ville: membre.ville ?? '',
    adresse_personnel: membre.adresse_personnel ?? '',
    [champRole.cle]: membre.details_role?.[champRole.cle] ?? '',
  };
  const f = useFormulaire(initiales);

  async function soumettre(e) {
    e.preventDefault();
    // Modification partielle : seuls les champs changés ; l'adresse et le champ du rôle peuvent être vidés (null).
    const modifies = champsModifies(f.valeurs, initiales);
    if (Object.keys(modifies).length === 0) {
      f.setAlerte('Aucune modification à enregistrer.');
      return;
    }
    for (const cle of ['adresse_personnel', champRole.cle]) {
      if (modifies[cle] === '') modifies[cle] = null;
    }
    const reponse = await f.soumettre(() => modifierMembre(membre.cin, modifies));
    if (reponse) onEnregistre(reponse.message);
  }

  return (
    <Modale titre="Modifier le membre" onFermer={onFermer} large>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="ligne-champs">
          <Champ formulaire={f} name="prenom_personnel" libelle="Prénom" maxLength={50} obligatoire />
          <Champ formulaire={f} name="nom_personnel" libelle="Nom" maxLength={50} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="email_personnel" libelle="E-mail" type="email" maxLength={100} obligatoire />
          <Champ formulaire={f} name="tel_personnel" libelle="Téléphone" type="tel" maxLength={20} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="date_naissance" libelle="Date de naissance" type="date" max={hier()} obligatoire />
          <Champ formulaire={f} name="ville" libelle="Ville" maxLength={50} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="adresse_personnel" libelle="Adresse" maxLength={200} />
          <Champ formulaire={f} name={champRole.cle} libelle={champRole.libelle} type={champRole.type} maxLength={champRole.max} />
        </div>
        <p className="texte-discret">Le CIN et le rôle ne sont pas modifiables.</p>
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

function FormulaireMotDePasse({ membre, onFermer, onEnregistre }) {
  const f = useFormulaire({ mot_de_passe: '', mot_de_passe_confirmation: '' });

  async function soumettre(e) {
    e.preventDefault();
    const reponse = await f.soumettre((v) => reinitialiserMotDePasse(membre.cin, v));
    if (reponse) onEnregistre(reponse.message);
  }

  return (
    <Modale titre="Réinitialiser le mot de passe" onFermer={onFermer}>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <p className="texte-secondaire">
          Communiquez le nouveau mot de passe à {nomComplet(membre)} : toutes ses sessions seront fermées.
        </p>
        <Champ
          formulaire={f}
          name="mot_de_passe"
          libelle="Nouveau mot de passe"
          type="password"
          autoComplete="new-password"
          obligatoire
          autoFocus
          aide="8 caractères minimum, avec une majuscule, une minuscule et un chiffre."
        />
        <Champ formulaire={f} name="mot_de_passe_confirmation" libelle="Confirmation" type="password" autoComplete="new-password" obligatoire />
        <div className="formulaire-actions">
          <button type="button" className="bouton" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton bouton-primaire" disabled={f.envoi}>
            {f.envoi ? 'Réinitialisation…' : 'Réinitialiser'}
          </button>
        </div>
      </form>
    </Modale>
  );
}
