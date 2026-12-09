import Link from "next/link";
import { getCurrentUser, isStaff } from "@/lib/auth";
import { Logo } from "./Logo";
import { MobileNav } from "./MobileNav";

export const publicNav = [
  { href: "/about", label: "About" },
  { href: "/membership", label: "Membership" },
  { href: "/events", label: "Events" },
  { href: "/benefits", label: "Benefits" },
  { href: "/directory", label: "Directory" },
  { href: "/news", label: "News" },
  { href: "/gallery", label: "Gallery" },
  { href: "/contact", label: "Contact" },
];

export async function SiteHeader() {
  const user = await getCurrentUser();
  return (
    <header className="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
      <div className="flag-bar" />
      <div className="container-x flex h-16 items-center justify-between gap-4">
        <Logo />
        <nav className="hidden items-center gap-5 text-sm font-medium text-ink lg:flex">
          {publicNav.map((n) => (
            <Link key={n.href} href={n.href} className="hover:text-blue">
              {n.label}
            </Link>
          ))}
        </nav>
        <div className="hidden items-center gap-2 lg:flex">
          {user ? (
            <>
              {isStaff(user) && (
                <Link href="/admin" className="btn-outline btn-sm">
                  Admin
                </Link>
              )}
              <Link href="/portal" className="btn-primary btn-sm">
                My portal
              </Link>
            </>
          ) : (
            <>
              <Link href="/login" className="btn-outline btn-sm">
                Log in
              </Link>
              <Link href="/membership" className="btn-gold btn-sm">
                Join the chamber
              </Link>
            </>
          )}
        </div>
        <MobileNav items={publicNav} signedIn={!!user} staff={isStaff(user)} />
      </div>
    </header>
  );
}
