import { useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { useNotification } from '../../context/NotificationContext';
import { useDonnees } from '../../hooks/useDonnees';
import { useListe } from '../../hooks/useListe';
import { useFormulaire, videsEnNull } from '../../hooks/useFormulaire';
import { creerProduit, listerCategories, listerProduits, modifierProduit, supprimerProduit } from '../../services/catalogue';
import { TYPES_PRODUIT, options } from '../../utils/libelles';
import { entier, montant } from '../../utils/format';
import PageEntete from '../../components/PageEntete';
import Champ from '../../components/Champ';
import Modale from '../../components/Modale';
import { ConfirmationSuppression } from '../../components/Confirmation';
import Alerte from '../../components/Alerte';
import Pagination from '../../components/Pagination';
import { Badge, Etiquette } from '../../components/Badge';
import { Donnees, Vide } from '../../components/Etats';

export default function Produits() {
  const { aLeRole } = useAuth();
  const gestion = aLeRole('GESTIONNAIRE');
  const { notifier } = useNotification();
  const liste = useListe(listerProduits, { q: '', id_categorie: '', type_produit: '', ordonnance_obligatoire: '' });
  const categories = useDonnees(listerCategories);
  const [edition, setEdition] = useState(null);
  const [suppression, setSuppression] = useState(null);
  const filtre = (e) => liste.filtrer(e.target.name, e.target.value);

  return (
    <>
      <PageEntete
        titre="Produits"
        description={gestion ? 'Catalogue des médicaments et produits de parapharmacie.' : 'Catalogue en lecture seule.'}
        actions={gestion && <button type="button" className="bouton bouton-primaire" onClick={() => setEdition({})}>Nouveau produit</button>}
      />

      <section className="panneau">
        <div className="filtres">
          <input
            type="search"
            name="q"
            className="champ-saisie recherche"
            placeholder="Rechercher par nom commercial"
            aria-label="Rechercher un produit"
            value={liste.filtres.q}
            onChange={filtre}
          />
          <select name="id_categorie" className="champ-saisie" value={liste.filtres.id_categorie} onChange={filtre} aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            {categories.donnees?.map((c) => <option key={c.id_categorie} value={c.id_categorie}>{c.libelle}</option>)}
          </select>
          <select name="type_produit" className="champ-saisie" value={liste.filtres.type_produit} onChange={filtre} aria-label="Type">
            <option value="">Tous les types</option>
            {options(TYPES_PRODUIT).map((o) => <option key={o.valeur} value={o.valeur}>{o.libelle}</option>)}
          </select>
          <select name="ordonnance_obligatoire" className="champ-saisie" value={liste.filtres.ordonnance_obligatoire} onChange={filtre} aria-label="Ordonnance">
            <option value="">Avec ou sans ordonnance</option>
            <option value="1">Sur ordonnance</option>
            <option value="0">Sans ordonnance</option>
          </select>
        </div>

        <Donnees etat={liste} vide={<Vide titre="Aucun produit ne correspond à ces critères." />}>
          <div className="tableau-conteneur">
            <table className="tableau">
              <thead>
                <tr>
                  <th>Produit</th>
                  <th>Catégorie</th>
                  <th>Type</th>
                  {gestion && <th className="nombre">Prix d'achat</th>}
                  <th className="nombre">Prix de vente</th>
                  <th className="nombre">Seuil d'alerte</th>
                  <th>Ordonnance</th>
                  {gestion && <th className="cellule-actions"><span className="sr-only">Actions</span></th>}
                </tr>
              </thead>
              <tbody>
                {liste.donnees?.map((p) => (
                  <tr key={p.id_produit}>
                    <td>
                      <span className="cellule-principale">{p.nom_commercial}</span>
                      {(p.forme || p.dosage) && (
                        <span className="cellule-secondaire">{[p.forme, p.dosage].filter(Boolean).join(' · ')}</span>
                      )}
                    </td>
                    <td>{p.categorie?.libelle ?? '—'}</td>
                    <td><Etiquette>{TYPES_PRODUIT[p.type_produit]}</Etiquette></td>
                    {gestion && <td className="nombre">{montant(p.prix_achat)}</td>}
                    <td className="nombre">{montant(p.prix_vente)}</td>
                    <td className="nombre">{entier(p.seuil_alerte)}</td>
                    <td>{p.ordonnance_obligatoire ? <Badge ton="alerte">Obligatoire</Badge> : <span className="texte-discret">Non</span>}</td>
                    {gestion && (
                      <td className="cellule-actions">
                        <button type="button" className="bouton bouton-discret bouton-petit" onClick={() => setEdition(p)}>Modifier</button>
                        <button type="button" className="bouton bouton-discret bouton-petit bouton-danger" onClick={() => setSuppression(p)}>Supprimer</button>
                      </td>
                    )}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Donnees>
        <Pagination meta={liste.meta} onPage={liste.setPage} />
      </section>

      {edition && (
        <FormulaireProduit
          produit={edition}
          categories={categories.donnees ?? []}
          onFermer={() => setEdition(null)}
          onEnregistre={(message) => {
            setEdition(null);
            notifier(message);
            liste.recharger();
          }}
        />
      )}

      {suppression && (
        <ConfirmationSuppression
          element="ce produit"
          nom={suppression.nom_commercial}
          onFermer={() => setSuppression(null)}
          onConfirmer={async () => {
            const { message } = await supprimerProduit(suppression.id_produit);
            notifier(message);
            liste.recharger();
          }}
        >
          <p className="texte-discret mt-2">Impossible si le produit figure dans une vente, un lot ou une commande fournisseur.</p>
        </ConfirmationSuppression>
      )}
    </>
  );
}

/** Virgule décimale acceptée à la saisie, convertie en point pour l'API. */
const enNombre = (valeur) => (typeof valeur === 'string' ? valeur.replace(',', '.').trim() : valeur);

function FormulaireProduit({ produit, categories, onFermer, onEnregistre }) {
  const creation = !produit.id_produit;
  const f = useFormulaire({
    nom_commercial: produit.nom_commercial ?? '',
    type_produit: produit.type_produit ?? 'MEDICAMENT',
    forme: produit.forme ?? '',
    dosage: produit.dosage ?? '',
    prix_achat: produit.prix_achat ?? '',
    prix_vente: produit.prix_vente ?? '',
    seuil_alerte: produit.seuil_alerte ?? '',
    ordonnance_obligatoire: produit.ordonnance_obligatoire ?? false,
    id_categorie: produit.id_categorie ?? '',
  });
  const v = f.valeurs;
  const margeNegative = v.prix_achat !== '' && v.prix_vente !== '' && Number(enNombre(v.prix_vente)) < Number(enNombre(v.prix_achat));

  async function soumettre(e) {
    e.preventDefault();
    const champs = videsEnNull({ ...v, prix_achat: enNombre(v.prix_achat), prix_vente: enNombre(v.prix_vente) });
    const reponse = await f.soumettre(() => (creation ? creerProduit(champs) : modifierProduit(produit.id_produit, champs)));
    if (reponse) onEnregistre(reponse.message);
  }

  return (
    <Modale titre={creation ? 'Nouveau produit' : 'Modifier le produit'} onFermer={onFermer} large>
      <form className="formulaire" onSubmit={soumettre} noValidate>
        <Alerte type="erreur">{f.alerte}</Alerte>
        <div className="ligne-champs">
          <Champ formulaire={f} name="nom_commercial" libelle="Nom commercial" maxLength={100} obligatoire autoFocus />
          <Champ formulaire={f} name="id_categorie" libelle="Catégorie" as="select" obligatoire>
            <option value="">Choisir…</option>
            {categories.map((c) => <option key={c.id_categorie} value={c.id_categorie}>{c.libelle}</option>)}
          </Champ>
        </div>
        <div className="ligne-champs">
          <Champ
            formulaire={f}
            name="type_produit"
            libelle="Type"
            as="select"
            options={options(TYPES_PRODUIT)}
            aide="Détermine la TVA : 0 % médicament, 20 % parapharmacie."
            obligatoire
          />
          <Champ formulaire={f} name="seuil_alerte" libelle="Seuil d'alerte" type="number" min={0} max={2147483647} step={1} obligatoire aide="Alerte quand le stock non périmé est inférieur ou égal." />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="forme" libelle="Forme" maxLength={50} placeholder="Comprimé, sirop…" />
          <Champ formulaire={f} name="dosage" libelle="Dosage" maxLength={30} placeholder="1000 mg" />
        </div>
        <div className="ligne-champs">
          <Champ formulaire={f} name="prix_achat" libelle="Prix d'achat (MAD)" inputMode="decimal" obligatoire />
          <Champ formulaire={f} name="prix_vente" libelle="Prix de vente (MAD)" inputMode="decimal" obligatoire />
        </div>
        {margeNegative && <Alerte type="avertissement">Le prix de vente est inférieur au prix d'achat.</Alerte>}
        <Champ formulaire={f} name="ordonnance_obligatoire" libelle="Délivrance sur ordonnance uniquement" type="checkbox" />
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
