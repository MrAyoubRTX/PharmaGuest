import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useListe } from '../../hooks/useListe';
import { useFormulaire, videsEnNull } from '../../hooks/useFormulaire';
import { creerMembre, listerPersonnel } from '../../services/personnel';
import { CHAMP_ROLE, ROLES, options } from '../../utils/libelles';
import { nomComplet } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Onglets from '../../components/Onglets';
import Modale from '../../components/Modale';
import Champ from '../../components/Champ';
import Alerte from '../../components/Alerte';
import { Badge, Etiquette } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';

const STATUTS = [
  { valeur: '', libelle: 'Tous' },
  { valeur: '1', libelle: 'Actifs' },
  { valeur: '0', libelle: 'Désactivés' },
];

export function StatutCompte({ actif }) {
  return actif ? <Badge ton="succes">Actif</Badge> : <Badge ton="neutre">Désactivé</Badge>;
}

export default function Personnel() {
  const navigate = useNavigate();
  const { notifier } = useNotification();
  const liste = useListe(listerPersonnel, { q: '', role: '', actif: '' });
  const [creation, setCreation] = useState(false);

  return (
    <>
      <PageEntete
        titre="Personnel"
        description="Comptes des membres de la pharmacie. Un compte n'est jamais supprimé : il se désactive."
        actions={<button type="button" className="bouton bouton-primaire" onClick={() => setCreation(true)}>Nouveau compte</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <input
            type="search"
            className="champ-saisie recherche"
            placeholder="CIN, nom, prénom ou e-mail"
            aria-label="Rechercher un membre"
            value={liste.filtres.q}
            onChange={(e) => liste.filtrer('q', e.target.value)}
          />
          <select className="champ-saisie" aria-label="Rôle" value={liste.filtres.role} onChange={(e) => liste.filtrer('role', e.target.value)}>
            <option value="">Tous les rôles</option>
            {options(ROLES).map((o) => <option key={o.valeur} value={o.valeur}>{o.libelle}</option>)}
          </select>
          <Onglets libelle="Statut du compte" options={STATUTS} valeur={liste.filtres.actif} onChange={(v) => liste.filtrer('actif', v)} />
        </div>

        <Donnees etat={liste} vide={<Vide titre="Aucun membre ne correspond à ces critères." />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Nom</th>
                  <th>CIN</th>
                  <th>Rôle</th>
                  <th>E-mail</th>
                  <th>Téléphone</th>
                  <th>Compte</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((m) => (
                  <tr key={m.cin} className="ligne-cliquable" onClick={() => navigate(`/personnel/${encodeURIComponent(m.cin)}`)}>
                    <td>
                      <button type="button" className="lien-bouton" onClick={() => navigate(`/personnel/${encodeURIComponent(m.cin)}`)}>
                        {nomComplet(m)}
                      </button>
                      <span className="cellule-secondaire">{m.ville}</span>
                    </td>
                    <td className="mono">{m.cin}</td>
                    <td><Etiquette>{ROLES[m.role]}</Etiquette></td>
                    <td>{m.email_personnel}</td>
                    <td className="mono">{m.tel_personnel}</td>
                    <td><StatutCompte actif={m.actif} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {creation && (
        <FormulaireCreation
          onFermer={() => setCreation(false)}
          onEnregistre={({ message, data }) => {
            setCreation(false);
            notifier(message);
            navigate(`/personnel/${encodeURIComponent(data.cin)}`);
          }}
        />
      )}
    </>
  );
}

const hier = () => new Date(Date.now() - 86400000).toISOString().slice(0, 10);

function FormulaireCreation({ onFermer, onEnregistre }) {
  const f = useFormulaire({
    role: 'PHARMACIEN',
    cin: '',
    nom_personnel: '',
    prenom_personnel: '',
    date_naissance: '',
    ville: '',
    adresse_personnel: '',
    tel_personnel: '',
    email_personnel: '',
    mot_de_passe: '',
    mot_de_passe_confirmation: '',
    champ_role: '',
  });
  const champRole = CHAMP_ROLE[f.valeurs.role];

  async function soumettre(e) {
    e.preventDefault();
    const { champ_role, ...reste } = f.valeurs;
    // Seul le champ propre au rôle choisi est envoyé (un champ d'un autre rôle est refusé).
    const champs = videsEnNull({ ...reste, cin: reste.cin.toUpperCase().replace(/\s/g, ''), [champRole.cle]: champ_role });
    const reponse = await f.soumettre(() => creerMembre(champs));
    if (reponse) onEnregistre(reponse);
  }

  // Les erreurs du champ de rôle arrivent sous sa clé réelle (date_nomination…).
  const formulaireRole = { ...f, erreurs: { ...f.erreurs, champ_role: f.erreurs[champRole.cle] } };

  return (
    <Modale titre="Nouveau compte" onFermer={onFermer} large>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="ligne-champs">
          <Champ
            formulaire={f}
            name="role"
            libelle="Rôle"
            as="select"
            options={options(ROLES)}
            obligatoire
            aide="Le rôle ne pourra plus être modifié."
            onChange={(e) => f.setValeurs((v) => ({ ...v, role: e.target.value, champ_role: '' }))}
          />
          <Champ formulaire={f} name="cin" libelle="CIN" maxLength={12} obligatoire aide="1 ou 2 lettres puis des chiffres, ex. BK456789." />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="prenom_personnel" libelle="Prénom" maxLength={50} obligatoire />
          <Champ formulaire={f} name="nom_personnel" libelle="Nom" maxLength={50} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="email_personnel" libelle="E-mail (identifiant de connexion)" type="email" maxLength={100} obligatoire />
          <Champ formulaire={f} name="tel_personnel" libelle="Téléphone" type="tel" maxLength={20} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="date_naissance" libelle="Date de naissance" type="date" max={hier()} obligatoire />
          <Champ formulaire={f} name="ville" libelle="Ville" maxLength={50} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="adresse_personnel" libelle="Adresse" maxLength={200} />
          <Champ formulaire={formulaireRole} name="champ_role" libelle={champRole.libelle} type={champRole.type} maxLength={champRole.max} />
        </div>
        <div className="ligne-champs">
          <Champ
            formulaire={f}
            name="mot_de_passe"
            libelle="Mot de passe initial"
            type="password"
            autoComplete="new-password"
            obligatoire
            aide="8 caractères minimum, avec une majuscule, une minuscule et un chiffre."
          />
          <Champ formulaire={f} name="mot_de_passe_confirmation" libelle="Confirmation" type="password" autoComplete="new-password" obligatoire />
        </div>
        <div className="formulaire-actions">
          <button type="button" className="bouton" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton bouton-primaire" disabled={f.envoi}>
            {f.envoi ? 'Création…' : 'Créer le compte'}
          </button>
        </div>
      </form>
    </Modale>
  );
}
