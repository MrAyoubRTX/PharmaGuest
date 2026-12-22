import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { useListe } from '../../hooks/useListe';
import { annulerCommandeFournisseur, lireCommandeFournisseur, listerCommandesFournisseurs } from '../../services/stock';
import { lireProduit, listerFournisseurs } from '../../services/catalogue';
import { STATUTS_COMMANDE_FOURNISSEUR, options } from '../../utils/libelles';
import { date, entier, montant } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Onglets from '../../components/Onglets';
import Modale from '../../components/Modale';
import Confirmation from '../../components/Confirmation';
import { Statut } from '../../components/Badge';
import { Chargement, Donnees, Erreur, Vide } from '../../components/Etats';
import { FormulaireCommandeFournisseur, FormulaireReception, Peremption } from './communs';

const ONGLETS = [{ valeur: '', libelle: 'Toutes' }, ...options(STATUTS_COMMANDE_FOURNISSEUR)];

export default function CommandesFournisseurs() {
  const { notifier } = useNotification();
  const [parametres, setParametres] = useSearchParams();
  const liste = useListe(listerCommandesFournisseurs, { statut: 'EN_COURS', id_fournisseur: '' });
  const fournisseurs = useDonnees(() => listerFournisseurs({ par_page: 100 }));
  const [creation, setCreation] = useState(null); // null | { produit }
  const [detail, setDetail] = useState(null); // identifiant
  const [reception, setReception] = useState(null); // commande

  // Arrivée depuis l'alerte de stock : ?produit=ID ouvre la commande avec ce produit.
  useEffect(() => {
    const id = parametres.get('produit');
    if (!id) return;
    lireProduit(id)
      .then(({ data }) => setCreation({ produit: data }))
      .catch(() => setCreation({ produit: null }))
      .finally(() => setParametres({}, { replace: true }));
  }, [parametres, setParametres]);

  return (
    <>
      <PageEntete
        titre="Commandes fournisseurs"
        description="Une commande porte sur un produit et se clôt à la réception de son lot."
        actions={<button type="button" className="bouton bouton-primaire" onClick={() => setCreation({ produit: null })}>Nouvelle commande</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <Onglets libelle="Statut" options={ONGLETS} valeur={liste.filtres.statut} onChange={(s) => liste.filtrer('statut', s)} />
          <select
            className="champ-saisie"
            aria-label="Fournisseur"
            value={liste.filtres.id_fournisseur}
            onChange={(e) => liste.filtrer('id_fournisseur', e.target.value)}
          >
            <option value="">Tous les fournisseurs</option>
            {fournisseurs.donnees?.map((f) => <option key={f.id_fournisseur} value={f.id_fournisseur}>{f.raison_sociale}</option>)}
          </select>
        </div>

        <Donnees etat={liste} vide={<Vide titre="Aucune commande fournisseur pour ces critères." />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>N°</th>
                  <th>Date</th>
                  <th>Fournisseur</th>
                  <th>Produit</th>
                  <th className="nombre">Quantité</th>
                  <th className="nombre">Montant</th>
                  <th>Livraison prévue</th>
                  <th>Statut</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((c) => (
                  <tr key={c.id_cmd_fourn} className="ligne-cliquable" onClick={() => setDetail(c.id_cmd_fourn)}>
                    <td className="mono">
                      <button type="button" className="lien-bouton" onClick={() => setDetail(c.id_cmd_fourn)}>{c.id_cmd_fourn}</button>
                    </td>
                    <td className="mono">{date(c.date_cmd_fourn)}</td>
                    <td>{c.fournisseur?.raison_sociale}</td>
                    <td className="cellule-principale">{c.produit?.nom_commercial}</td>
                    <td className="nombre">{entier(c.qte_commandee)}</td>
                    <td className="nombre">{montant(c.montant_cmd_fourn)}</td>
                    <td className="mono">{date(c.date_livraison_prevue)}</td>
                    <td><Statut statuts={STATUTS_COMMANDE_FOURNISSEUR} valeur={c.statut_cmd_fourn} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {creation && (
        <FormulaireCommandeFournisseur
          produitInitial={creation.produit}
          onFermer={() => setCreation(null)}
          onEnregistre={({ message, data }) => {
            setCreation(null);
            notifier(message);
            liste.recharger();
            setDetail(data.id_cmd_fourn);
          }}
        />
      )}

      {detail && (
        <DetailCommande
          id={detail}
          onFermer={() => setDetail(null)}
          onReceptionner={(commande) => {
            setDetail(null);
            setReception(commande);
          }}
          onModifiee={() => liste.recharger()}
        />
      )}

      {reception && (
        <FormulaireReception
          commandeInitiale={reception}
          onFermer={() => setReception(null)}
          onEnregistre={({ message }) => {
            setReception(null);
            notifier(`${message} La commande est livrée.`);
            liste.recharger();
          }}
        />
      )}
    </>
  );
}

function DetailCommande({ id, onFermer, onReceptionner, onModifiee }) {
  const { notifier } = useNotification();
  const etat = useDonnees(() => lireCommandeFournisseur(id), [id]);
  const [annulation, setAnnulation] = useState(false);
  const c = etat.donnees;

  if (annulation) {
    return (
      <Confirmation
        titre="Annuler la commande fournisseur"
        libelle="Annuler la commande"
        libelleRetour="Garder la commande"
        danger
        onFermer={() => setAnnulation(false)}
        onConfirmer={async () => {
          const { message } = await annulerCommandeFournisseur(id);
          notifier(message);
          onModifiee();
          etat.recharger();
        }}
      >
        <p>La commande N° {id} sera annulée définitivement et ne pourra plus recevoir de lot.</p>
      </Confirmation>
    );
  }

  const enCours = c?.statut_cmd_fourn === 'EN_COURS';

  return (
    <Modale
      titre={`Commande fournisseur N° ${id}`}
      onFermer={onFermer}
      large
      pied={
        enCours && (
          <>
            <button type="button" className="bouton bouton-danger" onClick={() => setAnnulation(true)}>Annuler la commande</button>
            <button type="button" className="bouton bouton-primaire" onClick={() => onReceptionner(c)}>Réceptionner le lot</button>
          </>
        )
      }
    >
      {etat.chargement && !c && <Chargement />}
      {etat.erreur && <Erreur message={etat.erreur} onReessayer={etat.recharger} />}
      {c && (
        <>
          <dl className="fiche">
            <dt>Statut</dt>
            <dd><Statut statuts={STATUTS_COMMANDE_FOURNISSEUR} valeur={c.statut_cmd_fourn} /></dd>
            <dt>Fournisseur</dt>
            <dd>
              {c.fournisseur.raison_sociale}
              {c.fournisseur.contact && <span className="cellule-secondaire">{c.fournisseur.contact} · {c.fournisseur.tel_fournisseur ?? 'sans téléphone'}</span>}
            </dd>
            <dt>Produit</dt>
            <dd>{c.produit.nom_commercial}</dd>
            <dt>Quantité commandée</dt>
            <dd>{entier(c.qte_commandee)}</dd>
            <dt>Montant</dt>
            <dd>{montant(c.montant_cmd_fourn)}</dd>
            <dt>Date de commande</dt>
            <dd>{date(c.date_cmd_fourn)}</dd>
            <dt>Livraison prévue</dt>
            <dd>{date(c.date_livraison_prevue)}</dd>
            <dt>Passée par</dt>
            <dd className="mono">{c.cin_gestionnaire}</dd>
          </dl>

          <h3 className="mt-4">Lot reçu</h3>
          {c.lots.length === 0 ? (
            <p className="texte-secondaire mt-2">
              {enCours ? 'Pas encore réceptionnée.' : 'Aucun lot : la commande a été annulée.'}
            </p>
          ) : (
            <table className="tableau mt-2">
              <thead>
                <tr>
                  <th>N° de lot</th>
                  <th>Réception</th>
                  <th>Péremption</th>
                  <th className="nombre">Reçu</th>
                  <th className="nombre">En stock</th>
                </tr>
              </thead>
              <tbody>
                {c.lots.map((l) => (
                  <tr key={l.id_lot}>
                    <td className="cellule-principale">{l.numero_lot}</td>
                    <td className="mono">{date(l.date_reception)}</td>
                    <td><Peremption valeur={l.date_peremption} /></td>
                    <td className="nombre">{entier(l.qte_initiale)}</td>
                    <td className="nombre">{entier(l.qte_actuelle)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </>
      )}
    </Modale>
  );
}
