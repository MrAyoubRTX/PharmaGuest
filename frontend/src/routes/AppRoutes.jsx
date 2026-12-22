import { Navigate, Route, Routes } from 'react-router-dom';
import RequireRole from './RequireRole';
import { ROLES } from './navigation';
import AppLayout from '../layouts/AppLayout';
import Connexion from '../pages/Connexion';
import AccesRefuse from '../pages/AccesRefuse';
import Introuvable from '../pages/Introuvable';
import TableauDeBord from '../pages/TableauDeBord';
import MonCompte from '../pages/MonCompte';
import Produits from '../pages/catalogue/Produits';
import Categories from '../pages/catalogue/Categories';
import Fournisseurs from '../pages/catalogue/Fournisseurs';
import Alertes from '../pages/stock/Alertes';
import Lots from '../pages/stock/Lots';
import Mouvements from '../pages/stock/Mouvements';
import CommandesFournisseurs from '../pages/stock/CommandesFournisseurs';
import Clients from '../pages/ventes/Clients';
import ClientDetail from '../pages/ventes/ClientDetail';
import Ordonnances from '../pages/ventes/Ordonnances';
import Commandes from '../pages/ventes/Commandes';
import CommandeDetail from '../pages/ventes/CommandeDetail';
import NouvelleVente from '../pages/ventes/NouvelleVente';
import Preparations from '../pages/ventes/Preparations';
import Factures, { FactureDetail } from '../pages/ventes/Factures';
import Personnel from '../pages/admin/Personnel';
import MembreDetail from '../pages/admin/MembreDetail';
import Systeme from '../pages/admin/Systeme';

const { A, PH, PR, G } = ROLES;

/** Routes de l'application. Les rôles reprennent la matrice d'accès de l'API. */
export default function AppRoutes() {
  return (
    <Routes>
      <Route path="/connexion" element={<Connexion />} />

      <Route element={<RequireRole />}>
        <Route element={<AppLayout />}>
          <Route index element={<TableauDeBord />} />
          <Route path="mon-compte" element={<MonCompte />} />
          <Route path="acces-refuse" element={<AccesRefuse />} />

          <Route element={<RequireRole roles={[A, PH, PR]} />}>
            <Route path="commandes" element={<Commandes />} />
            <Route path="commandes/:id" element={<CommandeDetail />} />
          </Route>
          <Route element={<RequireRole roles={[PH]} />}>
            <Route path="ventes/nouvelle" element={<NouvelleVente />} />
            <Route path="clients" element={<Clients />} />
            <Route path="clients/:id" element={<ClientDetail />} />
            <Route path="ordonnances" element={<Ordonnances />} />
            <Route path="factures" element={<Factures />} />
            <Route path="factures/:id" element={<FactureDetail />} />
          </Route>
          <Route element={<RequireRole roles={[PR]} />}>
            <Route path="preparations" element={<Preparations />} />
          </Route>
          <Route element={<RequireRole roles={[G, PH]} />}>
            <Route path="catalogue" element={<Navigate to="/catalogue/produits" replace />} />
            <Route path="catalogue/produits" element={<Produits />} />
            <Route path="catalogue/categories" element={<Categories />} />
            <Route path="fournisseurs" element={<Fournisseurs />} />
          </Route>
          <Route element={<RequireRole roles={[G]} />}>
            <Route path="stock" element={<Navigate to="/stock/alertes" replace />} />
            <Route path="stock/alertes" element={<Alertes />} />
            <Route path="stock/lots" element={<Lots />} />
            <Route path="stock/mouvements" element={<Mouvements />} />
            <Route path="approvisionnement" element={<CommandesFournisseurs />} />
          </Route>
          <Route element={<RequireRole roles={[A]} />}>
            <Route path="personnel" element={<Personnel />} />
            <Route path="personnel/:cin" element={<MembreDetail />} />
            <Route path="systeme" element={<Systeme />} />
          </Route>

          <Route path="*" element={<Introuvable />} />
        </Route>
      </Route>
    </Routes>
  );
}
