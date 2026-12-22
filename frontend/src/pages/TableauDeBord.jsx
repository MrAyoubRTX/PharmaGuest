import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useDonnees } from '../hooks/useDonnees';
import { listerCommandesFournisseurs, listerMouvements, listerPeremptions, listerStockFaible } from '../services/stock';
import { listerCommandes, listerFactures, listerOrdonnances, listerPreparations } from '../services/ventes';
import { ROLES, STATUTS_COMMANDE, TYPES_MOUVEMENT } from '../utils/libelles';
import { date, dateHeure, entier, montant, nomComplet } from '../utils/format';
import PageEntete from '../components/PageEntete';
import { Badge, Statut } from '../components/Badge';
import { Chargement, Erreur, Vide } from '../components/Etats';
import { TableauStockFaible } from './stock/Alertes';
import { Peremption } from './stock/communs';
import { origine } from './stock/Mouvements';
import TableauAdmin from './admin/TableauAdmin';

const LIMITE = 6;

/** Vue d'ensemble opérationnelle : ce qui demande une action aujourd'hui, selon le rôle. */
export default function TableauDeBord() {
  const { utilisateur } = useAuth();
  const jour = new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

  return (
    <>
      <PageEntete titre="Vue d'ensemble" description={`${ROLES[utilisateur.role]} · ${jour}`} />
      {utilisateur.role === 'GESTIONNAIRE' && <VueGestionnaire />}
      {utilisateur.role === 'PHARMACIEN' && <VuePharmacien />}
      {utilisateur.role === 'PREPARATEUR' && <VuePreparateur />}
      {utilisateur.role === 'ADMINISTRATEUR' && <TableauAdmin />}
    </>
  );
}

/* ---------- Petits éléments communs ---------- */

function Panneau({ titre, total, ton, lien, libelleLien = 'Tout voir', children }) {
  return (
    <section className="panneau">
      <div className="panneau-entete">
        <h2 className="file-titre">
          {titre}
          {total !== undefined && <span className={`compteur ${total > 0 && ton ? `compteur-${ton}` : ''}`}>{entier(total)}</span>}
        </h2>
        {lien && <Link to={lien}>{libelleLien}</Link>}
      </div>
      {children}
    </section>
  );
}

/** Rendu d'un bloc chargé indépendamment : un échec n'empêche pas le reste du tableau de bord. */
function Bloc({ etat, vide, children }) {
  if (etat.chargement && !etat.donnees) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;
  if (!etat.donnees || etat.donnees.length === 0) return <Vide titre={vide} />;
  return children;
}

/* ---------- Gestionnaire de stock ---------- */

