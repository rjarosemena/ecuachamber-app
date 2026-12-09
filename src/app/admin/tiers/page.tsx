import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { adminSaveTier } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import type { Tier } from "@/lib/db/schema";

function TierForm({ t }: { t?: Tier }) {
  return (
    <ActionForm action={adminSaveTier} className="grid gap-3 sm:grid-cols-4">
      <input type="hidden" name="id" value={t?.id ?? ""} />
      <label className="label sm:col-span-2">Name<input name="name" defaultValue={t?.name} className="input mt-1" /></label>
      <label className="label">Price (USD/yr)<input name="price" defaultValue={t ? t.priceCents / 100 : ""} className="input mt-1" /></label>
      <label className="label">Access level<input name="level" type="number" min={1} defaultValue={t?.level ?? 1} className="input mt-1" /></label>
      <label className="label sm:col-span-4">Tagline<input name="tagline" defaultValue={t?.tagline} className="input mt-1" /></label>
      <label className="label sm:col-span-4">Description<textarea name="description" defaultValue={t?.description} rows={2} className="input mt-1" /></label>
      <label className="label sm:col-span-4">Features (one per line)<textarea name="features" defaultValue={t?.features.join("\n")} rows={4} className="input mt-1" /></label>
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="featured" defaultChecked={t?.featured} /> Highlight as most popular</label>
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="active" defaultChecked={t?.active ?? true} /> Offered for signup</label>
      <input type="hidden" name="slug" value={t?.slug ?? ""} />
      <button className="btn-primary sm:col-span-2 sm:justify-self-end">Save tier</button>
    </ActionForm>
  );
}

export default async function Tiers() {
  const tiers = await db.select().from(schema.tiers).orderBy(desc(schema.tiers.priceCents)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Membership tiers</h1>
      <p className="text-sm text-muted">Access level controls which benefits and vendor apps a tier unlocks (higher = more).</p>
      {tiers.map((t) => <details key={t.id} className="card"><summary className="cursor-pointer font-semibold text-navy">{t.name} · ${t.priceCents / 100}/yr · level {t.level}{!t.active && " (hidden)"}</summary><div className="mt-4"><TierForm t={t} /></div></details>)}
      <details className="card"><summary className="cursor-pointer font-semibold text-navy">+ New tier</summary><div className="mt-4"><TierForm /></div></details>
    </div>
  );
}
