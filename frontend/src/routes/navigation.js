// Menu latéral par rôle. Chaque lien n'apparaît que pour les rôles autorisés par l'API (§7.9).
// Icônes : bibliothèque Lucide (traits fins, même taille partout).
import {
  ArrowLeftRight, Boxes, ClipboardCheck, ClipboardList, FileText, LayoutDashboard, Package, PackagePlus,
  Receipt, Settings, ShoppingCart, Tags, TriangleAlert, Truck, UserRound, Users,
} from 'lucide-react';

const A = 'ADMINISTRATEUR';
const PH = 'PHARMACIEN';
const PR = 'PREPARATEUR';
const G = 'GESTIONNAIRE';

export const NAVIGATION = [
  {
    groupe: 'Général',
    liens: [{ libelle: "Vue d'ensemble", vers: '/', roles: [A, PH, PR, G], exact: true, icone: LayoutDashboard }],
  },
  {
    groupe: 'Comptoir',
    liens: [
      { libelle: 'Nouvelle vente', vers: '/ventes/nouvelle', roles: [PH], icone: Receipt },
      { libelle: 'À préparer', vers: '/preparations', roles: [PR], icone: ClipboardCheck },
      { libelle: 'Commandes', vers: '/commandes', roles: [A, PH, PR], icone: ShoppingCart },
      { libelle: 'Factures', vers: '/factures', roles: [PH], icone: FileText },
    ],
  },
  {
    groupe: 'Patients',
    liens: [
      { libelle: 'Clients', vers: '/clients', roles: [PH], icone: UserRound },
      { libelle: 'Ordonnances', vers: '/ordonnances', roles: [PH], icone: ClipboardList },
    ],
  },
  {
    groupe: 'Stock',
    liens: [
      { libelle: 'Alertes', vers: '/stock/alertes', roles: [G], icone: TriangleAlert },
      { libelle: 'Lots', vers: '/stock/lots', roles: [G], icone: Boxes },
      { libelle: 'Mouvements', vers: '/stock/mouvements', roles: [G], icone: ArrowLeftRight },
      { libelle: 'Commandes fournisseurs', vers: '/approvisionnement', roles: [G], icone: PackagePlus },
    ],
  },
  {
    groupe: 'Catalogue',
    liens: [
      { libelle: 'Produits', vers: '/catalogue/produits', roles: [G, PH], icone: Package },
      { libelle: 'Catégories', vers: '/catalogue/categories', roles: [G, PH], icone: Tags },
      { libelle: 'Fournisseurs', vers: '/fournisseurs', roles: [G, PH], icone: Truck },
    ],
  },
  {
    groupe: 'Administration',
    liens: [
      { libelle: 'Personnel', vers: '/personnel', roles: [A], icone: Users },
      { libelle: 'Système', vers: '/systeme', roles: [A], icone: Settings },
    ],
  },
];

/** Groupes de menu visibles pour un rôle (groupes vides retirés). */
export function menuPour(role) {
  return NAVIGATION.map((g) => ({ ...g, liens: g.liens.filter((l) => l.roles.includes(role)) })).filter((g) => g.liens.length > 0);
}

export const ROLES = { A, PH, PR, G };
