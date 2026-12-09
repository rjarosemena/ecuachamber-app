import Link from "next/link";
import { and, asc, desc, eq, gte } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireUser } from "@/lib/auth";
import { date, dateTime, daysUntil, money } from "@/lib/format";
import { Notice, Stat, StatusBadge } from "@/components/ui";

export default async function PortalHome({ searchParams }: { searchParams: Promise<{ welcome?: string; inactive?: string; paid?: string; failed?: string }> }) {
  const sp = await searchParams;
  const u = await requireUser();
  const m = u.member;
  const left = daysUntil(m?.expiresAt);
  const [events, posts] = await Promise.all([
    db.select().from(schema.events).where(and(eq(schema.events.published, true), gte(schema.events.startsAt, new Date()))).orderBy(asc(schema.events.startsAt)).limit(3).all(),
    db.select({ p: schema.boardPosts, company: schema.members.companyName })
      .from(schema.boardPosts).innerJoin(schema.members, eq(schema.boardPosts.memberId, schema.members.id))
      .where(eq(schema.boardPosts.status, "open")).orderBy(desc(schema.boardPosts.createdAt)).limit(4).all(),
  ]);

  return (
    <div className="space-y-6">
      <h1 className="h2">Welcome, {u.name.split(" ")[0]}</h1>
      {sp.welcome && sp.paid && <Notice tone="success">Welcome to the chamber! Your membership is active and a receipt was emailed to you.</Notice>}
      {sp.failed && <Notice tone="warn">Your payment didn&apos;t go through. You can try again from <Link className="underline" href="/portal/billing">billing</Link>.</Notice>}
      {sp.inactive && <Notice tone="warn">That area is for active members. Complete or renew your membership to unlock it.</Notice>}

      {!m ? (
        <Notice>You don&apos;t have a membership yet. <Link href="/membership" className="font-semibold underline">Choose a tier to join →</Link></Notice>
      ) : m.status !== "active" ? (
        <div className="card flex flex-wrap items-center justify-between gap-4 border-l-4 border-l-red">
          <div>
            <p className="font-semibold">Your {u.tier?.name} membership is {m.status}.</p>
            <p className="text-sm text-muted">{m.status === "pending" ? "Complete your payment to activate it." : "Renew to restore your member access."}</p>
          </div>
          <Link href="/portal/billing" className="btn-gold">{m.status === "pending" ? "Complete payment" : "Renew now"}</Link>
        </div>
      ) : left !== null && left <= 30 ? (
        <div className="card flex flex-wrap items-center justify-between gap-4 border-l-4 border-l-gold">
          <p><strong>Your membership expires in {left} days</strong> ({date(m.expiresAt)}).</p>
          <Link href="/portal/billing" className="btn-gold">Renew</Link>
        </div>
      ) : null}

      {m && (
        <div className="grid gap-4 sm:grid-cols-3">
          <Stat label="Tier" value={u.tier?.name} hint={u.tier ? `${money(u.tier.priceCents)}/year` : undefined} href="/portal/billing" />
          <Stat label="Status" value={<StatusBadge status={m.status} />} hint={m.joinedAt ? `Member since ${date(m.joinedAt)}` : undefined} />
          <Stat label="Renews / expires" value={date(m.expiresAt)} hint={m.autoRenew ? "Auto-renew on" : "Auto-renew off"} href="/portal/billing" />
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-2">
        <div className="card">
          <div className="mb-3 flex justify-between"><h2 className="h3">Upcoming events</h2><Link href="/events" className="text-sm text-blue">All</Link></div>
          <ul className="divide-y divide-line">
            {events.map((e) => (
              <li key={e.id} className="py-2">
                <Link href={`/events/${e.slug}`} className="font-medium hover:text-blue">{e.title}</Link>
                <p className="text-xs text-muted">{dateTime(e.startsAt)} · Members {e.memberPriceCents ? money(e.memberPriceCents) : "free"}</p>
              </li>
            ))}
          </ul>
        </div>
        <div className="card">
          <div className="mb-3 flex justify-between"><h2 className="h3">Latest on the board</h2><Link href="/portal/board" className="text-sm text-blue">Open board</Link></div>
          <ul className="divide-y divide-line">
            {posts.map(({ p, company }) => (
              <li key={p.id} className="py-2">
                <StatusBadge status={p.type} /> <span className="font-medium">{p.title}</span>
                <p className="text-xs text-muted">{company} · {date(p.createdAt)}</p>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  );
}
