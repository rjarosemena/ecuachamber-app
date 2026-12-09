import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireActiveMember } from "@/lib/auth";

export default async function VendorApps() {
  const u = await requireActiveMember("/portal/apps");
  const level = u.tier?.level ?? 99;
  const apps = await db.select().from(schema.vendorApps).where(eq(schema.vendorApps.active, true)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Vendor apps</h1>
      <p className="text-sm text-muted">Business tools from partner vendors. Launching an app signs you in with your chamber membership.</p>
      <div className="grid gap-4 md:grid-cols-2">
        {apps.map((a) => {
          const ok = a.minLevel <= level;
          return (
            <div key={a.id} className="card flex flex-col">
              <h2 className="h3">{a.name}</h2>
              <p className="text-sm text-blue">by {a.vendor}</p>
              <p className="mt-2 flex-1 text-sm">{a.description}</p>
              {ok ? (
                <a href={`/portal/apps/${a.id}/launch`} target="_blank" rel="noreferrer" className="btn-primary mt-4 self-start">Launch app ↗</a>
              ) : (
                <p className="mt-4 text-xs font-semibold text-muted">🔒 Requires a higher tier</p>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}
