import Link from "next/link";
import { requireUser, isStaff } from "@/lib/auth";
import { logout } from "@/app/actions/public";
import { Logo } from "@/components/Logo";
import { StatusBadge } from "@/components/ui";

const nav = [
  ["/portal", "Dashboard"],
  ["/portal/billing", "Membership & billing"],
  ["/portal/benefits", "Exclusive benefits"],
  ["/portal/apps", "Vendor apps"],
  ["/portal/directory", "Member directory"],
  ["/portal/board", "Needs & offers board"],
  ["/portal/events", "My events"],
  ["/portal/profile", "Profile & settings"],
];

export default async function PortalLayout({ children }: { children: React.ReactNode }) {
  const u = await requireUser("/portal");
  return (
    <div className="flex min-h-screen flex-col bg-paper">
      <div className="flag-bar" />
      <header className="border-b border-line bg-white">
        <div className="container-x flex h-16 items-center justify-between">
          <Logo />
          <div className="flex items-center gap-3 text-sm">
            <span className="hidden sm:inline">{u.name}</span>
            {u.member && <StatusBadge status={u.member.status} />}
            {isStaff(u) && <Link href="/admin" className="btn-outline btn-sm">Admin</Link>}
            <form action={logout}><button className="btn-outline btn-sm">Log out</button></form>
          </div>
        </div>
      </header>
      <div className="container-x grid flex-1 gap-6 py-6 md:grid-cols-[220px_1fr]">
        <nav className="flex gap-1 overflow-x-auto md:flex-col">
          {nav.map(([href, label]) => (
            <Link key={href} href={href} className="whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium text-ink hover:bg-white">
              {label}
            </Link>
          ))}
          <Link href="/" className="whitespace-nowrap rounded-md px-3 py-2 text-sm text-muted hover:bg-white">← Public site</Link>
        </nav>
        <main className="min-w-0">{children}</main>
      </div>
    </div>
  );
}
