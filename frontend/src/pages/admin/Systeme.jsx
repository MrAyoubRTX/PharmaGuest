import { useState } from 'react';
import { useDonnees } from '../../hooks/useDonnees';
import { lireComptes, lireSysteme, listerSessions } from '../../services/personnel';
import { ROLES } from '../../utils/libelles';
import { dateHeure, entier, nomComplet } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import { Badge, Etiquette } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';

function Controle({ ok, texteOk, texteKo }) {
  return ok ? <Badge ton="succes">{texteOk}</Badge> : <Badge ton="danger">{texteKo}</Badge>;
}

export default function Systeme() {
  const systeme = useDonnees(lireSysteme);
  const comptes = useDonnees(lireComptes);
  const [page, setPage] = useState(1);
  const sessions = useDonnees(() => listerSessions({ page, par_page: 10 }), [page]);
  const s = systeme.donnees;
  const c = comptes.donnees;

  return (
    <>
      <PageEntete titre="Système" description="État technique de l'application, comptes et sessions ouvertes. Lecture seule." />

      <div className="pile">
        <div className="grille-2">
          <section className="panneau">
            <div className="panneau-entete"><h2>Base de données</h2></div>
            <Donnees etat={systeme}>
              {s && (
                <dl className="panneau-corps fiche">
                  <dt>Serveur</dt>
                  <dd>{s.base_de_donnees.serveur} {s.base_de_donnees.version}</dd>
                  <dt>Migrations</dt>
                  <dd>
                    {entier(s.base_de_donnees.migrations.executees)} exécutées{' '}
                    <Controle ok={s.base_de_donnees.migrations.en_attente === 0} texteOk="À jour" texteKo={`${s.base_de_donnees.migrations.en_attente} en attente`} />
                  </dd>
                  <dt>Déclencheurs</dt>
                  <dd>
                    {s.base_de_donnees.declencheurs.presents} / {s.base_de_donnees.declencheurs.attendus}{' '}
                    <Controle
                      ok={s.base_de_donnees.declencheurs.presents === s.base_de_donnees.declencheurs.attendus}
                      texteOk="Complets"
                      texteKo="Incomplets"
                    />
                  </dd>
                  <dt>Contraintes CHECK</dt>
                  <dd>{s.base_de_donnees.contraintes_check}</dd>
                  <dt>Vue stock faible</dt>
                  <dd><Controle ok={s.base_de_donnees.vue_stock_faible} texteOk="Présente" texteKo="Absente" /></dd>
                </dl>
              )}
            </Donnees>
          </section>

          <section className="panneau">
            <div className="panneau-entete"><h2>Application</h2></div>
            <Donnees etat={systeme}>
              {s && (
                <dl className="panneau-corps fiche">
                  <dt>Environnement</dt>
                  <dd><Etiquette>{s.application.environnement}</Etiquette></dd>
                  <dt>Mode débogage</dt>
                  <dd>{s.application.debug ? <Badge ton="alerte">Activé</Badge> : <Badge ton="succes">Désactivé</Badge>}</dd>
                  <dt>Fuseau horaire</dt>
                  <dd>{s.application.fuseau_horaire}</dd>
                  <dt>Versions</dt>
                  <dd>Laravel {s.application.version_laravel} · PHP {s.application.version_php}</dd>
                  <dt>Durée des sessions</dt>
                  <dd>{s.securite.duree_jetons_minutes / 60} heures</dd>
                </dl>
              )}
            </Donnees>
          </section>
        </div>

        <section className="panneau">
          <div className="panneau-entete">
            <h2>Comptes du personnel</h2>
            {c && <p>{entier(c.administrateurs_actifs)} administrateur(s) actif(s)</p>}
          </div>
          <Donnees etat={comptes}>
            {c && (
              <div className="tableau-conteneur">
                <table className="tableau">
                  <thead>
                    <tr>
                      <th>Rôle</th>
                      <th className="nombre">Actifs</th>
                      <th className="nombre">Désactivés</th>
                      <th className="nombre">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    {Object.entries(c.par_role).map(([role, n]) => (
                      <tr key={role}>
                        <td>{ROLES[role]}</td>
                        <td className="nombre">{entier(n.actifs)}</td>
                        <td className="nombre texte-secondaire">{entier(n.inactifs)}</td>
                        <td className="nombre">{entier(n.total)}</td>
                      </tr>
                    ))}
                    <tr>
                      <td className="cellule-principale">Total</td>
                      <td className="nombre cellule-principale">{entier(c.actifs)}</td>
                      <td className="nombre cellule-principale">{entier(c.inactifs)}</td>
                      <td className="nombre cellule-principale">{entier(c.total)}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            )}
          </Donnees>
        </section>

        <section className="panneau">
          <div className="panneau-entete">
            <h2>Sessions ouvertes</h2>
            <p>Jetons non expirés de comptes actifs, par dernière utilisation.</p>
          </div>
          <Donnees etat={sessions} vide={<Vide titre="Aucune session ouverte." />}>
            <div className="tableau-conteneur">
              <table className="tableau">
                <thead>
                  <tr>
                    <th>Membre</th>
                    <th>Rôle</th>
                    <th>Ouverte le</th>
                    <th>Dernière activité</th>
                    <th>Expire le</th>
                  </tr>
                </thead>
                <tbody>
                  {sessions.donnees?.map((x, i) => (
                    <tr key={`${x.cin}-${x.cree_le}-${i}`}>
                      <td>
                        <span className="cellule-principale">{nomComplet(x)}</span>
                        <span className="cellule-secondaire mono">{x.cin}</span>
                      </td>
                      <td><Etiquette>{ROLES[x.role]}</Etiquette></td>
                      <td className="mono">{dateHeure(x.cree_le)}</td>
                      <td className="mono">{dateHeure(x.derniere_utilisation)}</td>
                      <td className="mono">{dateHeure(x.expire_le)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Donnees>
          <Pagination meta={sessions.meta} onPage={setPage} />
        </section>
      </div>
    </>
  );
}
