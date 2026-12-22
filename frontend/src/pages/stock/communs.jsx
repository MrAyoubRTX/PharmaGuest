import { useEffect, useState } from 'react';
import { useFormulaire } from '../../hooks/useFormulaire';
import { useDonnees } from '../../hooks/useDonnees';
import {
  creerCommandeFournisseur,
  creerMouvement,
  listerCommandesFournisseurs,
  listerLots,
  receptionnerLot,
} from '../../services/stock';
import { listerFournisseurs } from '../../services/catalogue';
import { aujourdhui, date, entier, joursAvant, montant } from '../../utils/format';
import Modale from '../../components/Modale';
import Champ from '../../components/Champ';
import Alerte from '../../components/Alerte';
import RechercheProduit from '../../components/RechercheProduit';
import { Badge } from '../../components/Badge';

const QTE_MAX = 2147483647;
const lendemain = (jour) => new Date(Date.parse(`${jour}T00:00:00Z`) + 86400000).toISOString().slice(0, 10);

/** État de péremption d'un lot : périmé, proche (≤ 30 jours) ou valide. */
export function Peremption({ valeur }) {
  const jours = joursAvant(valeur);
  if (jours === null) return '—';
  if (jours <= 0) return <><span className="mono">{date(valeur)}</span> <Badge ton="danger">Périmé</Badge></>;
  if (jours <= 30) return <><span className="mono">{date(valeur)}</span> <Badge ton="alerte">{jours === 1 ? 'Demain' : `${jours} j`}</Badge></>;
  return <span className="mono">{date(valeur)}</span>;
}

/* ------------------------------------------------------------------ */
/* Commande fournisseur (O09) — un seul produit par commande           */
/* ------------------------------------------------------------------ */
export function FormulaireCommandeFournisseur({ produitInitial = null, onFermer, onEnregistre }) {
  const fournisseurs = useDonnees(() => listerFournisseurs({ par_page: 100 }));
  const [produit, setProduit] = useState(produitInitial);
  const f = useFormulaire({
    id_fournisseur: '',
    qte_commandee: '',
    montant_cmd_fourn: '',
    date_cmd_fourn: aujourdhui(),
    date_livraison_prevue: '',
  });
  const v = f.valeurs;
  const estimation = produit && v.qte_commandee ? Number(produit.prix_achat) * Number(v.qte_commandee) : null;

  async function soumettre(e) {
    e.preventDefault();
    const champs = {
      ...v,
      id_produit: produit?.id_produit ?? null,
      montant_cmd_fourn: String(v.montant_cmd_fourn).replace(',', '.').trim(),
      date_livraison_prevue: v.date_livraison_prevue || null,
    };
    const reponse = await f.soumettre(() => creerCommandeFournisseur(champs));
    if (reponse) onEnregistre(reponse);
  }

  return (
    <Modale titre="Nouvelle commande fournisseur" onFermer={onFermer} large>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="ligne-champs">
          <Champ formulaire={f} name="id_fournisseur" libelle="Fournisseur" as="select" obligatoire>
            <option value="">{fournisseurs.chargement ? 'Chargement…' : 'Choisir…'}</option>
            {fournisseurs.donnees?.map((x) => <option key={x.id_fournisseur} value={x.id_fournisseur}>{x.raison_sociale}</option>)}
          </Champ>
          <RechercheProduit valeur={produit} onChange={setProduit} erreur={f.erreurs.id_produit} obligatoire aide="Une commande porte sur un seul produit." />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="qte_commandee" libelle="Quantité commandée" type="number" min={1} max={QTE_MAX} step={1} obligatoire />
          <Champ
            formulaire={f}
            name="montant_cmd_fourn"
            libelle="Montant (MAD)"
            inputMode="decimal"
            obligatoire
            aide={estimation !== null ? `Estimation au prix d'achat : ${montant(estimation)}` : 'Saisi librement, non calculé par le système.'}
          />
        </div>
        {estimation !== null && v.montant_cmd_fourn === '' && (
          <button type="button" className="lien-bouton" onClick={() => f.definir('montant_cmd_fourn', estimation.toFixed(2))}>
            Reprendre l'estimation ({montant(estimation)})
          </button>
        )}
        <div className="ligne-champs">
          <Champ formulaire={f} name="date_cmd_fourn" libelle="Date de commande" type="date" max={aujourdhui()} obligatoire />
          <Champ formulaire={f} name="date_livraison_prevue" libelle="Livraison prévue" type="date" min={v.date_cmd_fourn || undefined} />
        </div>
        <div className="formulaire-actions">
          <button type="button" className="bouton" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton bouton-primaire" disabled={f.envoi}>
            {f.envoi ? 'Enregistrement…' : 'Passer la commande'}
          </button>
        </div>
      </form>
    </Modale>
  );
}

