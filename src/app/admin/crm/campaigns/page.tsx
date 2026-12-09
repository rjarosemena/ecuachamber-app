import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { adminSaveCampaign } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import { StatusBadge } from "@/components/ui";

export default async function Campaigns() {
  const [list, segments] = await Promise.all([
    db.select({ c: schema.campaigns, seg: schema.segments.name }).from(schema.campaigns).leftJoin(schema.segments, eq(schema.campaigns.segmentId, schema.segments.id)).orderBy(desc(schema.campaigns.createdAt)).all(),
    db.select().from(schema.segments).all(),
  ]);
  return (
    <div className="space-y-4">
      <h1 className="h2">Campaigns</h1>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>Campaign</th><th>Audience</th><th>Status</th><th>Sent</th><th>Recipients</th></tr></thead>
          <tbody>{list.map(({ c, seg }) => (
            <tr key={c.id}><td><Link href={`/admin/crm/campaigns/${c.id}`} className="text-blue">{c.name}</Link><p className="text-xs text-muted">{c.subject}</p></td>
              <td>{seg ?? "All subscribed"}</td><td><StatusBadge status={c.status} /></td><td>{date(c.sentAt)}</td><td>{c.recipientCount || "—"}</td></tr>))}
          </tbody>
        </table>
      </div>
      <details className="card" open={!list.length}>
        <summary className="cursor-pointer font-semibold text-navy">+ New campaign</summary>
        <ActionForm action={adminSaveCampaign} className="mt-4 space-y-3">
          <div className="grid gap-3 sm:grid-cols-2">
            <input name="name" placeholder="Internal name" className="input" required />
            <select name="segmentId" className="input"><option value="">All subscribed contacts</option>{segments.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}</select>
          </div>
          <input name="subject" placeholder="Email subject" className="input" required />
          <textarea name="body" rows={8} placeholder={"Hi {{firstName}},\n\nWrite your message. Blank lines separate paragraphs, **bold** works."} className="input" required />
          <button className="btn-primary">Save draft</button>
        </ActionForm>
      </details>
    </div>
  );
}
