import { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Activity, CircleCheck, Clock, Database, Hourglass, KeyRound, PackageCheck, ShieldCheck, ShoppingBag, ShoppingCart, UserCheck, UserX,
} from 'lucide-react';
import { useDonnees } from '../../hooks/useDonnees';
import { listerCommandes } from '../../services/ventes';
import { lireCommandesParStatut, lireComptes, lireSysteme, listerPersonnel, listerSessions } from '../../services/personnel';
import { ROLES, STATUTS_COMMANDE } from '../../utils/libelles';
import { aujourdhui, dateHeure, entier, montant, nomComplet } from '../../utils/format';
import CarteStat from '../../components/CarteStat';
import { BarresEmpilees, BarresHorizontales, Colonnes } from '../../components/Graphiques';
import { Statut } from '../../components/Badge';
import { Chargement, Erreur, Vide } from '../../components/Etats';

/*
 * Tableau de bord de l'administrateur : uniquement des données renvoyées par l'API.
 *  - /systeme/commandes : nombre de commandes par statut (total et du jour) ;
 *  - /systeme/comptes   : comptes par rôle, actifs, sessions valides ;
 *  - /systeme           : contrôle des déclencheurs de la base ;
 *  - /commandes         : évolution sur la période (calculée ici, page par page) et commandes récentes ;
 *  - /systeme/sessions et /personnel : activité récente.
 * Clients, factures, mouvements et stock ne sont pas accessibles à ce rôle (routes/api.php).
 */

const PERIODES = [
  { cle: 'jour', libelle: "Aujourd'hui", jours: 1 },
  { cle: '7', libelle: '7 jours', jours: 7 },
  { cle: '30', libelle: '30 jours', jours: 30 },
];

// Statuts dont le montant compte comme « vendu » (la commande a été validée).
const STATUTS_VENDUS = ['VALIDEE', 'PREPAREE', 'REMISE'];
const PAGES_MAX = 10; // au plus 1 000 commandes lues pour le graphique de période
const RECENTS = 5;

const libelleStatut = (statut) => STATUTS_COMMANDE[statut]?.libelle ?? statut;

export default function TableauAdmin() {
  const commandes = useDonnees(() => lireCommandesParStatut());
  const comptes = useDonnees(() => lireComptes());
  const systeme = useDonnees(() => lireSysteme());

  return (
    <div className="pile">
      <CartesAdmin commandes={commandes} comptes={comptes} systeme={systeme} />

      <EvolutionCommandes />

      <div className="grille-2">
        <section className="panneau">
          <div className="panneau-entete">
            <h2>Commandes par statut</h2>
            <Link to="/commandes">Voir les commandes</Link>
          </div>
          <div className="panneau-corps">
            <Contenu etat={commandes}>
              {(c) => (
                <BarresHorizontales
                  libelleValeur="Commandes"
                  format={entier}
                  donnees={Object.entries(c.par_statut).map(([statut, v]) => ({ libelle: libelleStatut(statut), valeur: v.total }))}
                />
              )}
            </Contenu>
          </div>
        </section>

        <section className="panneau">
          <div className="panneau-entete">
            <h2>Personnel par rôle</h2>
            <Link to="/personnel">Gérer le personnel</Link>
          </div>
          <div className="panneau-corps">
            <Contenu etat={comptes}>
              {(k) => (
                <BarresEmpilees
                  legende={['Actifs', 'Désactivés']}
                  donnees={Object.entries(k.par_role).map(([role, v]) => ({ libelle: ROLES[role] ?? role, principal: v.actifs, complement: v.inactifs }))}
                />
              )}
            </Contenu>
          </div>
        </section>
      </div>

      <ActiviteRecente />

      <p className="texte-discret note-admin">
        Les clients, factures, mouvements et niveaux de stock ne sont pas accessibles au rôle administrateur :
        ils n'apparaissent donc pas dans ce tableau de bord.
      </p>
    </div>
  );
}

