import Link from "next/link";
import { and, asc, desc, eq, gte, lt } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { dateTime, money } from "@/lib/format";
import { PageHero, Empty } from "@/components/ui";

export const metadata = { title: "Events" };

export default async function Events() {
  const now = new Date();
  const [upcoming, past] = await Promise.all([
    db.select().from(schema.events).where(and(eq(schema.events.published, true), gte(schema.events.startsAt, now))).orderBy(asc(schema.events.startsAt)).all(),
    db.select().from(schema.events).where(and(eq(schema.events.published, true), lt(schema.events.startsAt, now))).orderBy(desc(schema.events.startsAt)).limit(6).all(),
  ]);
  return (
    <>
      <PageHero eyebrow="Eventos" title="Events">Networking nights, seminars, trade missions and our annual awards.</PageHero>
      <section className="container-x space-y-4 py-12">
        <h2 className="h2">Upcoming</h2>
        {upcoming.map((e) => (
          <Link key={e.id} href={`/events/${e.slug}`} className="card flex flex-col gap-4 hover:shadow-md sm:flex-row sm:items-center">
            <div className="w-24 shrink-0 rounded-lg bg-navy p-3 text-center text-white">
              <p className="text-xs uppercase text-gold">{e.startsAt.toLocaleString("en-US", { month: "short", timeZone: "America/New_York" })}</p>
              <p className="text-3xl font-bold">{e.startsAt.toLocaleString("en-US", { day: "numeric", timeZone: "America/New_York" })}</p>
            </div>
            <div className="flex-1">
              <h3 className="h3">{e.title}{e.membersOnly && <span className="badge ml-2 bg-gold-light text-navy">Members only</span>}</h3>
              <p className="text-sm text-muted">{dateTime(e.startsAt)} · {e.location}</p>
              <p className="mt-1 text-sm">{e.summary}</p>
            </div>
            <div className="text-sm sm:text-right">
              <p>Members: <strong>{e.memberPriceCents ? money(e.memberPriceCents) : "Free"}</strong></p>
              {!e.membersOnly && <p>General: <strong>{e.publicPriceCents ? money(e.publicPriceCents) : "Free"}</strong></p>}
            </div>
          </Link>
        ))}
        {!upcoming.length && <Empty>No upcoming events right now. Subscribe to our newsletter to hear first.</Empty>}

        {past.length > 0 && (
          <>
            <h2 className="h2 pt-8">Past events</h2>
            <div className="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
              {past.map((e) => (
                <div key={e.id} className="card">
                  <p className="text-xs text-muted">{dateTime(e.startsAt)}</p>
                  <p className="font-semibold">{e.title}</p>
                </div>
              ))}
            </div>
          </>
        )}
      </section>
    </>
  );
}
