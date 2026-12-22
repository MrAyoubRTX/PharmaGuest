import { useState } from 'react';
import { useFormulaire, videsEnNull } from '../../hooks/useFormulaire';
import { creerClient, creerOrdonnance, modifierClient } from '../../services/ventes';
import { aujourdhui, ilYaTroisMois } from '../../utils/format';
import Modale from '../../components/Modale';
import Champ from '../../components/Champ';
import Alerte from '../../components/Alerte';
import RechercheClient from '../../components/RechercheClient';

/** Fiche client (création ou modification) — O13. `nomInitial` préremplit le nom depuis une recherche. */
export function FormulaireClient({ client = {}, nomInitial = '', onFermer, onEnregistre }) {
  const creation = !client.id_client;
  const f = useFormulaire({
    nom_client: client.nom_client ?? nomInitial,
    prenom_client: client.prenom_client ?? '',
    tel_client: client.tel_client ?? '',
    email_client: client.email_client ?? '',
    adresse_client: client.adresse_client ?? '',
  });

  async function soumettre(e) {
    e.preventDefault();
    const champs = videsEnNull(f.valeurs);
    const reponse = await f.soumettre(() => (creation ? creerClient(champs) : modifierClient(client.id_client, champs)));
    if (reponse) onEnregistre(reponse);
  }

  return (
    <Modale titre={creation ? 'Nouveau client' : 'Modifier le client'} onFermer={onFermer}>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="ligne-champs">
          <Champ formulaire={f} name="prenom_client" libelle="Prénom" maxLength={50} obligatoire autoFocus />
          <Champ formulaire={f} name="nom_client" libelle="Nom" maxLength={50} obligatoire />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="tel_client" libelle="Téléphone" type="tel" maxLength={20} />
          <Champ formulaire={f} name="email_client" libelle="E-mail" type="email" maxLength={100} />
        </div>
        <Champ formulaire={f} name="adresse_client" libelle="Adresse" maxLength={200} />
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

/** Ordonnance d'un client (O14), créée « à vérifier ». */
export function FormulaireOrdonnance({ clientInitial = null, onFermer, onEnregistre }) {
  const [client, setClient] = useState(clientInitial);
  const f = useFormulaire({ medecin_prescripteur: '', date_ordonnance: aujourdhui() });
  const ancienne = f.valeurs.date_ordonnance && f.valeurs.date_ordonnance < ilYaTroisMois();

  async function soumettre(e) {
    e.preventDefault();
    const reponse = await f.soumettre(() => creerOrdonnance({ ...f.valeurs, id_client: client?.id_client ?? null }));
    if (reponse) onEnregistre(reponse);
  }

  return (
    <Modale titre="Nouvelle ordonnance" onFermer={onFermer}>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <RechercheClient valeur={client} onChange={setClient} erreur={f.erreurs.id_client} obligatoire desactive={!!clientInitial} />
        <Champ formulaire={f} name="medecin_prescripteur" libelle="Médecin prescripteur" maxLength={100} obligatoire />
        <Champ formulaire={f} name="date_ordonnance" libelle="Date de l'ordonnance" type="date" max={aujourdhui()} obligatoire />
        {ancienne && (
          <Alerte type="avertissement">
            Ordonnance de plus de 3 mois : elle peut être enregistrée mais ne pourra pas justifier une vente.
          </Alerte>
        )}
        <p className="texte-discret">L'ordonnance est enregistrée « à vérifier ». Elle doit être acceptée avant d'être rattachée à une vente.</p>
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

/**
 * Ordonnances qu'une vente peut justifier, d'après la fiche client (GET /clients/{id}) :
 * acceptées, de moins de 3 mois et non utilisées par une autre commande non annulée
 * (mêmes conditions que le trigger SQL, qui reste seul juge).
 */
export function ordonnancesUtilisables(client, idCommande = null) {
  if (!client?.ordonnances) return [];
  const utilisees = new Set(
    (client.commandes ?? [])
      .filter((c) => c.id_ordonnance && c.statut_commande !== 'ANNULEE' && c.id_commande !== idCommande)
      .map((c) => c.id_ordonnance),
  );
  const limite = ilYaTroisMois();
  return client.ordonnances.filter(
    (o) => o.statut_ordonnance === 'ACCEPTEE' && o.date_ordonnance >= limite && !utilisees.has(o.id_ordonnance),
  );
}