/** Affiche le chargement, l'erreur ou le contenu (fonction appelée avec les données). */
function Contenu({ etat, children }) {
  if (etat.chargement && !etat.donnees) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;
  return children(etat.donnees);
}

/* ---------- Cartes ---------- */

function CartesAdmin({ commandes, comptes, systeme }) {
  const c = commandes.donnees;
  const k = comptes.donnees;
  const declencheurs = systeme.donnees?.base_de_donnees?.declencheurs;
  const statut = (s) => c?.par_statut?.[s];
  const duJour = (v) => (v ? `${entier(v.aujourdhui)} aujourd'hui` : undefined);
  const attente = '…';

  if (commandes.erreur && comptes.erreur) return <Erreur message={commandes.erreur} onReessayer={() => { commandes.recharger(); comptes.recharger(); }} />;

  return (
    <div className="cartes-stat">
      <CarteStat titre="Commandes" icone={ShoppingCart} valeur={c ? entier(c.total) : attente} complement={c && duJour(c)} />
      <CarteStat titre="En attente" icone={Hourglass} valeur={c ? entier(statut('EN_ATTENTE')?.total ?? 0) : attente} complement={c && duJour(statut('EN_ATTENTE'))} />
      <CarteStat titre="Validées" icone={CircleCheck} valeur={c ? entier(statut('VALIDEE')?.total ?? 0) : attente} complement={c && duJour(statut('VALIDEE'))} />
      <CarteStat titre="Préparées" icone={PackageCheck} valeur={c ? entier(statut('PREPAREE')?.total ?? 0) : attente} complement={c && duJour(statut('PREPAREE'))} />
      <CarteStat titre="Remises" icone={ShoppingBag} valeur={c ? entier(statut('REMISE')?.total ?? 0) : attente} complement={c && duJour(statut('REMISE'))} />
      <CarteStat titre="Comptes actifs" icone={UserCheck} valeur={k ? entier(k.actifs) : attente} complement={k && `sur ${entier(k.total)} comptes`} />
      <CarteStat titre="Comptes désactivés" icone={UserX} valeur={k ? entier(k.inactifs) : attente} complement={k && `${entier(k.administrateurs_actifs)} administrateur(s) actif(s)`} />
      <CarteStat titre="Sessions ouvertes" icone={KeyRound} valeur={k ? entier(k.sessions_valides) : attente} complement="jetons valides" />
      <CarteStat
        titre="Base de données"
        icone={Database}
        valeur={declencheurs ? `${entier(declencheurs.presents)} / ${entier(declencheurs.attendus)}` : attente}
        complement={declencheurs ? (declencheurs.presents === declencheurs.attendus ? 'déclencheurs en place' : 'déclencheurs manquants') : undefined}
      />
    </div>
  );
}

/* ---------- Évolution sur la période ---------- */

/** Lit les commandes les plus récentes jusqu'au début de la période (liste triée par date décroissante). */
async function commandesDepuis(debut) {
  const instant = (iso) => Date.parse(iso);
  const depuis = instant(debut);
  const recentes = (liste) => liste.filter((c) => instant(c.date_commande) >= depuis);
  const lues = [];
  let partiel = false;
  for (let page = 1; page <= PAGES_MAX; page++) {
    const { data, meta } = await listerCommandes({ par_page: 100, page });
    lues.push(...data);
    const plusAncienne = data[data.length - 1]?.date_commande;
    const fin = !meta || page >= meta.derniere_page || !plusAncienne || instant(plusAncienne) < depuis;
    if (fin) return { commandes: recentes(lues), partiel };
    if (page === PAGES_MAX) partiel = true;
  }
  return { commandes: recentes(lues), partiel };
}

/** Intervalles de la période : par heure pour aujourd'hui, par jour sinon (dates UTC, comme le serveur). */
function intervalles(periode) {
  const jour = aujourdhui();
  if (periode.jours === 1) {
    return Array.from({ length: 24 }, (_, h) => {
      const hh = String(h).padStart(2, '0');
      return { cle: `${jour}T${hh}`, libelle: `${hh} h – ${String(h + 1).padStart(2, '0')} h (UTC)`, court: `${hh}h` };
    });
  }
  const base = Date.parse(`${jour}T00:00:00Z`);
  return Array.from({ length: periode.jours }, (_, i) => {
    const d = new Date(base - (periode.jours - 1 - i) * 86400000).toISOString().slice(0, 10);
    const [, m, j] = d.split('-');
    return { cle: d, libelle: `${j}/${m}/${d.slice(0, 4)}`, court: `${j}/${m}` };
  });
}

