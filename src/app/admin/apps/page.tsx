import { eq, sql } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { adminSaveApp } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";

type A = typeof schema.vendorApps.$inferSelect;
function AppForm({ a }: { a?: A }) {
  return (
    <ActionForm action={adminSaveApp} className="grid gap-3 sm:grid-cols-3">
      <input type="hidden" name="id" value={a?.id ?? ""} />
      <input name="name" defaultValue={a?.name} placeholder="App name" className="input" required />
      <input name="vendor" defaultValue={a?.vendor} placeholder="Vendor" className="input" />
      <input name="url" defaultValue={a?.url} placeholder="https://app.vendor.com/login" className="input" required />
      <textarea name="description" defaultValue={a?.description} placeholder="Description" rows={2} className="input sm:col-span-3" />
      <label className="label">Sign-in method
        <select name="accessType" defaultValue={a?.accessType ?? "link"} className="input mt-1">
          <option value="link">Plain link</option>
          <option value="token">Signed member token (SSO handoff)</option>
        </select>
      </label>
      <label className="label">Min. tier level<input name="minLevel" type="number" min={1} defaultValue={a?.minLevel ?? 1} className="input mt-1" /></label>
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="active" defaultChecked={a?.active ?? true} /> Active</label>
      <button className="btn-primary sm:col-span-3 sm:justify-self-start">Save</button>
    </ActionForm>
  );
}

export default async function AdminApps() {
  const list = await db
    .select({ a: schema.vendorApps, launches: sql<number>`count(${schema.appLaunches.id})` })
    .from(schema.vendorApps).leftJoin(schema.appLaunches, eq(schema.appLaunches.appId, schema.vendorApps.id))
    .groupBy(schema.vendorApps.id).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Vendor apps</h1>
      <p className="text-sm text-muted">Member-only web apps from vendor partners. With &quot;signed member token&quot;, members arrive at the vendor URL with <code>?ec_token=</code> (an HS256 JWT signed with VENDOR_SSO_SECRET) the vendor verifies to sign them in.</p>
      {list.map(({ a, launches }) => <details key={a.id} className="card"><summary className="cursor-pointer font-semibold text-navy">{a.name} <span className="text-sm font-normal text-muted">· {a.vendor} · {launches} launches</span></summary><div className="mt-4"><AppForm a={a} /></div></details>)}
      <details className="card"><summary className="cursor-pointer font-semibold text-navy">+ New vendor app</summary><div className="mt-4"><AppForm /></div></details>
    </div>
  );
}
