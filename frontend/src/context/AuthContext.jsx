import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { jeton, quandSessionPerdue } from '../services/http';
import * as authApi from '../services/auth';

// Utilisateur connecté, connexion, déconnexion et restauration de la session.
const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [utilisateur, setUtilisateur] = useState(null); // objet « personnel » de l'API
  const [chargement, setChargement] = useState(true); // restauration au démarrage
  const [messageSession, setMessageSession] = useState('');

  useEffect(() => {
    quandSessionPerdue((message) => {
      setUtilisateur(null);
      setMessageSession(message);
    });

    if (!jeton.lire()) {
      setChargement(false);
      return;
    }
    authApi
      .moi()
      .then(({ data }) => setUtilisateur(data))
      .catch(() => jeton.effacer())
      .finally(() => setChargement(false));
  }, []);

  const connecter = useCallback(async (email, motDePasse) => {
    const { data } = await authApi.connexion(email, motDePasse);
    jeton.ecrire(data.token);
    setMessageSession('');
    setUtilisateur(data.personnel);
    return data.personnel;
  }, []);

  const deconnecter = useCallback(async () => {
    try {
      await authApi.deconnexion();
    } catch {
      // Jeton déjà invalide : sans importance.
    }
    jeton.effacer();
    setUtilisateur(null);
  }, []);

  const valeur = useMemo(
    () => ({
      utilisateur,
      setUtilisateur,
      chargement,
      messageSession,
      connecter,
      deconnecter,
      aLeRole: (...roles) => !!utilisateur && roles.includes(utilisateur.role),
    }),
    [utilisateur, chargement, messageSession, connecter, deconnecter],
  );

  return <AuthContext.Provider value={valeur}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);
