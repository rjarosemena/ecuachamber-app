import Link from "next/link";
import { and, asc, desc, eq, gte, lte, sql } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date, dateTime, fromNow, money } from "@/lib/format";
import { Stat, StatusBadge } from "@/components/ui";

export default async function AdminHome() {
  const now = new Date();
  const in30 = fromNow(30);
  const yearStart = new Date(now.getFullYear(), 0, 1);
  const count = async (q: { n: number } | undefined | Promise<{ n: number } | undefined>) => (await q)?.n ?? 0;
  const [active, pending, expiring, contacts, revenueYtd, openMsgs] = await Promise.all([
    count(db.select({ n: sql<number>`count(*)` }).from(schema.members).where(eq(schema.members.status, "active")).get()),
    count(db.select({ n: sql<number>`count(*)` }).from(schema.members).where(eq(schema.members.status, "pending")).get()),
    count(db.select({ n: sql<number>`count(*)` }).from(schema.members).where(and(eq(schema.members.status, "active"), lte(schema.members.expiresAt, in30))).get()),
    count(db.select({ n: sql<number>`count(*)` }).from(schema.contacts).where(eq(schema.contacts.subscribed, true)).get()),
    count(db.select({ n: sql<number>`coalesce(sum(${schema.payments.amountCents}),0)` }).from(schema.payments).where(and(eq(schema.payments.status, "paid"), gte(schema.payments.paidAt, yearStart))).get()),
    count(db.select({ n: sql<number>`count(*)` }).from(schema.contactMessages).where(eq(schema.contactMessages.handled, false)).get()),
  ]);
  const byTier = await db
    .select({ name: schema.tiers.name, n: sql<number>`count(${schema.members.id})` })
    .from(schema.tiers)
    .leftJoin(schema.members, and(eq(schema.members.tierId, schema.tiers.id), eq(schema.members.status, "active")))
    .groupBy(schema.tiers.id)
    .orderBy(desc(schema.tiers.priceCents))
    .all();
  const recentPayments = await db.select().from(schema.payments).orderBy(desc(schema.payments.createdAt)).limit(6).all();
  const events = await db
    .select({ e: schema.events, regs: sql<number>`coalesce(sum(case when ${schema.registrations.status} != 'cancelled' then ${schema.registrations.tickets} end),0)` })
    .from(schema.events)
    .leftJoin(schema.registrations, eq(schema.registrations.eventId, schema.events.id))
    .where(gte(schema.events.startsAt, now))
    .groupBy(schema.events.id)
    .orderBy(asc(schema.events.startsAt))
    .limit(5)
    .all();
  const maxTier = Math.max(1, ...byTier.map((t) => t.n));

  return (
    <div className="space-y-6">
      <h1 className="h2">Dashboard</h1>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <Stat label="Active members" value={active} href="/admin/members?status=active" />
        <Stat label="Pending signups" value={pending} href="/admin/members?status=pending" hint="awaiting payment" />
        <Stat label="Expiring ≤ 30 days" value={expiring} href="/admin/renewals" />
        <Stat label={`Revenue ${now.getFullYear()}`} value={money(revenueYtd)} href="/admin/payments" />
        <Stat label="Subscribed contacts" value={contacts} href="/admin/crm" />
        <Stat label="Unread messages" value={openMsgs} href="/admin/messages" />
      </div>
      <div className="grid gap-6 lg:grid-cols-2">
        <div className="card">
          <h2 className="h3 mb-4">Active members by tier</h2>
          <div className="space-y-3">
            {byTier.map((t) => (
              <div key={t.name}>
                <div className="flex justify-between text-sm"><span>{t.name}</span><span className="font-semibold">{t.n}</span></div>
                <div className="mt-1 h-2 rounded bg-paper"><div className="h-2 rounded bg-blue" style={{ width: `${(t.n / maxTier) * 100}%` }} /></div>
              </div>
            ))}
          </div>
        </div>
        <div className="card">
          <div className="mb-3 flex justify-between"><h2 className="h3">Upcoming events</h2><Link href="/admin/events" className="text-sm text-blue">Manage</Link></div>
          <table className="table">
            <tbody>
              {events.map(({ e, regs }) => (
                <tr key={e.id}>
                  <td><Link href={`/admin/events/${e.id}`} className="text-blue">{e.title}</Link><p className="text-xs text-muted">{dateTime(e.startsAt)}</p></td>
                  <td className="text-right">{regs}{e.capacity ? ` / ${e.capacity}` : ""} registered</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
      <div className="card overflow-x-auto">
        <div className="mb-3 flex justify-between"><h2 className="h3">Recent payments</h2><Link href="/admin/payments" className="text-sm text-blue">All payments</Link></div>
        <table className="table">
          <thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Provider</th><th>Status</th></tr></thead>
          <tbody>
            {recentPayments.map((p) => (
              <tr key={p.id}><td>{date(p.createdAt)}</td><td>{p.description}</td><td>{money(p.amountCents)}</td><td>{p.provider}</td><td><StatusBadge status={p.status} /></td></tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