// L'API renvoie les dates en ISO avec fuseau ; on ramène en UTC pour grouper.
const cleUtc = (iso, parHeure) => new Date(iso).toISOString().slice(0, parHeure ? 13 : 10);

function EvolutionCommandes() {
  const [periode, setPeriode] = useState(PERIODES[1]);
  const [mesure, setMesure] = useState('nombre');
  const cases = intervalles(periode);
  const debut = new Date(Date.parse(`${cases[0].cle.slice(0, 10)}T00:00:00Z`)).toISOString();
  const etat = useDonnees(() => commandesDepuis(debut).then((r) => ({ data: r })), [periode.cle]);

  const resultat = etat.donnees;
  let donnees = [];
  let resume = null;
  if (resultat) {
    const parHeure = periode.jours === 1;
    const totaux = new Map(cases.map((c) => [c.cle, 0]));
    let nombre = 0;
    let vendu = 0;
    for (const commande of resultat.commandes) {
      const cle = cleUtc(commande.date_commande, parHeure);
      if (!totaux.has(cle)) continue;
      const compte = STATUTS_VENDUS.includes(commande.statut_commande);
      const valeur = mesure === 'nombre' ? 1 : compte ? Number(commande.montant_commande) : 0;
      totaux.set(cle, totaux.get(cle) + valeur);
      nombre += 1;
      if (compte) vendu += Number(commande.montant_commande);
    }
    donnees = cases.map((c) => ({ ...c, valeur: Math.round(totaux.get(c.cle) * 100) / 100 }));
    resume = { nombre, vendu };
  }

  const formatMesure = mesure === 'nombre' ? entier : (v) => montant(v).replace(',00', '');

  return (
    <section className="panneau">
      <div className="panneau-entete">
        <div>
          <h2>Évolution des commandes</h2>
          <p className="texte-secondaire panneau-sous-titre">
            {mesure === 'nombre'
              ? 'Commandes enregistrées, par date de commande.'
              : 'Montant des commandes validées, préparées ou remises, par date de commande.'}
          </p>
        </div>
        <div className="filtres-graphique">
          <div className="onglets" role="tablist" aria-label="Mesure">
            <button type="button" role="tab" aria-selected={mesure === 'nombre'} className={`onglet ${mesure === 'nombre' ? 'actif' : ''}`} onClick={() => setMesure('nombre')}>Nombre</button>
            <button type="button" role="tab" aria-selected={mesure === 'montant'} className={`onglet ${mesure === 'montant' ? 'actif' : ''}`} onClick={() => setMesure('montant')}>Montant</button>
          </div>
          <div className="onglets" role="tablist" aria-label="Période">
            {PERIODES.map((p) => (
              <button key={p.cle} type="button" role="tab" aria-selected={p.cle === periode.cle} className={`onglet ${p.cle === periode.cle ? 'actif' : ''}`} onClick={() => setPeriode(p)}>
                {p.libelle}
              </button>
            ))}
          </div>
        </div>
      </div>
      <div className="panneau-corps">
        {etat.chargement && !resultat ? <Chargement texte="Calcul de la période…" /> : etat.erreur ? <Erreur message={etat.erreur} onReessayer={etat.recharger} /> : (
          <>
            <div className="resume-periode">
              <div>
                <span className="texte-secondaire">Commandes sur la période</span>
                <strong>{entier(resume.nombre)}</strong>
              </div>
              <div>
                <span className="texte-secondaire">Montant validé</span>
                <strong>{montant(resume.vendu)}</strong>
              </div>
            </div>
            {resume.nombre === 0 ? (
              <Vide titre="Aucune commande sur cette période." />
            ) : (
              <Colonnes
                donnees={donnees}
                format={formatMesure}
                libelleValeur={mesure === 'nombre' ? 'Commandes' : 'Montant validé'}
                libellePeriode={periode.jours === 1 ? 'Heure' : 'Jour'}
              />
            )}
            {resultat.partiel && (
              <p className="texte-discret">Seules les {entier(PAGES_MAX * 100)} commandes les plus récentes ont été prises en compte.</p>
            )}
          </>
        )}
      </div>
    </section>
  );
}

