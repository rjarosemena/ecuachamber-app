"use client";
import Link from "next/link";
import { useState } from "react";

export function MobileNav({
  items,
  signedIn,
  staff,
}: {
  items: { href: string; label: string }[];
  signedIn: boolean;
  staff: boolean;
}) {
  const [open, setOpen] = useState(false);
  return (
    <div className="lg:hidden">
      <button className="btn-outline btn-sm" onClick={() => setOpen(!open)} aria-expanded={open} aria-label="Menu">
        {open ? "Close" : "Menu"}
      </button>
      {open && (
        <div className="absolute inset-x-0 top-[68px] border-b border-line bg-white shadow-lg">
          <nav className="container-x flex flex-col py-3" onClick={() => setOpen(false)}>
            {items.map((n) => (
              <Link key={n.href} href={n.href} className="py-2 font-medium">
                {n.label}
              </Link>
            ))}
            <div className="mt-2 flex gap-2 border-t border-line pt-3">
              {signedIn ? (
                <>
                  <Link href="/portal" className="btn-primary btn-sm">My portal</Link>
                  {staff && <Link href="/admin" className="btn-outline btn-sm">Admin</Link>}
                </>
              ) : (
                <>
                  <Link href="/login" className="btn-outline btn-sm">Log in</Link>
                  <Link href="/membership" className="btn-gold btn-sm">Join</Link>
                </>
              )}
            </div>
          </nav>
        </div>
      )}
    </div>
  );
}
