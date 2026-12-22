import { useEffect, useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import {
  ajouterLigne,
  annulerCommande,
  changerOrdonnanceCommande,
  etablirFacture,
  lireCommande,
  lireClient,
  modifierLigne,
  payerFacture,
  remettreCommande,
  retirerLigne,
  validerCommande,
} from '../../services/ventes';
import { MODES_PAIEMENT, STATUTS_COMMANDE, STATUTS_FACTURE, options } from '../../utils/libelles';
import { date, dateHeure, entier, montant, nomComplet } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Confirmation, { ConfirmationSuppression } from '../../components/Confirmation';
import Modale from '../../components/Modale';
import Alerte from '../../components/Alerte';
import RechercheProduit from '../../components/RechercheProduit';
import { Badge, Statut } from '../../components/Badge';
import { Chargement, Erreur } from '../../components/Etats';
import { ordonnancesUtilisables } from './communs';

const ETAPES = ['EN_ATTENTE', 'VALIDEE', 'PREPAREE', 'REMISE'];

function Etapes({ statut }) {
  if (statut === 'ANNULEE') return <Alerte type="info">Cette commande a été annulée. Elle n'a pas modifié le stock.</Alerte>;
  const rang = ETAPES.indexOf(statut);
  return (
    <ol className="etapes-commande" aria-label="Avancement de la commande">
      {ETAPES.map((e, i) => (
        <li key={e} className={i < rang ? 'faite' : i === rang ? 'courante' : ''}>{STATUTS_COMMANDE[e].libelle}</li>
      ))}
    </ol>
  );
}

export default function CommandeDetail() {
  const { id } = useParams();
  const location = useLocation();
  const { aLeRole } = useAuth();
  const { notifier } = useNotification();
  const etat = useDonnees(() => lireCommande(id), [id]);
  const [action, setAction] = useState(null); // 'valider' | 'annuler' | 'facturer' | 'payer' | 'remettre'
  const [alerte, setAlerte] = useState(location.state?.alerte ?? '');
  const c = etat.donnees;

  if (etat.chargement && !c) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;

  const pharmacien = aLeRole('PHARMACIEN');
  const enAttente = c.statut_commande === 'EN_ATTENTE';
  const modifiable = pharmacien && enAttente;
  const prepares = new Set(c.preparations.map((p) => p.id_produit));
  const totalEstime = c.lignes.reduce((s, l) => s + Number(l.prix_unitaire) * l.qte_vendue, 0);
  const ordonnanceRequise = c.lignes.some((l) => l.produit.ordonnance_obligatoire);
  const facturable = pharmacien && !c.facture && ['VALIDEE', 'PREPAREE', 'REMISE'].includes(c.statut_commande);
  const payable = pharmacien && c.facture?.statut_facture === 'EN_ATTENTE';
  const remettable = pharmacien && c.statut_commande === 'PREPAREE';

  function apres(message) {
    setAlerte('');
    notifier(message);
    etat.recharger();
  }

  const CONFIRMATIONS = {
    valider: {
      titre: 'Valider la commande',
      libelle: 'Valider',
      texte: 'Le montant est calculé et le stock est sorti (lots non périmés, péremption la plus proche d’abord). La commande ne sera plus modifiable.',
      faire: () => validerCommande(c.id_commande),
    },
    annuler: {
      titre: 'Annuler la commande',
      libelle: 'Annuler la commande',
      retour: 'Garder la commande',
      danger: true,
      texte: 'La commande sera annulée définitivement. Son ordonnance éventuelle redeviendra utilisable.',
      faire: () => annulerCommande(c.id_commande),
    },
    facturer: {
      titre: 'Établir la facture',
      libelle: 'Établir la facture',
      texte: 'Les montants sont calculés et figés : TVA 0 % sur les médicaments, 20 % sur la parapharmacie.',
      faire: () => etablirFacture(c.id_commande),
    },
    remettre: {
      titre: 'Remettre la commande',
      libelle: 'Confirmer la remise',
      texte: 'La commande est remise au client. La facture doit être payée.',
      faire: () => remettreCommande(c.id_commande),
    },
  };
  const confirmation = CONFIRMATIONS[action];

  return (
    <>
      <PageEntete
        fil={[{ libelle: 'Commandes', vers: '/commandes' }, { libelle: `N° ${c.id_commande}` }]}
        titre={`Commande N° ${c.id_commande}`}
        description={`${nomComplet(c.client)} · ${dateHeure(c.date_commande)}`}
        actions={
          <>
            {modifiable && <button type="button" className="bouton bouton-danger" onClick={() => setAction('annuler')}>Annuler</button>}
            {modifiable && <button type="button" className="bouton bouton-primaire" onClick={() => setAction('valider')}>Valider la commande</button>}
            {facturable && <button type="button" className="bouton bouton-primaire" onClick={() => setAction('facturer')}>Établir la facture</button>}
            {payable && <button type="button" className="bouton bouton-primaire" onClick={() => setAction('payer')}>Enregistrer le paiement</button>}
            {remettable && c.facture?.statut_facture === 'PAYEE' && (
              <button type="button" className="bouton bouton-primaire" onClick={() => setAction('remettre')}>Remettre au client</button>
            )}
          </>
        }
      />

      <div className="pile">
        <Etapes statut={c.statut_commande} />
        <Alerte type="erreur">{alerte}</Alerte>
        {modifiable && ordonnanceRequise && !c.ordonnance && (
          <Alerte type="avertissement">Un produit exige une ordonnance : rattachez une ordonnance acceptée avant de valider.</Alerte>
        )}
        {c.statut_commande === 'VALIDEE' && <Alerte type="info">En cours de préparation par l'équipe.</Alerte>}
        {remettable && !c.facture && <Alerte type="info">Commande prête : établissez la facture et enregistrez le paiement avant la remise.</Alerte>}

        <div className="grille-principale">
          <section className="panneau">
            <div className="panneau-entete">
              <h2>Produits</h2>
              {!enAttente && c.statut_commande !== 'ANNULEE' && (
                <p>{entier(prepares.size)} / {entier(c.lignes.length)} préparé(s)</p>
              )}
            </div>
            <LignesCommande commande={c} modifiable={modifiable} prepares={prepares} onModifiee={apres} onErreur={setAlerte} />
            <div className="panneau-pied total-vente">
              <span>{enAttente ? 'Total estimé' : 'Montant de la commande'}</span>
              <span className="mono">{montant(enAttente ? totalEstime : c.montant_commande)}</span>
            </div>
          </section>

          <div className="pile">
            <section className="panneau">
              <div className="panneau-entete"><h2>Client</h2></div>
              <dl className="panneau-corps fiche">
                <dt>Nom</dt>
                <dd>{pharmacien ? <Link to={`/clients/${c.client.id_client}`}>{nomComplet(c.client)}</Link> : nomComplet(c.client)}</dd>
                <dt>Téléphone</dt>
                <dd className="mono">{c.client.tel_client ?? '—'}</dd>
                {c.cin_pharmacien && (
                  <>
                    <dt>Validée par</dt>
                    <dd className="mono">{c.cin_pharmacien}</dd>
                  </>
                )}
                {c.date_remise && (
                  <>
                    <dt>Remise le</dt>
                    <dd>{dateHeure(c.date_remise)}</dd>
                  </>
                )}
              </dl>
            </section>

            <OrdonnanceCommande commande={c} modifiable={modifiable} requise={ordonnanceRequise} onModifiee={apres} />

            {c.facture && (
              <section className="panneau">
                <div className="panneau-entete">
                  <h2>Facture</h2>
                  <Statut statuts={STATUTS_FACTURE} valeur={c.facture.statut_facture} />
                </div>
                <div className="panneau-corps">
                  <p className="mono">{pharmacien ? <Link to={`/factures/${c.facture.id_facture}`}>{c.facture.numero_facture}</Link> : c.facture.numero_facture}</p>
                  <p className="texte-discret">Émise le {date(c.facture.date_emission)}</p>
                  <dl className="montants mt-4">
                    <dt>Montant HT</dt>
                    <dd>{montant(c.facture.montant_ht)}</dd>
                    <dt>TVA</dt>
                    <dd>{montant(c.facture.tva)}</dd>
                    <dt className="total">Total TTC</dt>
                    <dd className="total">{montant(c.facture.montant_ttc)}</dd>
                  </dl>
                  {c.facture.mode_paiement && <p className="texte-secondaire mt-2">Payée par {MODES_PAIEMENT[c.facture.mode_paiement].toLowerCase()}.</p>}
                </div>
              </section>
            )}
          </div>
        </div>
      </div>

      {confirmation && (
        <Confirmation
          titre={confirmation.titre}
          libelle={confirmation.libelle}
          libelleRetour={confirmation.retour}
          danger={confirmation.danger}
          onFermer={() => setAction(null)}
          onConfirmer={async () => {
            const { message } = await confirmation.faire();
            apres(message);
          }}
        >
          <p>{confirmation.texte}</p>
        </Confirmation>
      )}

      {action === 'payer' && (
        <FenetrePaiement
          facture={c.facture}
          onFermer={() => setAction(null)}
          onPayee={(message) => {
            setAction(null);
            apres(message);
          }}
        />
      )}
    </>
  );
}

/** Lignes de la commande : modification de quantité, retrait et ajout tant qu'elle est en attente. */
function LignesCommande({ commande, modifiable, prepares, onModifiee, onErreur }) {
  const [quantites, setQuantites] = useState({});
  const [nouveau, setNouveau] = useState(null);
  const [qteNouveau, setQteNouveau] = useState('1');
  const [envoi, setEnvoi] = useState(false);
  const [retrait, setRetrait] = useState(null); // ligne à retirer, en attente de confirmation

  useEffect(() => {
    setQuantites(Object.fromEntries(commande.lignes.map((l) => [l.id_produit, String(l.qte_vendue)])));
  }, [commande]);

  async function executer(action) {
    setEnvoi(true);
    onErreur('');
    try {
      const { message } = await action();
      onModifiee(message);
      return true;
    } catch (err) {
      const champ = err.erreurs && Object.values(err.erreurs)[0]?.[0];
      onErreur(champ ?? err.message);
      return false;
    } finally {
      setEnvoi(false);
    }
  }

  async function ajouter(e) {
    e.preventDefault();
    if (!nouveau) return;
    const ok = await executer(() => ajouterLigne(commande.id_commande, { id_produit: nouveau.id_produit, qte_vendue: qteNouveau }));
    if (ok) {
      setNouveau(null);
      setQteNouveau('1');
    }
  }

  return (
    <>
      <div className="tableau-conteneur">
        <table className="tableau">
          <thead>
            <tr>
              <th>Produit</th>
              <th className="nombre">Prix unitaire</th>
              <th className="nombre">Quantité</th>
              <th className="nombre">Total</th>
              {!modifiable && commande.statut_commande !== 'EN_ATTENTE' && commande.statut_commande !== 'ANNULEE' && <th>Préparation</th>}
              {modifiable && <th className="cellule-actions"><span className="sr-only">Actions</span></th>}
            </tr>
          </thead>
          <tbody>
            {commande.lignes.map((l) => {
              const modifiee = quantites[l.id_produit] !== String(l.qte_vendue);
              return (
                <tr key={l.id_produit}>
                  <td>
                    <span className="cellule-principale">{l.produit.nom_commercial}</span>
                    <span className="cellule-secondaire">
                      {[l.produit.forme, l.produit.dosage].filter(Boolean).join(' · ')}
                      {l.produit.ordonnance_obligatoire && ' · sur ordonnance'}
                    </span>
                  </td>
                  <td className="nombre">{montant(l.prix_unitaire)}</td>
                  <td className="nombre">
                    {modifiable ? (
                      <input
                        type="number"
                        min={1}
                        step={1}
                        className="champ-saisie saisie-quantite"
                        aria-label={`Quantité de ${l.produit.nom_commercial}`}
                        value={quantites[l.id_produit] ?? ''}
                        onChange={(e) => setQuantites((q) => ({ ...q, [l.id_produit]: e.target.value }))}
                      />
                    ) : (
                      entier(l.qte_vendue)
                    )}
                  </td>
                  <td className="nombre">{montant(Number(l.prix_unitaire) * l.qte_vendue)}</td>
                  {!modifiable && commande.statut_commande !== 'EN_ATTENTE' && commande.statut_commande !== 'ANNULEE' && (
                    <td>{prepares.has(l.id_produit) ? <Badge ton="succes">Préparé</Badge> : <Badge ton="neutre">À préparer</Badge>}</td>
                  )}
                  {modifiable && (
                    <td className="cellule-actions">
                      {modifiee && (
                        <button
                          type="button"
                          className="bouton bouton-petit"
                          disabled={envoi}
                          onClick={() => executer(() => modifierLigne(commande.id_commande, l.id_produit, quantites[l.id_produit]))}
                        >
                          Mettre à jour
                        </button>
                      )}
                      <button
                        type="button"
                        className="bouton bouton-discret bouton-petit bouton-danger"
                        disabled={envoi}
                        onClick={() => setRetrait(l)}
                      >
                        Retirer
                      </button>
                    </td>
                  )}
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      {retrait && (
        <ConfirmationSuppression
          element="ce produit de la commande"
          nom={retrait.produit.nom_commercial}
          onFermer={() => setRetrait(null)}
          onConfirmer={async () => {
            const { message } = await retirerLigne(commande.id_commande, retrait.id_produit);
            onModifiee(message);
          }}
        />
      )}

      {modifiable && (
        <form className="panneau-corps ajout-ligne" onSubmit={ajouter}>
          <RechercheProduit libelle="Ajouter un produit" valeur={nouveau} onChange={setNouveau} exclure={commande.lignes.map((l) => l.id_produit)} />
          <div className="champ">
            <label className="champ-libelle" htmlFor="qte-nouveau">Quantité</label>
            <input id="qte-nouveau" type="number" min={1} step={1} className="champ-saisie saisie-quantite" value={qteNouveau} onChange={(e) => setQteNouveau(e.target.value)} />
          </div>
          <button type="submit" className="bouton" disabled={!nouveau || envoi}>Ajouter</button>
        </form>
      )}
    </>
  );
}

/** Ordonnance rattachée : choix parmi les ordonnances acceptées du client, ou détachement. */
function OrdonnanceCommande({ commande, modifiable, requise, onModifiee }) {
  const [choix, setChoix] = useState('');
  const [erreur, setErreur] = useState('');
  const [envoi, setEnvoi] = useState(false);
  const acceptees = useDonnees(
    () =>
      modifiable
        ? lireClient(commande.id_client).then((r) => ({ ...r, data: ordonnancesUtilisables(r.data, commande.id_commande) }))
        : Promise.resolve({ data: [] }),
    [commande.id_client, modifiable],
  );
  const o = commande.ordonnance;

  async function changer(idOrdonnance) {
    setEnvoi(true);
    setErreur('');
    try {
      const { message } = await changerOrdonnanceCommande(commande.id_commande, idOrdonnance);
      setChoix('');
      onModifiee(message);
    } catch (err) {
      setErreur(err.erreurs ? Object.values(err.erreurs)[0][0] : err.message);
    } finally {
      setEnvoi(false);
    }
  }

  if (!o && !modifiable) return null;

  return (
    <section className="panneau">
      <div className="panneau-entete">
        <h2>Ordonnance</h2>
        {requise && !o && <Badge ton="alerte">Requise</Badge>}
      </div>
      <div className="panneau-corps formulaire">
        <Alerte type="erreur">{erreur}</Alerte>
        {o ? (
          <div className="entete-section">
            <div>
              <span className="cellule-principale">{o.medecin_prescripteur}</span>
              <span className="cellule-secondaire">Du {date(o.date_ordonnance)}</span>
            </div>
            {modifiable && (
              <button type="button" className="lien-bouton" disabled={envoi} onClick={() => changer(null)}>Détacher</button>
            )}
          </div>
        ) : (
          <>
            <select className="champ-saisie" value={choix} onChange={(e) => setChoix(e.target.value)} aria-label="Ordonnance à rattacher">
              <option value="">
                {acceptees.donnees?.length === 0 ? 'Aucune ordonnance utilisable pour ce client' : 'Choisir une ordonnance acceptée…'}
              </option>
              {acceptees.donnees?.map((x) => (
                <option key={x.id_ordonnance} value={x.id_ordonnance}>
                  {date(x.date_ordonnance)} · {x.medecin_prescripteur}
                </option>
              ))}
            </select>
            <button type="button" className="bouton" disabled={!choix || envoi} onClick={() => changer(Number(choix))}>
              Rattacher
            </button>
            <p className="texte-discret">
              Seules les ordonnances acceptées de moins de 3 mois, non utilisées par une autre vente, sont valables.{' '}
              <Link to={`/clients/${commande.id_client}`}>Enregistrer une ordonnance</Link>
            </p>
          </>
        )}
      </div>
    </section>
  );
}

function FenetrePaiement({ facture, onFermer, onPayee }) {
  const [mode, setMode] = useState('ESPECES');
  const [envoi, setEnvoi] = useState(false);
  const [erreur, setErreur] = useState('');

  async function payer() {
    setEnvoi(true);
    setErreur('');
    try {
      const { message } = await payerFacture(facture.id_facture, mode);
      onPayee(message);
    } catch (err) {
      setErreur(err.message);
      setEnvoi(false);
    }
  }

  return (
    <Modale
      titre="Enregistrer le paiement"
      onFermer={onFermer}
      pied={
        <>
          <button type="button" className="bouton" onClick={onFermer} disabled={envoi}>Retour</button>
          <button type="button" className="bouton bouton-primaire" onClick={payer} disabled={envoi}>
            {envoi ? 'Enregistrement…' : `Encaisser ${montant(facture.montant_ttc)}`}
          </button>
        </>
      }
    >
      <div className="formulaire">
        <Alerte type="erreur">{erreur}</Alerte>
        <p>Facture <span className="mono">{facture.numero_facture}</span> — total TTC <strong>{montant(facture.montant_ttc)}</strong>.</p>
        <div className="champ">
          <span className="champ-libelle">Mode de paiement</span>
          <div className="choix-type">
            {options(MODES_PAIEMENT).map((o) => (
              <label key={o.valeur} className="case">
                <input type="radio" name="mode_paiement" value={o.valeur} checked={mode === o.valeur} onChange={() => setMode(o.valeur)} />
                {o.libelle}
              </label>
            ))}
          </div>
        </div>
      </div>
    </Modale>
  );
}

export { FenetrePaiement };
