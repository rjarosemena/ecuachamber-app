import { asc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireActiveMember } from "@/lib/auth";

export default async function MemberBenefits() {
  const u = await requireActiveMember("/portal/benefits");
  const level = u.tier?.level ?? 99;
  const all = await db.select().from(schema.benefits).where(eq(schema.benefits.active, true)).orderBy(asc(schema.benefits.minLevel)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Exclusive benefits</h1>
      <p className="text-sm text-muted">Show your member code or mention the chamber when redeeming.</p>
      <div className="grid gap-4 md:grid-cols-2">
        {all.map((b) => {
          const unlocked = b.minLevel <= level;
          return (
            <div key={b.id} className={`card ${unlocked ? "" : "opacity-60"}`}>
              <p className="eyebrow">{b.category}</p>
              <h2 className="h3 mt-1">{b.title}</h2>
              <p className="text-sm text-blue">{b.partner}</p>
              <p className="mt-2 text-sm">{b.description}</p>
              {unlocked ? (
                <div className="mt-3 flex flex-wrap items-center gap-3">
                  {b.code && <code className="rounded bg-gold-light px-3 py-1 font-bold text-navy">{b.code}</code>}
                  {b.url && <a href={b.url} target="_blank" rel="noreferrer" className="btn-outline btn-sm">Redeem ↗</a>}
                </div>
              ) : (
                <p className="mt-3 text-xs font-semibold text-muted">🔒 Available on higher tiers. Upgrade from Billing.</p>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}
