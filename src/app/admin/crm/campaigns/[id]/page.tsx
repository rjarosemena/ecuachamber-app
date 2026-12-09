import Link from "next/link";
import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { dateTime } from "@/lib/format";
import { resolveSegment } from "@/lib/crm";
import { renderEmail } from "@/lib/integrations/email";
import { adminSaveCampaign, adminSendCampaign } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import { StatusBadge, Notice } from "@/components/ui";

export default async function Campaign({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const c = await db.select().from(schema.campaigns).where(eq(schema.campaigns.id, Number(id))).get();
  if (!c) notFound();
  const segments = await db.select().from(schema.segments).all();
  const seg = segments.find((s) => s.id === c.segmentId);
  const recipients = await resolveSegment(seg?.rules ?? null);
  const preview = renderEmail(c.body.replaceAll("{{firstName}}", "Ana").replaceAll("{{company}}", "Andes Imports"), { unsubscribeUrl: "#" });
  const sends = c.status === "sent" ? await db.select().from(schema.campaignSends).where(eq(schema.campaignSends.campaignId, c.id)).all() : [];
  return (
    <div className="space-y-4">
      <Link href="/admin/crm/campaigns" className="text-sm text-blue">← Campaigns</Link>
      <div className="flex items-center gap-3"><h1 className="h2">{c.name}</h1><StatusBadge status={c.status} /></div>
      <div className="grid gap-6 lg:grid-cols-2">
        <div className="space-y-4">
          {c.status === "draft" ? (
            <>
              <div className="card">
                <ActionForm action={adminSaveCampaign} className="space-y-3">
                  <input type="hidden" name="id" value={c.id} />
                  <input name="name" defaultValue={c.name} className="input" />
                  <select name="segmentId" defaultValue={c.segmentId ?? ""} className="input"><option value="">All subscribed contacts</option>{segments.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}</select>
                  <input name="subject" defaultValue={c.subject} className="input" />
                  <textarea name="body" defaultValue={c.body} rows={10} className="input" />
                  <p className="text-xs text-muted">Merge fields: {"{{firstName}}"}, {"{{company}}"}</p>
                  <button className="btn-outline">Save draft</button>
                </ActionForm>
              </div>
              <div className="card space-y-3">
                <h2 className="h3">Send</h2>
                <p className="text-sm">Audience: <strong>{seg?.name ?? "All subscribed contacts"}</strong> · <strong>{recipients.length}</strong> recipients</p>
                <p className="text-xs text-muted">{recipients.slice(0, 8).map((r) => r.email).join(", ")}{recipients.length > 8 ? "…" : ""}</p>
                <ActionForm action={adminSendCampaign} className="space-y-3">
                  <input type="hidden" name="id" value={c.id} />
                  <button className="btn-gold" disabled={!recipients.length}>Send to {recipients.length} recipients now</button>
                </ActionForm>
              </div>
            </>
          ) : (
            <div className="card space-y-2">
              <Notice tone="success">Sent {dateTime(c.sentAt)} to {c.recipientCount} recipients.</Notice>
              <p className="text-sm">Subject: <strong>{c.subject}</strong></p>
              <p className="text-sm">{sends.filter((s) => s.status === "failed").length} failed deliveries.</p>
              <p className="text-xs text-muted">Open and click tracking arrives with the real email provider (via its webhooks).</p>
            </div>
          )}
        </div>
        <div>
          <p className="label">Preview</p>
          <iframe title="Preview" srcDoc={preview} sandbox="" className="h-[560px] w-full rounded-xl border border-line bg-white" />
        </div>
      </div>
    </div>
  );
}
