import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Chargement } from '../components/Etats';

/** Protège un groupe de routes : connexion obligatoire et, si `roles` est donné, rôle autorisé. */
export default function RequireRole({ roles }) {
  const { utilisateur, chargement } = useAuth();
  const location = useLocation();

  if (chargement) return <Chargement texte="Ouverture de la session…" />;
  if (!utilisateur) return <Navigate to="/connexion" replace state={{ depuis: location.pathname }} />;
  if (roles && !roles.includes(utilisateur.role)) return <Navigate to="/acces-refuse" replace />;
  return <Outlet />;
}
