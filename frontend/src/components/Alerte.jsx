/** Message encadré : type = erreur | succes | avertissement | info. */
export default function Alerte({ type = 'info', children }) {
  if (!children) return null;
  return (
    <div className={`alerte alerte-${type}`} role={type === 'erreur' ? 'alert' : undefined}>
      {children}
    </div>
  );
}
