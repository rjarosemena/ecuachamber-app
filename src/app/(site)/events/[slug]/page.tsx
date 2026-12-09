import Link from "next/link";
import { notFound } from "next/navigation";
import { and, eq, ne, sql } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { getCurrentUser } from "@/lib/auth";
import { dateTime, money } from "@/lib/format";
import { registerForEvent } from "@/app/actions/public";
import { ActionForm } from "@/components/FormState";
import { Notice, PhotoTile } from "@/components/ui";

export default async function EventPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<{ registered?: string; paid?: string; failed?: string }>;
}) {
  const { slug } = await params;
  const sp = await searchParams;
  const ev = await db.select().from(schema.events).where(eq(schema.events.slug, slug)).get();
  if (!ev || !ev.published) notFound();
  const user = await getCurrentUser();
  const isMember = user?.member?.status === "active";
  const taken =
    (await db
      .select({ n: sql<number>`coalesce(sum(${schema.registrations.tickets}),0)` })
      .from(schema.registrations)
      .where(and(eq(schema.registrations.eventId, ev.id), ne(schema.registrations.status, "cancelled")))
      .get())?.n ?? 0;
  const remaining = ev.capacity ? Math.max(0, ev.capacity - taken) : null;
  const reg = sp.registered
    ? await db.select().from(schema.registrations).where(eq(schema.registrations.id, Number(sp.registered))).get()
    : null;
  const closed = ev.startsAt < new Date();
  const price = isMember ? ev.memberPriceCents : ev.publicPriceCents;

  return (
    <section className="container-x grid gap-10 py-12 md:grid-cols-5">
      <div className="md:col-span-3">
        <Link href="/events" className="text-sm text-blue">← All events</Link>
        <h1 className="h1 mt-3">{ev.title}</h1>
        <p className="mt-2 text-muted">{dateTime(ev.startsAt)} · {ev.location}</p>
        <PhotoTile className="my-6 h-56" label={ev.title} />
        <div className="prose-ec whitespace-pre-line">{ev.description}</div>
      </div>
      <aside className="md:col-span-2">
        <div className="card sticky top-24 space-y-4">
          {reg?.status === "confirmed" && <Notice tone="success">You&apos;re registered! A confirmation was sent to {reg.email}.</Notice>}
          {sp.failed && <Notice tone="warn">The payment didn&apos;t go through. You can try again below.</Notice>}
          <div className="text-sm">
            <p>Members: <strong>{ev.memberPriceCents ? money(ev.memberPriceCents) : "Free"}</strong></p>
            {!ev.membersOnly && <p>General admission: <strong>{ev.publicPriceCents ? money(ev.publicPriceCents) : "Free"}</strong></p>}
            {remaining !== null && <p className="mt-1 text-muted">{remaining} seats remaining</p>}
          </div>
          {closed ? (
            <Notice>Registration is closed.</Notice>
          ) : remaining === 0 ? (
            <Notice tone="warn">This event is sold out.</Notice>
          ) : ev.membersOnly && !isMember ? (
            <Notice>
              This event is for active members. <Link href={`/login?next=/events/${ev.slug}`} className="font-semibold underline">Log in</Link> or{" "}
              <Link href="/membership" className="font-semibold underline">join the chamber</Link>.
            </Notice>
          ) : (
            <ActionForm action={registerForEvent} className="space-y-3">
              <h2 className="h3">Register</h2>
              <input type="hidden" name="eventId" value={ev.id} />
              <input name="name" required placeholder="Full name" className="input" defaultValue={user?.name} />
              <input name="email" type="email" required placeholder="Email" className="input" defaultValue={user?.email} />
              <input name="company" placeholder="Company" className="input" defaultValue={user?.member?.companyName} />
              <label className="label">Tickets
                <select name="tickets" className="input mt-1" defaultValue="1">
                  {Array.from({ length: Math.min(10, remaining ?? 10) }, (_, i) => i + 1).map((n) => <option key={n}>{n}</option>)}
                </select>
              </label>
              <button className="btn-gold w-full">{price ? `Register · ${money(price)} per ticket` : "Register for free"}</button>
              {!isMember && ev.memberPriceCents < ev.publicPriceCents && (
                <p className="text-xs text-muted">Members save {money(ev.publicPriceCents - ev.memberPriceCents)} per ticket. <Link href="/login" className="underline">Log in</Link></p>
              )}
            </ActionForm>
          )}
        </div>
      </aside>
    </section>
  );
}
