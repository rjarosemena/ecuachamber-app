import { and, asc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireActiveMember } from "@/lib/auth";

export default async function MemberDirectory({ searchParams }: { searchParams: Promise<{ q?: string; industry?: string }> }) {
  await requireActiveMember("/portal/directory");
  const { q = "", industry = "" } = await searchParams;
  const rows = await db
    .select({ m: schema.members, tier: schema.tiers.name, email: schema.users.email })
    .from(schema.members)
    .innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id))
    .innerJoin(schema.users, eq(schema.members.userId, schema.users.id))
    .where(and(eq(schema.members.status, "active"), eq(schema.members.showInDirectory, true)))
    .orderBy(asc(schema.members.companyName))
    .all();
  const industries = Array.from(new Set(rows.map((r) => r.m.industry).filter(Boolean))).sort();
  const n = q.toLowerCase();
  const list = rows.filter(({ m }) => (!industry || m.industry === industry) && (!n || [m.companyName, m.contactName, m.industry, m.city, m.bio].join(" ").toLowerCase().includes(n)));
  return (
    <div className="space-y-4">
      <h1 className="h2">Member directory</h1>
      <form className="flex flex-wrap gap-2">
        <input name="q" defaultValue={q} placeholder="Search members" className="input max-w-xs" />
        <select name="industry" defaultValue={industry} className="input max-w-xs">
          <option value="">All industries</option>
          {industries.map((i) => <option key={i}>{i}</option>)}
        </select>
        <button className="btn-primary">Filter</button>
      </form>
      <p className="text-sm text-muted">{list.length} members</p>
      <div className="grid gap-4 md:grid-cols-2">
        {list.map(({ m, tier, email }) => (
          <div key={m.id} className="card">
            <div className="flex items-start justify-between gap-2">
              <div>
                <p className="font-semibold text-navy">{m.companyName || m.contactName}</p>
                <p className="text-sm">{m.contactName}</p>
              </div>
              <span className="badge bg-paper text-muted">{tier}</span>
            </div>
            <p className="mt-1 text-xs text-muted">{[m.industry, m.city].filter(Boolean).join(" · ")}</p>
            {m.bio && <p className="mt-2 text-sm">{m.bio}</p>}
            <div className="mt-3 flex flex-wrap gap-3 text-sm">
              <a href={`mailto:${email}`} className="text-blue">{email}</a>
              {m.phone && <a href={`tel:${m.phone}`} className="text-blue">{m.phone}</a>}
              {m.website && <a href={m.website} target="_blank" rel="noreferrer" className="text-blue">Website ↗</a>}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