/* ------------------------------------------------------------------ */
/* Réception d'un lot (O10)                                            */
/* ------------------------------------------------------------------ */
export function FormulaireReception({ commandeInitiale = null, onFermer, onEnregistre }) {
  const [produit, setProduit] = useState(commandeInitiale?.produit ?? null);
  const [commandes, setCommandes] = useState([]);
  const f = useFormulaire({
    id_cmd_fourn: commandeInitiale ? String(commandeInitiale.id_cmd_fourn) : '',
    numero_lot: '',
    qte_initiale: commandeInitiale ? String(commandeInitiale.qte_commandee) : '',
    date_reception: aujourdhui(),
    date_peremption: '',
  });
  const v = f.valeurs;

  // Commandes en cours du produit choisi (seules elles peuvent recevoir un lot).
  useEffect(() => {
    if (!produit) {
      setCommandes([]);
      return;
    }
    listerCommandesFournisseurs({ statut: 'EN_COURS', id_produit: produit.id_produit, par_page: 100 })
      .then(({ data }) => setCommandes(data))
      .catch(() => setCommandes([]));
  }, [produit]);

  const commande = commandes.find((c) => String(c.id_cmd_fourn) === String(v.id_cmd_fourn)) ?? commandeInitiale;
  const perime = v.date_peremption && v.date_peremption <= aujourdhui();
  const ecartQuantite = commande && v.id_cmd_fourn && v.qte_initiale && Number(v.qte_initiale) !== commande.qte_commandee;

  function changerProduit(p) {
    setProduit(p);
    f.definir('id_cmd_fourn', '');
  }

  async function soumettre(e) {
    e.preventDefault();
    const champs = { ...v, id_produit: produit?.id_produit ?? null, id_cmd_fourn: v.id_cmd_fourn || null };
    const reponse = await f.soumettre(() => receptionnerLot(champs));
    if (reponse) onEnregistre(reponse);
  }

  return (
    <Modale titre="Réceptionner un lot" onFermer={onFermer} large>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="ligne-champs">
          <RechercheProduit valeur={produit} onChange={changerProduit} erreur={f.erreurs.id_produit} obligatoire desactive={!!commandeInitiale} />
          <Champ
            formulaire={f}
            name="id_cmd_fourn"
            libelle="Commande fournisseur"
            as="select"
            disabled={!produit || !!commandeInitiale}
            aide={produit && commandes.length === 0 && !commandeInitiale ? 'Aucune commande en cours pour ce produit.' : 'Facultatif. La commande passera à « Livrée ».'}
            onChange={(e) => {
              f.changer(e);
              const c = commandes.find((x) => String(x.id_cmd_fourn) === e.target.value);
              if (c && !v.qte_initiale) f.definir('qte_initiale', String(c.qte_commandee));
            }}
          >
            <option value="">Aucune (lot hors commande)</option>
            {commandeInitiale && (
              <option value={commandeInitiale.id_cmd_fourn}>
                N° {commandeInitiale.id_cmd_fourn} · {commandeInitiale.fournisseur?.raison_sociale}
              </option>
            )}
            {commandes
              .filter((c) => c.id_cmd_fourn !== commandeInitiale?.id_cmd_fourn)
              .map((c) => (
                <option key={c.id_cmd_fourn} value={c.id_cmd_fourn}>
                  N° {c.id_cmd_fourn} · {c.fournisseur?.raison_sociale} · {entier(c.qte_commandee)} u. · {date(c.date_cmd_fourn)}
                </option>
              ))}
          </Champ>
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="numero_lot" libelle="Numéro de lot" maxLength={30} obligatoire />
          <Champ formulaire={f} name="qte_initiale" libelle="Quantité reçue" type="number" min={1} max={QTE_MAX} step={1} obligatoire />
        </div>
        {ecartQuantite && (
          <Alerte type="avertissement">
            Quantité différente de la quantité commandée ({entier(commande.qte_commandee)}). La réception reste possible et la commande sera livrée.
          </Alerte>
        )}
        <div className="ligne-champs">
          <Champ
            formulaire={f}
            name="date_reception"
            libelle="Date de réception"
            type="date"
            max={aujourdhui()}
            min={commande && v.id_cmd_fourn ? commande.date_cmd_fourn : undefined}
            obligatoire
          />
          <Champ
            formulaire={f}
            name="date_peremption"
            libelle="Date de péremption"
            type="date"
            min={v.date_reception ? lendemain(v.date_reception) : undefined}
            obligatoire
          />
        </div>
        {perime && <Alerte type="avertissement">Ce lot est déjà périmé : il sera enregistré mais ne sera pas vendu.</Alerte>}
        <p className="texte-discret">
          Le mouvement d'entrée est créé automatiquement. Un lot ne se modifie pas ensuite : vérifiez la saisie.
        </p>
        <div className="formulaire-actions">
          <button type="button" className="bouton" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton bouton-primaire" disabled={f.envoi}>
            {f.envoi ? 'Enregistrement…' : 'Réceptionner'}
          </button>
        </div>
      </form>
    </Modale>
  );
}