/* ---------- Activité récente ---------- */

function ActiviteRecente() {
  const commandes = useDonnees(() => listerCommandes({ par_page: RECENTS }));
  const sessions = useDonnees(() => listerSessions({ par_page: RECENTS }));
  // /personnel est trié par nom : on lit une page complète et on trie par date de création.
  const personnel = useDonnees(() => listerPersonnel({ par_page: 100 }));
  const nouveaux = [...(personnel.donnees ?? [])]
    .sort((a, b) => (b.date_creation ?? '').localeCompare(a.date_creation ?? ''))
    .slice(0, RECENTS);

  return (
    <div className="grille-3">
      <section className="panneau">
        <div className="panneau-entete">
          <h2 className="titre-icone"><ShoppingCart aria-hidden="true" />Commandes récentes</h2>
          <Link to="/commandes">Tout voir</Link>
        </div>
        <ListeActivite etat={commandes} vide="Aucune commande.">
          {commandes.donnees?.map((c) => (
            <li key={c.id_commande}>
              <Link to={`/commandes/${c.id_commande}`} className="activite-lien">
                <span className="activite-principal">
                  Commande n° {c.id_commande} · {nomComplet(c.client)}
                </span>
                <span className="activite-secondaire">{dateHeure(c.date_commande)} · {montant(c.montant_commande)}</span>
              </Link>
              <Statut statuts={STATUTS_COMMANDE} valeur={c.statut_commande} />
            </li>
          ))}
        </ListeActivite>
      </section>

      <section className="panneau">
        <div className="panneau-entete">
          <h2 className="titre-icone"><Activity aria-hidden="true" />Dernières connexions</h2>
          <Link to="/systeme">Système</Link>
        </div>
        <ListeActivite etat={sessions} vide="Aucune session ouverte.">
          {sessions.donnees?.map((s, i) => (
            <li key={`${s.cin}-${s.cree_le}-${i}`}>
              <span className="activite-lien">
                <span className="activite-principal">{nomComplet(s)}</span>
                <span className="activite-secondaire">
                  <Clock aria-hidden="true" /> {dateHeure(s.derniere_utilisation ?? s.cree_le)}
                </span>
              </span>
              <span className="texte-secondaire texte-petit">{ROLES[s.role] ?? s.role}</span>
            </li>
          ))}
        </ListeActivite>
      </section>

      <section className="panneau">
        <div className="panneau-entete">
          <h2 className="titre-icone"><ShieldCheck aria-hidden="true" />Nouveaux comptes</h2>
          <Link to="/personnel">Personnel</Link>
        </div>
        <ListeActivite etat={{ ...personnel, donnees: personnel.donnees && nouveaux }} vide="Aucun compte.">
          {nouveaux.map((p) => (
            <li key={p.cin}>
              <Link to={`/personnel/${encodeURIComponent(p.cin)}`} className="activite-lien">
                <span className="activite-principal">{nomComplet(p)}</span>
                <span className="activite-secondaire">Créé le {dateHeure(p.date_creation)}</span>
              </Link>
              <span className="texte-secondaire texte-petit">{ROLES[p.role] ?? p.role}</span>
            </li>
          ))}
        </ListeActivite>
      </section>
    </div>
  );
}

function ListeActivite({ etat, vide, children }) {
  if (etat.chargement && !etat.donnees) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;
  if (!etat.donnees || etat.donnees.length === 0) return <Vide titre={vide} />;
  return <ul className="activite">{children}</ul>;
}
