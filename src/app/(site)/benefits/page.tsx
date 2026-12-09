import Link from "next/link";
import { asc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { PageHero } from "@/components/ui";

export const metadata = { title: "Member benefits" };

export default async function Benefits() {
  const [benefits, apps] = await Promise.all([
    db.select().from(schema.benefits).where(eq(schema.benefits.active, true)).orderBy(asc(schema.benefits.category)).all(),
    db.select().from(schema.vendorApps).where(eq(schema.vendorApps.active, true)).all(),
  ]);
  return (
    <>
      <PageHero eyebrow="Beneficios" title="Member benefits">
        Discounts, partner offers and business tools reserved for chamber members. Codes and app access are unlocked in the member portal.
      </PageHero>
      <section className="container-x py-12">
        <div className="grid gap-4 md:grid-cols-3">
          {benefits.map((b) => (
            <div key={b.id} className="card">
              <p className="eyebrow">{b.category}</p>
              <h3 className="h3 mt-1">{b.title}</h3>
              <p className="text-sm font-medium text-blue">{b.partner}</p>
              <p className="mt-2 text-sm text-muted">{b.description}</p>
              <p className="mt-3 text-xs font-semibold text-muted">🔒 Code available to members</p>
            </div>
          ))}
        </div>
        <h2 className="h2 mt-14">Member-only business apps</h2>
        <p className="mt-1 text-muted">Tools from vendor partners, accessible with your chamber login.</p>
        <div className="mt-6 grid gap-4 md:grid-cols-3">
          {apps.map((a) => (
            <div key={a.id} className="card">
              <h3 className="h3">{a.name}</h3>
              <p className="text-sm text-blue">by {a.vendor}</p>
              <p className="mt-2 text-sm text-muted">{a.description}</p>
            </div>
          ))}
        </div>
        <div className="mt-10 text-center">
          <Link href="/membership" className="btn-gold px-6 py-3">Become a member to unlock</Link>
        </div>
      </section>
    </>
  );
}
