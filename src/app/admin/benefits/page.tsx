import { asc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { adminSaveBenefit } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";

type B = typeof schema.benefits.$inferSelect;
function BenefitForm({ b }: { b?: B }) {
  return (
    <ActionForm action={adminSaveBenefit} className="grid gap-3 sm:grid-cols-3">
      <input type="hidden" name="id" value={b?.id ?? ""} />
      <input name="title" defaultValue={b?.title} placeholder="Title" className="input" required />
      <input name="partner" defaultValue={b?.partner} placeholder="Partner" className="input" />
      <input name="category" defaultValue={b?.category} placeholder="Category" className="input" />
      <textarea name="description" defaultValue={b?.description} placeholder="Description" rows={2} className="input sm:col-span-3" />
      <input name="code" defaultValue={b?.code} placeholder="Member code" className="input" />
      <input name="url" defaultValue={b?.url} placeholder="Redeem URL" className="input" />
      <label className="label">Min. tier level<input name="minLevel" type="number" min={1} defaultValue={b?.minLevel ?? 1} className="input mt-1" /></label>
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="active" defaultChecked={b?.active ?? true} /> Active</label>
      <button className="btn-primary sm:col-span-2 sm:justify-self-end">Save</button>
    </ActionForm>
  );
}

export default async function AdminBenefits() {
  const list = await db.select().from(schema.benefits).orderBy(asc(schema.benefits.category)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Member benefits</h1>
      {list.map((b) => <details key={b.id} className="card"><summary className="cursor-pointer font-semibold text-navy">{b.title} <span className="text-sm font-normal text-muted">· {b.partner} · level {b.minLevel}{!b.active && " · inactive"}</span></summary><div className="mt-4"><BenefitForm b={b} /></div></details>)}
      <details className="card"><summary className="cursor-pointer font-semibold text-navy">+ New benefit</summary><div className="mt-4"><BenefitForm /></div></details>
    </div>
  );
}
