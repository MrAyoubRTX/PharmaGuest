import { createContext, useCallback, useContext, useMemo, useState } from 'react';

// Notifications brèves après une action (« Produit créé. »). Disparaissent seules.
const NotificationContext = createContext(null);

let compteur = 0;

export function NotificationProvider({ children }) {
  const [notifications, setNotifications] = useState([]);

  const retirer = useCallback((id) => setNotifications((liste) => liste.filter((n) => n.id !== id)), []);

  const notifier = useCallback(
    (texte, type = 'succes') => {
      const id = ++compteur;
      setNotifications((liste) => [...liste, { id, texte, type }]);
      setTimeout(() => retirer(id), type === 'erreur' ? 6000 : 3500);
    },
    [retirer],
  );

  const valeur = useMemo(() => ({ notifier }), [notifier]);

  return (
    <NotificationContext.Provider value={valeur}>
      {children}
      <div className="notifications" role="status" aria-live="polite">
        {notifications.map((n) => (
          <div key={n.id} className={`notification ${n.type === 'erreur' ? 'notification-erreur' : ''}`}>
            {n.texte}
          </div>
        ))}
      </div>
    </NotificationContext.Provider>
  );
}

export const useNotification = () => useContext(NotificationContext);
