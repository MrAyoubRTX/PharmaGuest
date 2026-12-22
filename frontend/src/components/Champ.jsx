import { useId } from 'react';

/**
 * Champ de formulaire relié à useFormulaire.
 * <Champ formulaire={f} name="nom_client" libelle="Nom" obligatoire maxLength={50} />
 * as="select" (avec `options` [{ valeur, libelle }] ou des enfants <option>), as="textarea", type="checkbox".
 */
export default function Champ({ formulaire, name, libelle, aide, obligatoire, as = 'input', options, children, ...props }) {
  const id = useId();
  const erreur = formulaire.erreurs[name];
  const valeur = formulaire.valeurs[name];

  if (props.type === 'checkbox') {
    return (
      <div className="champ">
        <label className="case" htmlFor={id}>
          <input id={id} name={name} checked={!!valeur} onChange={formulaire.changer} {...props} />
          {libelle}
        </label>
        {aide && <span className="champ-aide">{aide}</span>}
        {erreur && <span className="champ-erreur">{erreur}</span>}
      </div>
    );
  }

  const commun = {
    id,
    name,
    value: valeur ?? '',
    onChange: formulaire.changer,
    className: 'champ-saisie',
    'aria-invalid': erreur ? 'true' : undefined,
    'aria-describedby': erreur || aide ? `${id}-info` : undefined,
    required: obligatoire,
    ...props,
  };

  let saisie;
  if (as === 'select') {
    saisie = (
      <select {...commun}>
        {options ? options.map((o) => <option key={o.valeur} value={o.valeur}>{o.libelle}</option>) : children}
      </select>
    );
  } else if (as === 'textarea') {
    saisie = <textarea {...commun} />;
  } else {
    saisie = <input {...commun} />;
  }

  return (
    <div className="champ">
      <label className="champ-libelle" htmlFor={id}>
        {libelle}
        {obligatoire && <span className="champ-obligatoire" aria-hidden="true">*</span>}
      </label>
      {saisie}
      <span id={`${id}-info`}>
        {erreur ? <span className="champ-erreur">{erreur}</span> : aide && <span className="champ-aide">{aide}</span>}
      </span>
    </div>
  );
}
