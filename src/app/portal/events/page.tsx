import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireUser } from "@/lib/auth";
import { dateTime, money } from "@/lib/format";
import { Empty, StatusBadge } from "@/components/ui";

export default async function MyEvents() {
  const u = await requireUser("/portal/events");
  const rows = await db
    .select({ r: schema.registrations, e: schema.events })
    .from(schema.registrations)
    .innerJoin(schema.events, eq(schema.registrations.eventId, schema.events.id))
    .where(eq(schema.registrations.email, u.email))
    .orderBy(desc(schema.events.startsAt))
    .all();
  return (
    <div className="space-y-4">
      <h1 className="h2">My events</h1>
      {rows.length ? (
        <div className="card overflow-x-auto">
          <table className="table">
            <thead><tr><th>Event</th><th>When</th><th>Tickets</th><th>Paid</th><th>Status</th></tr></thead>
            <tbody>
              {rows.map(({ r, e }) => (
                <tr key={r.id}>
                  <td><Link href={`/events/${e.slug}`} className="text-blue">{e.title}</Link></td>
                  <td>{dateTime(e.startsAt)}</td><td>{r.tickets}</td><td>{money(r.amountCents)}</td><td><StatusBadge status={r.status} /></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <Empty>No registrations yet. <Link href="/events" className="text-blue">Browse events</Link></Empty>
      )}
    </div>
  );
}
