import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { LogOut, Menu } from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import { menuPour } from '../routes/navigation';
import { ROLES } from '../utils/libelles';
import { initiales, nomComplet } from '../utils/format';
import Logo from '../components/Logo';
import Confirmation from '../components/Confirmation';

/** Mise en page de l'application connectée : menu latéral par rôle, en-tête, contenu. */
export default function AppLayout() {
  const { utilisateur, deconnecter } = useAuth();
  const [menuOuvert, setMenuOuvert] = useState(false);
  const [confirmerSortie, setConfirmerSortie] = useState(false);
  const location = useLocation();
  const navigate = useNavigate();

  useEffect(() => setMenuOuvert(false), [location.pathname]);

  async function quitter() {
    await deconnecter();
    navigate('/connexion', { replace: true });
  }

  return (
    <div className="app">
      <aside className={`menu ${menuOuvert ? 'ouvert' : ''}`}>
        <Link to="/" className="menu-marque">
          <Logo className="menu-logo" />
          PharmaGest
        </Link>
        <nav className="menu-nav" aria-label="Navigation principale">
          {menuPour(utilisateur.role).map((groupe) => (
            <div key={groupe.groupe} className="menu-groupe">
              <div className="menu-titre">{groupe.groupe}</div>
              {groupe.liens.map(({ vers, exact, libelle, icone: Icone }) => (
                <NavLink key={vers} to={vers} end={exact} className="menu-lien">
                  <Icone aria-hidden="true" />
                  {libelle}
                </NavLink>
              ))}
            </div>
          ))}
        </nav>
        <div className="menu-pied">Session valable 8 heures</div>
      </aside>

      {/* Sur petit écran : un clic à côté du menu ouvert le referme */}
      {menuOuvert && <button type="button" className="menu-voile" aria-label="Fermer le menu" onClick={() => setMenuOuvert(false)} />}

      <div className="principal">
        <header className="entete">
          <div className="entete-gauche">
            <button
              type="button"
              className="bouton bouton-discret bouton-petit bouton-menu"
              onClick={() => setMenuOuvert((o) => !o)}
              aria-expanded={menuOuvert}
              aria-label="Menu"
            >
              <Menu aria-hidden="true" />
            </button>
            <span className="entete-role">{ROLES[utilisateur.role]}</span>
          </div>
          <div className="entete-utilisateur">
            <Link to="/mon-compte" className="entete-compte" title="Mon compte">
              <span className="avatar" aria-hidden="true">{initiales(utilisateur)}</span>
              <span className="entete-nom">{nomComplet(utilisateur)}</span>
            </Link>
            <button type="button" className="bouton bouton-petit" onClick={() => setConfirmerSortie(true)} aria-label="Se déconnecter">
              <LogOut aria-hidden="true" />
              <span className="texte-bouton">Se déconnecter</span>
            </button>
          </div>
        </header>
        <main className="contenu">
          <Outlet />
        </main>
      </div>

      {confirmerSortie && (
        <Confirmation
          titre="Se déconnecter"
          libelle="Se déconnecter"
          onFermer={() => setConfirmerSortie(false)}
          onConfirmer={quitter}
        >
          <p>Voulez-vous vraiment vous déconnecter ?</p>
          <p className="texte-secondaire">Vous devrez saisir à nouveau votre e-mail et votre mot de passe.</p>
        </Confirmation>
      )}
    </div>
  );
}
