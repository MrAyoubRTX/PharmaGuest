import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { useListe } from '../../hooks/useListe';
import { lireFacture, listerFactures } from '../../services/ventes';
import { MODES_PAIEMENT, STATUTS_FACTURE, TYPES_PRODUIT } from '../../utils/libelles';
import { date, entier, montant } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Pagination from '../../components/Pagination';
import Onglets from '../../components/Onglets';
import { Etiquette, Statut } from '../../components/Badge';
import { Chargement, Donnees, Erreur, Vide } from '../../components/Etats';
import { FenetrePaiement } from './CommandeDetail';

const ONGLETS = [
  { valeur: 'EN_ATTENTE', libelle: 'À payer' },
  { valeur: 'PAYEE', libelle: 'Payées' },
  { valeur: '', libelle: 'Toutes' },
];

export default function Factures() {
  const navigate = useNavigate();
  const liste = useListe(listerFactures, { statut: 'EN_ATTENTE' });
  const ouvrir = (id) => navigate(`/factures/${id}`);

  return (
    <>
      <PageEntete titre="Factures" description="Une facture est établie depuis une commande validée ; ses montants sont figés." />
      <section className="panneau">
        <div className="filtres">
          <Onglets libelle="Statut" options={ONGLETS} valeur={liste.filtres.statut} onChange={(s) => liste.filtrer('statut', s)} />
        </div>
        <Donnees etat={liste} vide={<Vide titre={liste.filtres.statut === 'EN_ATTENTE' ? 'Aucune facture à payer.' : 'Aucune facture.'} />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Numéro</th>
                  <th>Émise le</th>
                  <th>Commande</th>
                  <th className="nombre">HT</th>
                  <th className="nombre">TVA</th>
                  <th className="nombre">TTC</th>
                  <th>Statut</th>
                  <th>Paiement</th>
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((f) => (
                  <tr key={f.id_facture} className="ligne-cliquable" onClick={() => ouvrir(f.id_facture)}>
                    <td className="mono">
                      <button type="button" className="lien-bouton" onClick={() => ouvrir(f.id_facture)}>{f.numero_facture}</button>
                    </td>
                    <td className="mono">{date(f.date_emission)}</td>
                    <td className="mono">N° {f.id_commande}</td>
                    <td className="nombre">{montant(f.montant_ht)}</td>
                    <td className="nombre texte-secondaire">{montant(f.tva)}</td>
                    <td className="nombre cellule-principale">{montant(f.montant_ttc)}</td>
                    <td><Statut statuts={STATUTS_FACTURE} valeur={f.statut_facture} /></td>
                    <td>{f.mode_paiement ? MODES_PAIEMENT[f.mode_paiement] : '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>
    </>
  );
}

export function FactureDetail() {
  const { id } = useParams();
  const { notifier } = useNotification();
  const etat = useDonnees(() => lireFacture(id), [id]);
  const [paiement, setPaiement] = useState(false);
  const f = etat.donnees;

  if (etat.chargement && !f) return <Chargement />;
  if (etat.erreur) return <Erreur message={etat.erreur} onReessayer={etat.recharger} />;

  return (
    <>
      <PageEntete
        fil={[{ libelle: 'Factures', vers: '/factures' }, { libelle: f.numero_facture }]}
        titre={`Facture ${f.numero_facture}`}
        description={`Émise le ${date(f.date_emission)} pour la commande N° ${f.id_commande}`}
        actions={
          <>
            <Link to={`/commandes/${f.id_commande}`} className="bouton">Voir la commande</Link>
            {f.statut_facture === 'EN_ATTENTE' && (
              <button type="button" className="bouton bouton-primaire" onClick={() => setPaiement(true)}>Enregistrer le paiement</button>
            )}
          </>
        }
      />

      <div className="grille-principale">
        <section className="panneau">
          <div className="panneau-entete"><h2>Détail</h2></div>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Produit</th>
                  <th>Type</th>
                  <th className="nombre">Prix unitaire</th>
                  <th className="nombre">Quantité</th>
                  <th className="nombre">Total HT</th>
                </tr>
              </thead>
              <tbody>
                {f.commande?.lignes?.map((l) => (
                  <tr key={l.id_produit}>
                    <td className="cellule-principale">{l.produit.nom_commercial}</td>
                    <td><Etiquette>{TYPES_PRODUIT[l.produit.type_produit]}</Etiquette></td>
                    <td className="nombre">{montant(l.prix_unitaire)}</td>
                    <td className="nombre">{entier(l.qte_vendue)}</td>
                    <td className="nombre">{montant(Number(l.prix_unitaire) * l.qte_vendue)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        <aside className="panneau">
          <div className="panneau-entete">
            <h2>Montants</h2>
            <Statut statuts={STATUTS_FACTURE} valeur={f.statut_facture} />
          </div>
          <div className="panneau-corps">
            <dl className="montants">
              <dt>Montant HT</dt>
              <dd>{montant(f.montant_ht)}</dd>
              <dt>TVA</dt>
              <dd>{montant(f.tva)}</dd>
              <dt className="total">Total TTC</dt>
              <dd className="total">{montant(f.montant_ttc)}</dd>
            </dl>
            <p className="texte-discret mt-4">TVA : 0 % sur les médicaments, 20 % sur la parapharmacie.</p>
            {f.mode_paiement && <p className="mt-2">Payée par {MODES_PAIEMENT[f.mode_paiement].toLowerCase()}.</p>}
          </div>
        </aside>
      </div>

      {paiement && (
        <FenetrePaiement
          facture={f}
          onFermer={() => setPaiement(false)}
          onPayee={(message) => {
            setPaiement(false);
            notifier(message);
            etat.recharger();
          }}
        />
      )}
    </>
  );
}
