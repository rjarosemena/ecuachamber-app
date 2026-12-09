import Link from "next/link";
import { and, asc, eq, inArray, lte } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date, daysUntil, fromNow } from "@/lib/format";
import { adminRunRenewals } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import { StatusBadge } from "@/components/ui";

type Row = { m: typeof schema.members.$inferSelect; u: typeof schema.users.$inferSelect; tier: string };

function Table({ rows }: { rows: Row[] }) {
  return (
    <table className="table">
      <thead><tr><th>Member</th><th>Tier</th><th>Expires</th><th>Days</th><th>Last reminder</th><th>Status</th></tr></thead>
      <tbody>{rows.map(({ m, u, tier }) => (
        <tr key={m.id}>
          <td><Link className="text-blue" href={`/admin/members/${m.id}`}>{m.companyName || m.contactName}</Link><p className="text-xs text-muted">{u.email}</p></td>
          <td>{tier}</td><td>{date(m.expiresAt)}</td><td>{daysUntil(m.expiresAt) ?? "—"}</td><td>{m.lastReminderDays !== null ? `${m.lastReminderDays}-day` : "—"}</td><td><StatusBadge status={m.status} /></td>
        </tr>))}
      </tbody>
    </table>
  )
}

export default async function Renewals() {
  const in60 = fromNow(60);
  const [upcoming, lapsed] = await Promise.all([
    db.select({ m: schema.members, u: schema.users, tier: schema.tiers.name }).from(schema.members)
      .innerJoin(schema.users, eq(schema.members.userId, schema.users.id)).innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id))
      .where(and(eq(schema.members.status, "active"), lte(schema.members.expiresAt, in60))).orderBy(asc(schema.members.expiresAt)).all(),
    db.select({ m: schema.members, u: schema.users, tier: schema.tiers.name }).from(schema.members)
      .innerJoin(schema.users, eq(schema.members.userId, schema.users.id)).innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id))
      .where(inArray(schema.members.status, ["expired", "pending"])).orderBy(asc(schema.members.expiresAt)).all(),
  ]);
  return (
    <div className="space-y-6">
      <h1 className="h2">Renewals</h1>
      <div className="card">
        <p className="text-sm">The renewal job emails reminders 30 and 7 days before expiry and marks lapsed memberships as expired. In production it runs daily from a scheduler calling <code>/api/cron/renewals</code>. You can also run it now:</p>
        <ActionForm action={adminRunRenewals} className="mt-3 space-y-3"><button className="btn-primary">Run renewal job now</button></ActionForm>
      </div>
      <div className="card overflow-x-auto"><h2 className="h3 mb-3">Expiring in the next 60 days ({upcoming.length})</h2><Table rows={upcoming} /></div>
      <div className="card overflow-x-auto"><h2 className="h3 mb-3">Expired or unpaid ({lapsed.length})</h2><Table rows={lapsed} /></div>
    </div>
  );
}
