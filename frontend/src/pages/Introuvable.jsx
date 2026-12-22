import { Link } from 'react-router-dom';

export default function Introuvable() {
  return (
    <div className="page-message">
      <h1>Page introuvable</h1>
      <p>L'adresse demandée n'existe pas.</p>
      <Link to="/" className="bouton">Retour à l'accueil</Link>
    </div>
  );
}
