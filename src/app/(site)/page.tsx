import Link from "next/link";
import { and, asc, desc, eq, gte } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { site } from "@/lib/site";
import { date, dateTime, money } from "@/lib/format";
import { Notice, PhotoTile } from "@/components/ui";

export default async function Home({ searchParams }: { searchParams: Promise<{ subscribed?: string }> }) {
  const sp = await searchParams;
  const [upcoming, latest, tiers] = await Promise.all([
    db.select().from(schema.events).where(and(eq(schema.events.published, true), gte(schema.events.startsAt, new Date()))).orderBy(asc(schema.events.startsAt)).limit(3).all(),
    db.select().from(schema.news).where(eq(schema.news.published, true)).orderBy(desc(schema.news.publishedAt)).limit(3).all(),
    db.select().from(schema.tiers).where(eq(schema.tiers.active, true)).orderBy(desc(schema.tiers.priceCents)).all(),
  ]);
  const memberCount = (await db.select({ id: schema.members.id }).from(schema.members).where(eq(schema.members.status, "active")).all()).length;

  return (
    <>
      {sp.subscribed && (
        <div className="container-x pt-4">
          <Notice tone="success">Thanks for subscribing! You&apos;ll hear about our next events and news.</Notice>
        </div>
      )}
      <section className="relative overflow-hidden bg-navy text-white">
        <div className="absolute inset-0 opacity-20" style={{ background: "radial-gradient(circle at 80% 20%, #f2b705 0, transparent 40%), radial-gradient(circle at 10% 90%, #c8102e 0, transparent 35%)" }} />
        <div className="container-x relative grid items-center gap-10 py-20 md:grid-cols-2">
          <div>
            <p className="mb-3 text-xs font-bold uppercase tracking-widest text-gold">Since {site.founded} · Florida</p>
            <h1 className="font-display text-4xl font-bold leading-tight sm:text-5xl">
              Connecting Ecuadorian and American business.
            </h1>
            <p className="mt-5 max-w-lg text-lg text-white/80">
              Networking, binational trade, and a community of entrepreneurs that opens doors between Ecuador and the United States.
            </p>
            <div className="mt-8 flex flex-wrap gap-3">
              <Link href="/membership" className="btn-gold px-6 py-3 text-base">Become a member</Link>
              <Link href="/events" className="btn border border-white/30 px-6 py-3 text-base text-white hover:bg-white/10">Upcoming events</Link>
            </div>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <PhotoTile className="col-span-2 h-44" label="Networking night" />
            <PhotoTile className="h-32" color="#c8102e" label="Business awards" />
            <PhotoTile className="h-32" color="#1d4e9e" label="Trade mission" />
          </div>
        </div>
      </section>

      <section className="border-b border-line bg-white">
        <div className="container-x grid grid-cols-2 gap-6 py-10 text-center md:grid-cols-4">
          {[
            [`${new Date().getFullYear() - site.founded}+`, "years serving the community"],
            ["750+", "networking events held"],
            [memberCount > 0 ? `${memberCount}` : "100s", "active member businesses"],
            ["FEBICHAM", "access to binational chambers"],
          ].map(([n, l]) => (
            <div key={l}>
              <p className="font-display text-3xl font-bold text-navy">{n}</p>
              <p className="mt-1 text-sm text-muted">{l}</p>
            </div>
          ))}
        </div>
      </section>

      <section className="container-x py-16">
        <div className="grid gap-6 md:grid-cols-3">
          {[
            ["Grow your network", "Meet decision-makers at monthly networking events, business roundtables and our annual awards."],
            ["Get discovered", "Your business listed in our member directory and promoted through chamber channels."],
            ["Save with partners", "Exclusive discounts and member-only apps from vendors who support our community."],
          ].map(([t, d]) => (
            <div key={t} className="card border-t-4 border-t-gold">
              <h3 className="h3">{t}</h3>
              <p className="mt-2 text-sm text-muted">{d}</p>
            </div>
          ))}
        </div>
      </section>

      <section className="bg-paper py-16">
        <div className="container-x">
          <div className="mb-8 flex items-end justify-between">
            <div>
              <p className="eyebrow">Calendar</p>
              <h2 className="h2">Upcoming events</h2>
            </div>
            <Link href="/events" className="text-sm font-semibold text-blue">All events →</Link>
          </div>
          <div className="grid gap-6 md:grid-cols-3">
            {upcoming.map((e) => (
              <Link key={e.id} href={`/events/${e.slug}`} className="card transition hover:shadow-md">
                <p className="text-xs font-semibold uppercase text-red">{dateTime(e.startsAt)}</p>
                <h3 className="h3 mt-2">{e.title}</h3>
                <p className="mt-2 line-clamp-3 text-sm text-muted">{e.summary}</p>
                <p className="mt-3 text-sm font-medium">
                  {e.memberPriceCents === 0 ? "Free for members" : `Members ${money(e.memberPriceCents)}`}
                  {e.membersOnly ? " · Members only" : ""}
                </p>
              </Link>
            ))}
            {!upcoming.length && <p className="text-sm text-muted">New events are announced soon.</p>}
          </div>
        </div>
      </section>

      <section className="container-x py-16">
        <div className="mb-8 text-center">
          <p className="eyebrow">Membership</p>
          <h2 className="h2">A tier for every stage of business</h2>
        </div>
        <div className="flex flex-wrap justify-center gap-3">
          {tiers.map((t) => (
            <Link key={t.id} href={`/membership#${t.slug}`} className={`rounded-full border px-5 py-2 text-sm font-semibold ${t.featured ? "border-gold bg-gold-light text-navy" : "border-line"}`}>
              {t.name} · {money(t.priceCents)}/yr
            </Link>
          ))}
        </div>
      </section>

      <section className="bg-paper py-16">
        <div className="container-x">
          <div className="mb-8 flex items-end justify-between">
            <div>
              <p className="eyebrow">News</p>
              <h2 className="h2">From the chamber</h2>
            </div>
            <Link href="/news" className="text-sm font-semibold text-blue">All news →</Link>
          </div>
          <div className="grid gap-6 md:grid-cols-3">
            {latest.map((n) => (
              <Link key={n.id} href={`/news/${n.slug}`} className="card hover:shadow-md">
                <p className="text-xs text-muted">{date(n.publishedAt)}</p>
                <h3 className="h3 mt-1">{n.title}</h3>
                <p className="mt-2 line-clamp-3 text-sm text-muted">{n.excerpt}</p>
              </Link>
            ))}
          </div>
        </div>
      </section>

      <section className="bg-red text-white">
        <div className="container-x flex flex-col items-center justify-between gap-4 py-10 md:flex-row">
          <p className="font-display text-2xl font-bold">Ready to grow with the chamber?</p>
          <Link href="/membership" className="btn bg-white px-6 py-3 text-red hover:bg-gold-light">See membership options</Link>
        </div>
      </section>
    </>
  );
}
