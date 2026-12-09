import Link from "next/link";
import { notFound } from "next/navigation";
import { asc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { money } from "@/lib/format";
import { adminSetRegistrationStatus, adminToggleCheckIn } from "@/app/actions/admin";
import { EventForm } from "@/components/admin/EventForm";
import { StatusBadge } from "@/components/ui";

export default async function AdminEvent({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const e = await db.select().from(schema.events).where(eq(schema.events.id, Number(id))).get();
  if (!e) notFound();
  const regs = await db.select().from(schema.registrations).where(eq(schema.registrations.eventId, e.id)).orderBy(asc(schema.registrations.name)).all();
  const active = regs.filter((r) => r.status !== "cancelled");
  const tickets = active.reduce((s, r) => s + r.tickets, 0);
  const checked = active.filter((r) => r.checkedIn).length;
  return (
    <div className="space-y-6">
      <Link href="/admin/events" className="text-sm text-blue">← Events</Link>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="h2">{e.title}</h1>
        <div className="flex gap-2">
          <Link href={`/events/${e.slug}`} className="btn-outline btn-sm" target="_blank">View public page ↗</Link>
          <a href={`/admin/crm/export?event=${e.id}`} className="btn-outline btn-sm">Export attendees CSV</a>
        </div>
      </div>
      <div className="card"><EventForm e={e} /></div>
      <div className="card overflow-x-auto">
        <h2 className="h3 mb-1">Registrations</h2>
        <p className="mb-3 text-sm text-muted">{tickets} tickets{e.capacity ? ` of ${e.capacity}` : ""} · {checked}/{active.length} parties checked in</p>
        <table className="table">
          <thead><tr><th>Name</th><th>Company</th><th>Email</th><th>Tickets</th><th>Paid</th><th>Status</th><th>Check-in</th></tr></thead>
          <tbody>{regs.map((r) => (
            <tr key={r.id}>
              <td>{r.name}</td><td>{r.company}</td><td>{r.email}</td><td>{r.tickets}</td><td>{money(r.amountCents)}</td>
              <td>
                <form action={adminSetRegistrationStatus} className="flex items-center gap-1">
                  <input type="hidden" name="id" value={r.id} /><StatusBadge status={r.status} />
                  {r.status !== "cancelled" ? <button name="status" value="cancelled" className="text-xs text-red underline">cancel</button> : <button name="status" value="confirmed" className="text-xs text-blue underline">restore</button>}
                </form>
              </td>
              <td><form action={adminToggleCheckIn}><input type="hidden" name="id" value={r.id} /><button className={`btn-sm btn ${r.checkedIn ? "bg-green-600 text-white" : "btn-outline"}`}>{r.checkedIn ? "✔ In" : "Check in"}</button></form></td>
            </tr>))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
