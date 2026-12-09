import Link from "next/link";

export function Logo({ light = false }: { light?: boolean }) {
  return (
    <Link href="/" className="flex items-center gap-2.5">
      <svg width="38" height="38" viewBox="0 0 40 40" aria-hidden>
        <circle cx="20" cy="20" r="19" fill="#0b2a5b" />
        <path d="M5 20a15 15 0 0 1 30 0z" fill="#f2b705" />
        <rect x="5" y="20" width="30" height="7" fill="#1d4e9e" />
        <path d="M5 27h30a15 15 0 0 1-30 0z" fill="#c8102e" />
        <circle cx="20" cy="20" r="19" fill="none" stroke="#fff" strokeWidth="1.5" />
      </svg>
      <span className="leading-tight">
        <span className={`block font-display text-lg font-bold ${light ? "text-white" : "text-navy"}`}>Ecuachamber</span>
        <span className={`block text-[10px] font-semibold uppercase tracking-widest ${light ? "text-gold" : "text-muted"}`}>
          Ecuadorian American Chamber
        </span>
      </span>
    </Link>
  );
}
