import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { money } from "@/lib/format";
import { PageHero } from "@/components/ui";

export const metadata = { title: "Membership" };

export default async function Membership() {
  const tiers = await db.select().from(schema.tiers).where(eq(schema.tiers.active, true)).orderBy(desc(schema.tiers.priceCents)).all();
  return (
    <>
      <PageHero eyebrow="Membresías" title="Choose your membership">
        All memberships are annual. Pay online by card and get immediate access to your member portal, the directory, member
        benefits and vendor apps.
      </PageHero>
      <section className="container-x py-14">
        <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          {tiers.map((t) => (
            <div key={t.id} id={t.slug} className={`card flex flex-col ${t.featured ? "border-2 border-gold shadow-lg" : ""}`}>
              {t.featured && <span className="badge mb-3 self-start bg-gold text-navy-dark">Most popular</span>}
              <h2 className="h2">{t.name}</h2>
              <p className="text-sm text-muted">{t.tagline}</p>
              <p className="my-4">
                <span className="text-4xl font-bold text-navy">{money(t.priceCents)}</span>
                <span className="text-muted"> / year</span>
              </p>
              <p className="mb-4 text-sm">{t.description}</p>
              <ul className="mb-6 space-y-2 text-sm">
                {t.features.map((f) => (
                  <li key={f} className="flex gap-2">
                    <span className="text-gold">✔</span>
                    <span>{f}</span>
                  </li>
                ))}
              </ul>
              <Link href={`/join?tier=${t.slug}`} className={`${t.featured ? "btn-gold" : "btn-primary"} mt-auto`}>
                Join as {t.name}
              </Link>
            </div>
          ))}
        </div>
        <div className="card mt-10 bg-paper">
          <h3 className="h3">Questions about which tier fits?</h3>
          <p className="mt-1 text-sm text-muted">
            We&apos;re happy to help. <Link className="font-semibold text-blue" href="/contact">Contact the chamber office</Link> and
            we&apos;ll recommend the best option for your business.
          </p>
        </div>
      </section>
    </>
  );
}
