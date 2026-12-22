import { Link } from 'react-router-dom';

export default function AccesRefuse() {
  return (
    <div className="page-message">
      <h1>Accès non autorisé</h1>
      <p>Cette page n'est pas disponible pour votre rôle.</p>
      <Link to="/" className="bouton">Retour à l'accueil</Link>
    </div>
  );
}
