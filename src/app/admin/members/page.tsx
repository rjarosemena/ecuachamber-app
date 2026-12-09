import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { adminCreateMember } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import { StatusBadge } from "@/components/ui";

export default async function Members({ searchParams }: { searchParams: Promise<{ q?: string; status?: string; tier?: string }> }) {
  const { q = "", status = "", tier = "" } = await searchParams;
  const [rows, tiers] = await Promise.all([
    db.select({ m: schema.members, u: schema.users, tier: schema.tiers })
      .from(schema.members)
      .innerJoin(schema.users, eq(schema.members.userId, schema.users.id))
      .innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id))
      .orderBy(desc(schema.members.createdAt)).all(),
    db.select().from(schema.tiers).orderBy(desc(schema.tiers.priceCents)).all(),
  ]);
  const n = q.toLowerCase();
  const list = rows.filter((r) => (!status || r.m.status === status) && (!tier || String(r.tier.id) === tier) && (!n || [r.m.companyName, r.m.contactName, r.u.email, r.m.industry].join(" ").toLowerCase().includes(n)));
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="h2">Members</h1>
        <a href="/admin/crm/export?members=1" className="btn-outline btn-sm">Export CSV</a>
      </div>
      <form className="flex flex-wrap gap-2">
        <input name="q" defaultValue={q} placeholder="Search name, company, email" className="input max-w-xs" />
        <select name="status" defaultValue={status} className="input max-w-[160px]">
          <option value="">All statuses</option>
          {["active", "pending", "expired", "cancelled"].map((s) => <option key={s}>{s}</option>)}
        </select>
        <select name="tier" defaultValue={tier} className="input max-w-[180px]">
          <option value="">All tiers</option>
          {tiers.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
        </select>
        <button className="btn-primary">Filter</button>
      </form>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>Member</th><th>Email</th><th>Tier</th><th>Status</th><th>Expires</th></tr></thead>
          <tbody>
            {list.map(({ m, u, tier }) => (
              <tr key={m.id}>
                <td><Link href={`/admin/members/${m.id}`} className="font-medium text-blue">{m.companyName || m.contactName}</Link><p className="text-xs text-muted">{m.contactName}</p></td>
                <td>{u.email}</td><td>{tier.name}</td><td><StatusBadge status={m.status} /></td><td>{date(m.expiresAt)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <details className="card">
        <summary className="cursor-pointer font-semibold text-navy">+ Add a member manually (e.g. paid by check or migrating from another system)</summary>
        <ActionForm action={adminCreateMember} className="mt-4 grid gap-3 sm:grid-cols-3">
          <input name="name" placeholder="Contact name" required className="input" />
          <input name="email" type="email" placeholder="Email" required className="input" />
          <input name="companyName" placeholder="Company" className="input" />
          <input name="phone" placeholder="Phone" className="input" />
          <input name="industry" placeholder="Industry" className="input" />
          <input name="city" placeholder="City" className="input" />
          <select name="tierId" className="input">{tiers.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}</select>
          <input name="password" placeholder="Temporary password (optional)" className="input" />
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="activate" defaultChecked /> Activate for 1 year now</label>
          <button className="btn-primary sm:col-span-3 sm:justify-self-start">Create member</button>
        </ActionForm>
      </details>
    </div>
  );
}