/* ------------------------------------------------------------------ */
/* Mouvement manuel (O11) — casse, perte, correction                   */
/* ------------------------------------------------------------------ */
export function FormulaireMouvement({ lotInitial = null, typeInitial = 'SORTIE', motifInitial = '', qteInitiale = '', onFermer, onEnregistre }) {
  const [produit, setProduit] = useState(lotInitial?.produit ?? null);
  const [lots, setLots] = useState(lotInitial ? [lotInitial] : []);
  const [confirmation, setConfirmation] = useState(false);
  const f = useFormulaire({
    type_mouvement: typeInitial,
    id_lot: lotInitial ? String(lotInitial.id_lot) : '',
    qte_mouvement: qteInitiale === '' ? '' : String(qteInitiale),
    motif: motifInitial,
  });
  const v = f.valeurs;

  // Lots du produit : pour une sortie, seulement ceux qui ont du stock.
  useEffect(() => {
    if (!produit || lotInitial) return;
    listerLots({ id_produit: produit.id_produit, par_page: 100 })
      .then(({ data }) => setLots(data))
      .catch(() => setLots([]));
  }, [produit, lotInitial]);

  const lotsProposes = v.type_mouvement === 'SORTIE' ? lots.filter((l) => l.qte_actuelle > 0 || String(l.id_lot) === v.id_lot) : lots;
  const lot = lots.find((l) => String(l.id_lot) === String(v.id_lot));
  const maximum = lot ? (v.type_mouvement === 'SORTIE' ? lot.qte_actuelle : QTE_MAX - lot.qte_actuelle) : QTE_MAX;

  function demander(e) {
    e.preventDefault();
    setConfirmation(true);
  }

  async function enregistrer() {
    setConfirmation(false);
    const reponse = await f.soumettre(() => creerMouvement({ ...v, id_lot: v.id_lot || null }));
    if (reponse) onEnregistre(reponse);
  }

  if (confirmation) {
    return (
      <Modale
        titre="Confirmer le mouvement"
        onFermer={() => setConfirmation(false)}
        pied={
          <>
            <button type="button" className="bouton" onClick={() => setConfirmation(false)}>Retour</button>
            <button type="button" className="bouton bouton-primaire" onClick={enregistrer}>Enregistrer le mouvement</button>
          </>
        }
      >
        <p>
          {v.type_mouvement === 'SORTIE' ? 'Sortie' : 'Entrée'} de <strong>{v.qte_mouvement || '?'}</strong> unité(s)
          {lot ? <> sur le lot <strong>{lot.numero_lot}</strong></> : ''} — {v.motif || 'sans motif'}.
        </p>
        <p className="texte-secondaire">Cette opération ne pourra pas être annulée.</p>
      </Modale>
    );
  }

  return (
    <Modale titre="Nouveau mouvement de stock" onFermer={onFermer} large>
      <form className="formulaire" onSubmit={demander} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="champ">
          <span className="champ-libelle">Type de mouvement</span>
          <div className="choix-type">
            <label className="case">
              <input type="radio" name="type_mouvement" value="SORTIE" checked={v.type_mouvement === 'SORTIE'} onChange={f.changer} />
              Sortie (casse, perte, destruction)
            </label>
            <label className="case">
              <input type="radio" name="type_mouvement" value="ENTREE" checked={v.type_mouvement === 'ENTREE'} onChange={f.changer} />
              Entrée (correction d'inventaire)
            </label>
          </div>
          {f.erreurs.type_mouvement && <span className="champ-erreur">{f.erreurs.type_mouvement}</span>}
        </div>
        <div className="ligne-champs">
          <RechercheProduit
            valeur={produit}
            onChange={(p) => {
              setProduit(p);
              f.definir('id_lot', '');
            }}
            desactive={!!lotInitial}
            obligatoire
          />
          <Champ formulaire={f} name="id_lot" libelle="Lot" as="select" disabled={!produit || !!lotInitial} obligatoire>
            <option value="">{produit && lotsProposes.length === 0 ? 'Aucun lot disponible' : 'Choisir…'}</option>
            {lotsProposes.map((l) => (
              <option key={l.id_lot} value={l.id_lot}>
                {l.numero_lot} · {entier(l.qte_actuelle)} en stock · péremption {date(l.date_peremption)}
                {joursAvant(l.date_peremption) <= 0 ? ' (périmé)' : ''}
              </option>
            ))}
          </Champ>
        </div>
        <div className="ligne-champs">
          <Champ
            formulaire={f}
            name="qte_mouvement"
            libelle="Quantité"
            type="number"
            min={1}
            max={maximum}
            step={1}
            obligatoire
            aide={lot ? (v.type_mouvement === 'SORTIE' ? `Au plus ${entier(lot.qte_actuelle)} (stock du lot).` : `Stock actuel du lot : ${entier(lot.qte_actuelle)}.`) : undefined}
          />
          <Champ formulaire={f} name="motif" libelle="Motif" maxLength={200} obligatoire placeholder="Boîtes endommagées, inventaire…" />
        </div>
        <p className="texte-discret">Un mouvement est définitif : il ne peut être ni modifié ni supprimé. Une erreur se corrige par un mouvement inverse.</p>
        <div className="formulaire-actions">
          <button type="button" className="bouton" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton bouton-primaire" disabled={f.envoi}>
            {f.envoi ? 'Enregistrement…' : 'Continuer'}
          </button>
        </div>
      </form>
    </Modale>
  );
}
