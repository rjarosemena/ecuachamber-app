import Link from "next/link";

const statusColors: Record<string, string> = {
  active: "bg-green-100 text-green-800",
  paid: "bg-green-100 text-green-800",
  confirmed: "bg-green-100 text-green-800",
  sent: "bg-green-100 text-green-800",
  open: "bg-green-100 text-green-800",
  pending: "bg-amber-100 text-amber-800",
  draft: "bg-amber-100 text-amber-800",
  expired: "bg-red-100 text-red-800",
  failed: "bg-red-100 text-red-800",
  cancelled: "bg-gray-200 text-gray-700",
  closed: "bg-gray-200 text-gray-700",
  hidden: "bg-gray-200 text-gray-700",
  refunded: "bg-gray-200 text-gray-700",
  need: "bg-blue-100 text-blue-800",
  offer: "bg-gold-light text-navy",
};

export function StatusBadge({ status }: { status: string }) {
  return <span className={`badge ${statusColors[status] ?? "bg-gray-100 text-gray-700"}`}>{status}</span>;
}

export function PageHero({ eyebrow, title, children }: { eyebrow?: string; title: string; children?: React.ReactNode }) {
  return (
    <section className="bg-paper border-b border-line">
      <div className="container-x py-12">
        {eyebrow && <p className="eyebrow mb-2">{eyebrow}</p>}
        <h1 className="h1">{title}</h1>
        {children && <div className="mt-3 max-w-2xl text-muted">{children}</div>}
      </div>
    </section>
  );
}

export function Empty({ children }: { children: React.ReactNode }) {
  return <div className="rounded-xl border border-dashed border-line p-8 text-center text-sm text-muted">{children}</div>;
}

export function Notice({ tone = "info", children }: { tone?: "info" | "success" | "warn"; children: React.ReactNode }) {
  const c =
    tone === "success"
      ? "border-green-200 bg-green-50 text-green-900"
      : tone === "warn"
        ? "border-amber-200 bg-amber-50 text-amber-900"
        : "border-blue/20 bg-blue/5 text-navy";
  return <div className={`rounded-lg border px-4 py-3 text-sm ${c}`}>{children}</div>;
}

export function Stat({ label, value, href, hint }: { label: string; value: React.ReactNode; href?: string; hint?: string }) {
  const inner = (
    <div className="card h-full">
      <p className="text-xs font-semibold uppercase tracking-wide text-muted">{label}</p>
      <p className="mt-2 text-2xl font-bold text-navy">{value}</p>
      {hint && <p className="mt-1 text-xs text-muted">{hint}</p>}
    </div>
  );
  return href ? <Link href={href} className="block hover:opacity-90">{inner}</Link> : inner;
}

/** Decorative placeholder used where real photos will go. */
export function PhotoTile({ color = "#0b2a5b", label, className = "" }: { color?: string; label?: string; className?: string }) {
  return (
    <div
      className={`relative flex items-end overflow-hidden rounded-lg ${className}`}
      style={{ background: `linear-gradient(135deg, ${color}, #1d4e9e 60%, #f2b705 140%)` }}
    >
      <svg className="absolute inset-0 h-full w-full opacity-15" viewBox="0 0 100 60" preserveAspectRatio="none" aria-hidden>
        <path d="M0 45 L20 30 L35 40 L55 18 L75 35 L100 22 L100 60 L0 60Z" fill="#fff" />
      </svg>
      {label && <span className="relative m-3 text-xs font-semibold text-white drop-shadow">{label}</span>}
    </div>
  );
}

export function SubmitButton({ children, className = "btn-primary" }: { children: React.ReactNode; className?: string }) {
  return <button className={className}>{children}</button>;
}
