import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireUser } from "@/lib/auth";
import { date, money } from "@/lib/format";
import { renewMembership, setAutoRenew } from "@/app/actions/portal";
import { Notice, StatusBadge, Empty } from "@/components/ui";

export default async function Billing({ searchParams }: { searchParams: Promise<{ paid?: string; failed?: string }> }) {
  const sp = await searchParams;
  const u = await requireUser("/portal/billing");
  const m = u.member;
  const [tiers, payments] = await Promise.all([
    db.select().from(schema.tiers).where(eq(schema.tiers.active, true)).orderBy(desc(schema.tiers.priceCents)).all(),
    db.select().from(schema.payments).where(eq(schema.payments.userId, u.id)).orderBy(desc(schema.payments.createdAt)).all(),
  ]);
  return (
    <div className="space-y-6">
      <h1 className="h2">Membership & billing</h1>
      {sp.paid && <Notice tone="success">Payment received. Thank you! Your receipt was emailed.</Notice>}
      {sp.failed && <Notice tone="warn">The payment was declined. Please try again.</Notice>}
      {!m ? (
        <Notice>No membership yet. <Link href="/membership" className="font-semibold underline">Choose a tier</Link></Notice>
      ) : (
        <div className="grid gap-6 lg:grid-cols-2">
          <div className="card space-y-2">
            <h2 className="h3">Current membership</h2>
            <p><span className="text-muted">Tier:</span> <strong>{u.tier?.name}</strong> ({money(u.tier?.priceCents ?? 0)}/yr)</p>
            <p><span className="text-muted">Status:</span> <StatusBadge status={m.status} /></p>
            <p><span className="text-muted">Member since:</span> {date(m.joinedAt)}</p>
            <p><span className="text-muted">Expires:</span> {date(m.expiresAt)}</p>
            <form action={setAutoRenew} className="flex items-center gap-2 pt-2 text-sm">
              <input type="checkbox" name="autoRenew" id="ar" defaultChecked={m.autoRenew} />
              <label htmlFor="ar">Remind me and renew automatically each year</label>
              <button className="btn-outline btn-sm ml-auto">Save</button>
            </form>
            <p className="text-xs text-muted">Automatic card charges start once the Stripe integration is live; until then we&apos;ll email you a renewal link.</p>
          </div>
          <form action={renewMembership} className="card space-y-3">
            <h2 className="h3">{m.status === "pending" ? "Complete payment" : m.status === "active" ? "Renew early or change tier" : "Renew membership"}</h2>
            <p className="text-sm text-muted">{m.status === "active" ? "Renewing early adds one year to your current expiry date." : "Your membership activates for one year as soon as payment clears."}</p>
            <select name="tierId" defaultValue={m.tierId} className="input">
              {tiers.map((t) => <option key={t.id} value={t.id}>{t.name} · {money(t.priceCents)}/year</option>)}
            </select>
            <button className="btn-gold w-full">Continue to payment</button>
          </form>
        </div>
      )}
      <div className="card overflow-x-auto">
        <h2 className="h3 mb-3">Payment history</h2>
        {payments.length ? (
          <table className="table">
            <thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Method</th><th>Status</th><th>Receipt</th></tr></thead>
            <tbody>
              {payments.map((p) => (
                <tr key={p.id}>
                  <td>{date(p.paidAt ?? p.createdAt)}</td><td>{p.description}</td><td>{money(p.amountCents)}</td>
                  <td className="capitalize">{p.method}</td><td><StatusBadge status={p.status} /></td><td>#{p.id}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : <Empty>No payments yet.</Empty>}
      </div>
    </div>
  );
}
