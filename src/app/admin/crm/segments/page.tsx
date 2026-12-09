import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { allTags, resolveSegment } from "@/lib/crm";
import { adminSaveSegment } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import type { SegmentRules } from "@/lib/db/schema";

const statuses = ["active", "expired", "pending", "cancelled", "non-member"];
const sources = ["signup", "event", "newsletter", "contact-form", "import", "manual"];

async function SegmentForm({ s }: { s?: typeof schema.segments.$inferSelect }) {
  const tiers = await db.select().from(schema.tiers).orderBy(desc(schema.tiers.priceCents)).all();
  const r: SegmentRules = s?.rules ?? {};
  return (
    <ActionForm action={adminSaveSegment} className="space-y-3">
      <input type="hidden" name="id" value={s?.id ?? ""} />
      <div className="grid gap-3 sm:grid-cols-2">
        <input name="name" defaultValue={s?.name} placeholder="Segment name" className="input" required />
        <input name="description" defaultValue={s?.description} placeholder="Description" className="input" />
      </div>
      <input name="tags" defaultValue={r.tags?.join(", ")} placeholder="Has any of these tags (comma separated)" className="input" />
      <fieldset className="text-sm"><legend className="label">Membership status</legend><div className="flex flex-wrap gap-3">{statuses.map((x) => <label key={x} className="flex items-center gap-1"><input type="checkbox" name="memberStatus" value={x} defaultChecked={r.memberStatus?.includes(x as never)} />{x}</label>)}</div></fieldset>
      <fieldset className="text-sm"><legend className="label">Tier</legend><div className="flex flex-wrap gap-3">{tiers.map((t) => <label key={t.id} className="flex items-center gap-1"><input type="checkbox" name="tierIds" value={t.id} defaultChecked={r.tierIds?.includes(t.id)} />{t.name}</label>)}</div></fieldset>
      <fieldset className="text-sm"><legend className="label">Source</legend><div className="flex flex-wrap gap-3">{sources.map((x) => <label key={x} className="flex items-center gap-1"><input type="checkbox" name="sources" value={x} defaultChecked={r.sources?.includes(x)} />{x}</label>)}</div></fieldset>
      <p className="text-xs text-muted">Empty filters match everyone. Only subscribed contacts are ever included.</p>
      <button className="btn-primary">Save segment</button>
    </ActionForm>
  );
}

export default async function Segments() {
  const [list, tags] = await Promise.all([db.select().from(schema.segments).orderBy(desc(schema.segments.createdAt)).all(), allTags()]);
  const counts = await Promise.all(list.map(async (s) => (await resolveSegment(s.rules)).length));
  return (
    <div className="space-y-4">
      <h1 className="h2">Segments</h1>
      <p className="text-sm text-muted">Dynamic audiences for campaigns. Counts update automatically as members join, renew or lapse. Known tags: {tags.join(", ") || "none yet"}.</p>
      {list.map((s, i) => (
        <details key={s.id} className="card">
          <summary className="cursor-pointer font-semibold text-navy">{s.name} <span className="text-sm font-normal text-muted">· {counts[i]} recipients · {s.description}</span></summary>
          <div className="mt-4"><SegmentForm s={s} /></div>
        </details>
      ))}
      <details className="card"><summary className="cursor-pointer font-semibold text-navy">+ New segment</summary><div className="mt-4"><SegmentForm /></div></details>
    </div>
  );
}
