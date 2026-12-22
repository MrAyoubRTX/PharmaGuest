/** Marque PharmaGest : croix de pharmacie dans un carré arrondi. */
export default function Logo({ className, clair }) {
  return (
    <svg className={className} viewBox="0 0 32 32" aria-hidden="true">
      <rect width="32" height="32" rx="7" fill={clair ? '#ffffff' : 'var(--primaire)'} />
      <path d="M13 8h6v5h5v6h-5v5h-6v-5H8v-6h5z" fill={clair ? 'var(--primaire-fonce)' : '#ffffff'} />
    </svg>
  );
}
