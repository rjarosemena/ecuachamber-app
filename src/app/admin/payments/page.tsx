import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date, money } from "@/lib/format";
import { adminSetPaymentStatus } from "@/app/actions/admin";
import { StatusBadge } from "@/components/ui";

export default async function Payments({ searchParams }: { searchParams: Promise<{ status?: string; kind?: string }> }) {
  const { status = "", kind = "" } = await searchParams;
  const rows = await db.select({ p: schema.payments, name: schema.users.name }).from(schema.payments).leftJoin(schema.users, eq(schema.payments.userId, schema.users.id)).orderBy(desc(schema.payments.createdAt)).all();
  const list = rows.filter(({ p }) => (!status || p.status === status) && (!kind || p.kind === kind));
  const total = list.filter(({ p }) => p.status === "paid").reduce((s, { p }) => s + p.amountCents, 0);
  return (
    <div className="space-y-4">
      <h1 className="h2">Payments</h1>
      <form className="flex flex-wrap gap-2">
        <select name="status" defaultValue={status} className="input max-w-[160px]"><option value="">All statuses</option>{["paid", "pending", "failed", "refunded"].map((s) => <option key={s}>{s}</option>)}</select>
        <select name="kind" defaultValue={kind} className="input max-w-[160px]"><option value="">All types</option>{["membership", "renewal", "event", "other"].map((s) => <option key={s}>{s}</option>)}</select>
        <button className="btn-primary">Filter</button>
        <span className="ml-auto self-center text-sm">Paid total: <strong>{money(total)}</strong></span>
      </form>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>#</th><th>Date</th><th>Payer</th><th>Description</th><th>Type</th><th>Amount</th><th>Via</th><th>Status</th><th></th></tr></thead>
          <tbody>
            {list.map(({ p, name }) => (
              <tr key={p.id}>
                <td>{p.id}</td><td>{date(p.paidAt ?? p.createdAt)}</td><td>{name ?? "Guest"}</td><td>{p.description}</td><td>{p.kind}</td><td>{money(p.amountCents)}</td><td>{p.provider}/{p.method}</td><td><StatusBadge status={p.status} /></td>
                <td>
                  <form action={adminSetPaymentStatus} className="flex gap-1">
                    <input type="hidden" name="id" value={p.id} />
                    {p.status === "pending" && <button name="status" value="paid" className="btn-outline btn-sm">Mark paid</button>}
                    {p.status === "paid" && <button name="status" value="refunded" className="btn-outline btn-sm">Mark refunded</button>}
                  </form>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
