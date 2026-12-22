import { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useNotification } from '../../context/NotificationContext';
import { creerCommande, lireClient, validerCommande } from '../../services/ventes';
import { ApiError } from '../../services/http';
import { date, montant } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Alerte from '../../components/Alerte';
import RechercheClient from '../../components/RechercheClient';
import RechercheProduit from '../../components/RechercheProduit';
import { Badge } from '../../components/Badge';
import { Vide } from '../../components/Etats';
import { FormulaireClient, ordonnancesUtilisables } from './communs';

/** Vente au comptoir (O15) : client, ordonnance éventuelle, produits. */
export default function NouvelleVente() {
  const navigate = useNavigate();
  const [parametres] = useSearchParams();
  const { notifier } = useNotification();
  const [client, setClient] = useState(null);
  const [nouveauClient, setNouveauClient] = useState(null); // nom saisi, pour la création rapide
  const [ordonnances, setOrdonnances] = useState([]);
  const [idOrdonnance, setIdOrdonnance] = useState('');
  const [lignes, setLignes] = useState([]); // [{ produit, qte }]
  const [erreurs, setErreurs] = useState({});
  const [alerte, setAlerte] = useState('');
  const [envoi, setEnvoi] = useState(false);

  // Client prérempli depuis sa fiche : /ventes/nouvelle?client=ID
  useEffect(() => {
    const id = parametres.get('client');
    if (id) lireClient(id).then(({ data }) => setClient(data)).catch(() => {});
  }, [parametres]);

  // Ordonnances acceptées du client choisi.
  useEffect(() => {
    setIdOrdonnance('');
    if (!client) {
      setOrdonnances([]);
      return;
    }
    lireClient(client.id_client)
      .then(({ data }) => setOrdonnances(ordonnancesUtilisables(data)))
      .catch(() => setOrdonnances([]));
  }, [client]);

  const total = lignes.reduce((s, l) => s + Number(l.produit.prix_vente) * (Number(l.qte) || 0), 0);
  const ordonnanceRequise = lignes.some((l) => l.produit.ordonnance_obligatoire);

  function ajouter(produit) {
    if (!produit) return;
    setLignes((ls) => [...ls, { produit, qte: '1' }]);
  }

  function changerQte(index, qte) {
    setLignes((ls) => ls.map((l, i) => (i === index ? { ...l, qte } : l)));
  }

  function retirer(index) {
    setLignes((ls) => ls.filter((_, i) => i !== index));
  }

  async function enregistrer(valider) {
    setEnvoi(true);
    setErreurs({});
    setAlerte('');
    let commande;
    try {
      const reponse = await creerCommande({
        id_client: client?.id_client ?? null,
        id_ordonnance: idOrdonnance ? Number(idOrdonnance) : null,
        lignes: lignes.map((l) => ({ id_produit: l.produit.id_produit, qte_vendue: l.qte })),
      });
      commande = reponse.data;
    } catch (err) {
      if (err instanceof ApiError && err.erreurs) {
        setErreurs(Object.fromEntries(Object.entries(err.erreurs).map(([c, m]) => [c, m[0]])));
        setAlerte('Certains éléments sont à corriger.');
      } else {
        setAlerte(err.message);
      }
      setEnvoi(false);
      return;
    }

    if (!valider) {
      notifier('Commande enregistrée en attente.');
      navigate(`/commandes/${commande.id_commande}`);
      return;
    }
    try {
      const { message } = await validerCommande(commande.id_commande);
      notifier(message);
      navigate(`/commandes/${commande.id_commande}`);
    } catch (err) {
      // La commande existe (en attente) : on l'ouvre avec la raison du refus de validation.
      navigate(`/commandes/${commande.id_commande}`, { state: { alerte: `Commande enregistrée mais non validée : ${err.message}` } });
    }
  }

  const pret = client && lignes.length > 0 && lignes.every((l) => Number(l.qte) >= 1);

  return (
    <>
      <PageEntete titre="Nouvelle vente" description="Le prix de vente actuel est repris pour chaque produit ; le stock est vérifié à la validation." />

      <div className="grille-principale">
        <div className="pile">
          <section className="panneau">
            <div className="panneau-entete"><h2>Client et ordonnance</h2></div>
            <div className="panneau-corps formulaire">
              <RechercheClient valeur={client} onChange={setClient} erreur={erreurs.id_client} obligatoire actionCreer={(texte) => setNouveauClient(texte)} />
              {client && (
                <div className="champ">
                  <label className="champ-libelle" htmlFor="ordonnance">Ordonnance</label>
                  <select id="ordonnance" className="champ-saisie" value={idOrdonnance} onChange={(e) => setIdOrdonnance(e.target.value)} aria-invalid={erreurs.id_ordonnance ? 'true' : undefined}>
                    <option value="">{ordonnances.length === 0 ? 'Aucune ordonnance utilisable' : 'Sans ordonnance'}</option>
                    {ordonnances.map((o) => (
                      <option key={o.id_ordonnance} value={o.id_ordonnance}>{date(o.date_ordonnance)} · {o.medecin_prescripteur}</option>
                    ))}
                  </select>
                  {erreurs.id_ordonnance ? (
                    <span className="champ-erreur">{erreurs.id_ordonnance}</span>
                  ) : (
                    <span className="champ-aide">Acceptée, de moins de 3 mois et non utilisée par une autre vente.</span>
                  )}
                </div>
              )}
            </div>
          </section>

          <section className="panneau">
            <div className="panneau-entete">
              <h2>Produits</h2>
              {ordonnanceRequise && <Badge ton="alerte">Ordonnance requise</Badge>}
            </div>
            {lignes.length === 0 ? (
              <Vide titre="Aucun produit.">Recherchez un produit ci-dessous pour l'ajouter.</Vide>
            ) : (
              <div className="tableau-conteneur">
                <table className="tableau">
                  <thead>
                    <tr>
                      <th>Produit</th>
                      <th className="nombre">Prix unitaire</th>
                      <th className="nombre">Quantité</th>
                      <th className="nombre">Total</th>
                      <th className="cellule-actions"><span className="sr-only">Retirer</span></th>
                    </tr>
                  </thead>
                  <tbody>
                    {lignes.map((l, i) => (
                      <tr key={l.produit.id_produit}>
                        <td>
                          <span className="cellule-principale">{l.produit.nom_commercial}</span>
                          <span className="cellule-secondaire">
                            {[l.produit.forme, l.produit.dosage].filter(Boolean).join(' · ')}
                            {l.produit.ordonnance_obligatoire && ' · sur ordonnance'}
                          </span>
                          {(erreurs[`lignes.${i}.qte_vendue`] || erreurs[`lignes.${i}.id_produit`]) && (
                            <span className="champ-erreur">{erreurs[`lignes.${i}.qte_vendue`] ?? erreurs[`lignes.${i}.id_produit`]}</span>
                          )}
                        </td>
                        <td className="nombre">{montant(l.produit.prix_vente)}</td>
                        <td className="nombre">
                          <input
                            type="number"
                            min={1}
                            step={1}
                            className="champ-saisie saisie-quantite"
                            aria-label={`Quantité de ${l.produit.nom_commercial}`}
                            value={l.qte}
                            onChange={(e) => changerQte(i, e.target.value)}
                          />
                        </td>
                        <td className="nombre">{montant(Number(l.produit.prix_vente) * (Number(l.qte) || 0))}</td>
                        <td className="cellule-actions">
                          <button type="button" className="bouton bouton-discret bouton-petit bouton-danger" onClick={() => retirer(i)}>Retirer</button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
            <div className="panneau-corps ajout-ligne">
              <RechercheProduit libelle="Ajouter un produit" valeur={null} onChange={ajouter} exclure={lignes.map((l) => l.produit.id_produit)} />
            </div>
            {erreurs.lignes && <div className="panneau-corps"><span className="champ-erreur">{erreurs.lignes}</span></div>}
          </section>
        </div>

        <aside className="panneau">
          <div className="panneau-entete"><h2>Récapitulatif</h2></div>
          <div className="panneau-corps formulaire">
            <Alerte type="erreur">{alerte}</Alerte>
            <div className="total-vente">
              <span>Total estimé</span>
              <span className="mono">{montant(total)}</span>
            </div>
            <p className="texte-discret">
              Montant définitif calculé à la validation. La TVA (20 % sur la parapharmacie) s'ajoute sur la facture.
            </p>
            {ordonnanceRequise && !idOrdonnance && (
              <Alerte type="avertissement">Un produit exige une ordonnance : la validation sera refusée sans ordonnance acceptée.</Alerte>
            )}
            <button type="button" className="bouton bouton-primaire" disabled={!pret || envoi} onClick={() => enregistrer(true)}>
              {envoi ? 'Enregistrement…' : 'Enregistrer et valider'}
            </button>
            <button type="button" className="bouton" disabled={!pret || envoi} onClick={() => enregistrer(false)}>
              Enregistrer en attente
            </button>
          </div>
        </aside>
      </div>

      {nouveauClient !== null && (
        <FormulaireClient
          nomInitial={nouveauClient}
          onFermer={() => setNouveauClient(null)}
          onEnregistre={({ message, data }) => {
            setNouveauClient(null);
            notifier(message);
            setClient(data);
          }}
        />
      )}
    </>
  );
}