function VueGestionnaire() {
  const faible = useDonnees(() => listerStockFaible());
  const peremptions = useDonnees(() => listerPeremptions(30));
  const commandes = useDonnees(() => listerCommandesFournisseurs({ statut: 'EN_COURS', par_page: LIMITE }));
  const mouvements = useDonnees(() => listerMouvements({ par_page: LIMITE }));

  const lots = peremptions.donnees ?? [];
  const perimes = lots.filter((l) => l.date_peremption <= new Date().toISOString().slice(0, 10)).length;

  return (
    <div className="pile">
      <div className="grille-2">
        <Panneau titre="Sous le seuil d'alerte" total={faible.donnees?.length} ton="alerte" lien="/stock/alertes">
          <Bloc etat={faible} vide="Tous les produits sont au-dessus de leur seuil.">
            <TableauStockFaible produits={faible.donnees ?? []} limite={LIMITE} compact />
          </Bloc>
        </Panneau>

        <Panneau titre="Péremptions sous 30 jours" total={lots.length} ton={perimes > 0 ? 'danger' : 'alerte'} lien="/stock/alertes">
          <Bloc etat={peremptions} vide="Aucun lot en stock ne périme dans les 30 jours.">
            <div className="tableau-conteneur">
              <table className="tableau">
                <thead>
                  <tr>
                    <th>Produit</th>
                    <th>Lot</th>
                    <th className="nombre">Restant</th>
                    <th>Péremption</th>
                  </tr>
                </thead>
                <tbody>
                  {lots.slice(0, LIMITE).map((l) => (
                    <tr key={l.id_lot}>
                      <td className="cellule-principale">{l.produit?.nom_commercial}</td>
                      <td className="mono">{l.numero_lot}</td>
                      <td className="nombre">{entier(l.qte_actuelle)}</td>
                      <td><Peremption valeur={l.date_peremption} /></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Bloc>
        </Panneau>
      </div>

      <div className="grille-2">
        <Panneau titre="Commandes fournisseurs en cours" total={commandes.meta?.total} lien="/approvisionnement">
          <Bloc etat={commandes} vide="Aucune commande fournisseur en attente de livraison.">
            <ul className="liste">
              {commandes.donnees?.map((c) => (
                <li key={c.id_cmd_fourn}>
                  <div>
                    <span className="cellule-principale">{c.produit?.nom_commercial} × {entier(c.qte_commandee)}</span>
                    <span className="cellule-secondaire">{c.fournisseur?.raison_sociale}</span>
                  </div>
                  <span className="texte-secondaire">
                    {c.date_livraison_prevue ? `Prévue le ${date(c.date_livraison_prevue)}` : `Commandée le ${date(c.date_cmd_fourn)}`}
                  </span>
                </li>
              ))}
            </ul>
          </Bloc>
        </Panneau>

        <Panneau titre="Derniers mouvements" lien="/stock/mouvements">
          <Bloc etat={mouvements} vide="Aucun mouvement de stock.">
            <ul className="liste">
              {mouvements.donnees?.map((m) => (
                <li key={m.id_mouvement}>
                  <div>
                    <span className="cellule-principale">{m.lot?.produit?.nom_commercial}</span>
                    <span className="cellule-secondaire">{origine(m)} · {dateHeure(m.date_mouvement)}</span>
                  </div>
                  <Badge ton={TYPES_MOUVEMENT[m.type_mouvement].ton}>
                    {m.type_mouvement === 'ENTREE' ? '+' : '−'}{entier(m.qte_mouvement)}
                  </Badge>
                </li>
              ))}
            </ul>
          </Bloc>
        </Panneau>
      </div>
    </div>
  );
}

/* ---------- Pharmacien ---------- */

function ListeCommandes({ etat, vide }) {
  return (
    <Bloc etat={etat} vide={vide}>
      <ul className="liste">
        {etat.donnees?.map((c) => (
          <li key={c.id_commande}>
            <div>
              <Link to={`/commandes/${c.id_commande}`} className="cellule-principale">Commande N° {c.id_commande}</Link>
              <span className="cellule-secondaire">{nomComplet(c.client)} · {dateHeure(c.date_commande)}</span>
            </div>
            <Statut statuts={STATUTS_COMMANDE} valeur={c.statut_commande} />
          </li>
        ))}
      </ul>
    </Bloc>
  );
}

function VuePharmacien() {
  const enAttente = useDonnees(() => listerCommandes({ statut: 'EN_ATTENTE', par_page: LIMITE }));
  const preparees = useDonnees(() => listerCommandes({ statut: 'PREPAREE', par_page: LIMITE }));
  const factures = useDonnees(() => listerFactures({ statut: 'EN_ATTENTE', par_page: LIMITE }));
  const ordonnances = useDonnees(() => listerOrdonnances({ statut: 'EN_ATTENTE', par_page: LIMITE }));

  return (
    <div className="pile">
      <div className="page-actions">
        <Link to="/ventes/nouvelle" className="bouton bouton-primaire">Nouvelle vente</Link>
        <Link to="/clients" className="bouton">Rechercher un client</Link>
      </div>

      <div className="grille-2">
        <Panneau titre="Commandes à valider" total={enAttente.meta?.total} ton="alerte" lien="/commandes">
          <ListeCommandes etat={enAttente} vide="Aucune commande en attente." />
        </Panneau>
        <Panneau titre="Prêtes à remettre" total={preparees.meta?.total} lien="/commandes">
          <ListeCommandes etat={preparees} vide="Aucune commande préparée en attente de remise." />
        </Panneau>
      </div>

      <div className="grille-2">
        <Panneau titre="Factures à encaisser" total={factures.meta?.total} ton="alerte" lien="/factures">
          <Bloc etat={factures} vide="Aucune facture en attente de paiement.">
            <ul className="liste">
              {factures.donnees?.map((f) => (
                <li key={f.id_facture}>
                  <div>
                    <Link to={`/factures/${f.id_facture}`} className="cellule-principale mono">{f.numero_facture}</Link>
                    <span className="cellule-secondaire">Commande N° {f.id_commande} · {date(f.date_emission)}</span>
                  </div>
                  <span className="mono">{montant(f.montant_ttc)}</span>
                </li>
              ))}
            </ul>
          </Bloc>
        </Panneau>

        <Panneau titre="Ordonnances à vérifier" total={ordonnances.meta?.total} ton="alerte" lien="/ordonnances">
          <Bloc etat={ordonnances} vide="Aucune ordonnance en attente de vérification.">
            <ul className="liste">
              {ordonnances.donnees?.map((o) => (
                <li key={o.id_ordonnance}>
                  <div>
                    <Link to={`/clients/${o.id_client}`} className="cellule-principale">{nomComplet(o.client)}</Link>
                    <span className="cellule-secondaire">{o.medecin_prescripteur} · {date(o.date_ordonnance)}</span>
                  </div>
                </li>
              ))}
            </ul>
          </Bloc>
        </Panneau>
      </div>
    </div>
  );
}

/* ---------- Préparateur ---------- */

function VuePreparateur() {
  const file = useDonnees(() => listerPreparations({ par_page: LIMITE }));

  return (
    <Panneau titre="Commandes à préparer" total={file.meta?.total} ton="alerte" lien="/preparations" libelleLien="Ouvrir la file">
      <Bloc etat={file} vide="Aucune commande validée à préparer.">
        <ul className="liste">
          {file.donnees?.map((c) => (
            <li key={c.id_commande}>
              <div>
                <Link to="/preparations" className="cellule-principale">Commande N° {c.id_commande}</Link>
                <span className="cellule-secondaire">{nomComplet(c.client)} · {dateHeure(c.date_commande)}</span>
              </div>
              <span className="texte-secondaire">
                {entier(c.preparations.length)} / {entier(c.lignes.length)} produit(s) préparé(s)
              </span>
            </li>
          ))}
        </ul>
      </Bloc>
    </Panneau>
  );
}
