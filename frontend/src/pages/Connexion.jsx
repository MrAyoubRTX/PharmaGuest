import { useState } from 'react';
import { Navigate, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { ApiError } from '../services/http';
import Alerte from '../components/Alerte';
import Logo from '../components/Logo';

const ROLES_ACCES = [
  { titre: 'Pharmacien', texte: 'Ventes au comptoir, ordonnances, factures et remise.' },
  { titre: 'Préparateur', texte: 'Préparation des commandes validées.' },
  { titre: 'Gestionnaire de stock', texte: 'Catalogue, lots, mouvements et commandes fournisseurs.' },
  { titre: 'Administrateur', texte: 'Comptes du personnel et état du système.' },
];

export default function Connexion() {
  const { utilisateur, connecter, messageSession } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [email, setEmail] = useState('');
  const [motDePasse, setMotDePasse] = useState('');
  const [erreurs, setErreurs] = useState({});
  const [alerte, setAlerte] = useState('');
  const [envoi, setEnvoi] = useState(false);

  if (utilisateur) return <Navigate to="/" replace />;

  async function soumettre(e) {
    e.preventDefault();
    setEnvoi(true);
    setErreurs({});
    setAlerte('');
    try {
      await connecter(email.trim(), motDePasse);
      navigate(location.state?.depuis ?? '/', { replace: true });
    } catch (err) {
      if (err instanceof ApiError && err.erreurs) {
        setErreurs(Object.fromEntries(Object.entries(err.erreurs).map(([c, m]) => [c, m[0]])));
      } else {
        setAlerte(err.message); // 401 identifiants, 403 compte désactivé, 429 trop de tentatives
      }
      setMotDePasse('');
    } finally {
      setEnvoi(false);
    }
  }

  return (
    <div className="connexion">
      <section className="connexion-cote">
        <div className="connexion-marque">
          <Logo className="menu-logo" clair />
          PharmaGest
        </div>
        <div className="connexion-texte">
          <h2>Système d'information de la pharmacie.</h2>
          <ul className="connexion-points">
            {ROLES_ACCES.map((r) => (
              <li key={r.titre}>
                <strong>{r.titre}</strong>
                {r.texte}
              </li>
            ))}
          </ul>
        </div>
        <p className="connexion-pied">Accès réservé au personnel. Les comptes sont créés par un administrateur.</p>
      </section>

      <section className="connexion-formulaire">
        <div className="connexion-boite">
          <div className="connexion-marque-mobile">
            <Logo className="menu-logo" />
            PharmaGest
          </div>
          <h1>Connexion</h1>
          <p>Identifiez-vous avec votre adresse e-mail professionnelle.</p>

          <form className="formulaire" onSubmit={soumettre} noValidate>
            <Alerte type="avertissement">{!alerte && messageSession}</Alerte>
            <Alerte type="erreur">{alerte}</Alerte>

            <div className="champ">
              <label className="champ-libelle" htmlFor="email">Adresse e-mail</label>
              <input
                id="email"
                type="email"
                className="champ-saisie"
                autoComplete="username"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                maxLength={100}
                aria-invalid={erreurs.email_personnel ? 'true' : undefined}
                required
                autoFocus
              />
              {erreurs.email_personnel && <span className="champ-erreur">{erreurs.email_personnel}</span>}
            </div>

            <div className="champ">
              <label className="champ-libelle" htmlFor="mot-de-passe">Mot de passe</label>
              <input
                id="mot-de-passe"
                type="password"
                className="champ-saisie"
                autoComplete="current-password"
                value={motDePasse}
                onChange={(e) => setMotDePasse(e.target.value)}
                maxLength={255}
                aria-invalid={erreurs.mot_de_passe ? 'true' : undefined}
                required
              />
              {erreurs.mot_de_passe && <span className="champ-erreur">{erreurs.mot_de_passe}</span>}
            </div>

            <button type="submit" className="bouton bouton-primaire" disabled={envoi}>
              {envoi ? 'Connexion…' : 'Se connecter'}
            </button>
          </form>

          <p className="connexion-note">
            Mot de passe oublié ? Demandez à un administrateur de le réinitialiser.
          </p>
        </div>
      </section>
    </div>
  );
}
