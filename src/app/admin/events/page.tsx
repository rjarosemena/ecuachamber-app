import Link from "next/link";
import { desc, eq, sql } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { dateTime, money } from "@/lib/format";

export default async function AdminEvents() {
  const rows = await db
    .select({ e: schema.events, tickets: sql<number>`coalesce(sum(case when ${schema.registrations.status} != 'cancelled' then ${schema.registrations.tickets} end),0)`, revenue: sql<number>`coalesce(sum(case when ${schema.registrations.status} = 'confirmed' then ${schema.registrations.amountCents} end),0)` })
    .from(schema.events).leftJoin(schema.registrations, eq(schema.registrations.eventId, schema.events.id))
    .groupBy(schema.events.id).orderBy(desc(schema.events.startsAt)).all();
  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between"><h1 className="h2">Events</h1><Link href="/admin/events/new" className="btn-primary">+ New event</Link></div>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>Event</th><th>When</th><th>Registered</th><th>Revenue</th><th>Visibility</th></tr></thead>
          <tbody>{rows.map(({ e, tickets, revenue }) => (
            <tr key={e.id}>
              <td><Link href={`/admin/events/${e.id}`} className="font-medium text-blue">{e.title}</Link></td>
              <td>{dateTime(e.startsAt)}</td><td>{tickets}{e.capacity ? ` / ${e.capacity}` : ""}</td><td>{money(revenue)}</td>
              <td>{e.published ? "Published" : "Draft"}{e.membersOnly ? " · members only" : ""}</td>
            </tr>))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
