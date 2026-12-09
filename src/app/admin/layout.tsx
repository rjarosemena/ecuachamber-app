import Link from "next/link";
import { requireStaff } from "@/lib/auth";
import { logout } from "@/app/actions/public";
import { Logo } from "@/components/Logo";

const groups: [string, [string, string][]][] = [
  ["Overview", [["/admin", "Dashboard"]]],
  ["Membership", [["/admin/members", "Members"], ["/admin/renewals", "Renewals"], ["/admin/payments", "Payments"], ["/admin/tiers", "Tiers"]]],
  ["Engagement", [["/admin/events", "Events"], ["/admin/board", "Needs & offers"], ["/admin/benefits", "Benefits"], ["/admin/apps", "Vendor apps"]]],
  ["Mailing CRM", [["/admin/crm", "Contacts"], ["/admin/crm/segments", "Segments"], ["/admin/crm/campaigns", "Campaigns"], ["/admin/emails", "Email log"]]],
  ["Website", [["/admin/news", "News"], ["/admin/gallery", "Gallery"], ["/admin/messages", "Contact inbox"]]],
  ["Settings", [["/admin/staff", "Staff & roles"]]],
];

export default async function AdminLayout({ children }: { children: React.ReactNode }) {
  const u = await requireStaff();
  return (
    <div className="flex min-h-screen flex-col bg-paper">
      <div className="flag-bar" />
      <header className="border-b border-line bg-white">
        <div className="flex h-14 items-center justify-between px-4">
          <div className="flex items-center gap-3"><Logo /><span className="badge bg-navy text-white">Admin</span></div>
          <div className="flex items-center gap-2 text-sm">
            <span className="hidden sm:inline text-muted">{u.name} · {u.role}</span>
            <Link href="/portal" className="btn-outline btn-sm">Portal</Link>
            <form action={logout}><button className="btn-outline btn-sm">Log out</button></form>
          </div>
        </div>
      </header>
      <div className="grid flex-1 md:grid-cols-[210px_1fr]">
        <nav className="border-r border-line bg-white p-3 text-sm">
          {groups.map(([g, items]) => (
            <div key={g} className="mb-3">
              <p className="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-muted">{g}</p>
              {items.map(([href, label]) => (
                <Link key={href} href={href} className="block rounded px-2 py-1.5 hover:bg-paper">{label}</Link>
              ))}
            </div>
          ))}
        </nav>
        <main className="min-w-0 p-4 sm:p-6">{children}</main>
      </div>
    </div>
  );
}
