import Link from "next/link";
import { and, asc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { getCurrentUser } from "@/lib/auth";
import { PageHero } from "@/components/ui";

export const metadata = { title: "Member directory" };

/** Public view: business name, industry, city. Full contact details live in the member portal. */
export default async function Directory({ searchParams }: { searchParams: Promise<{ q?: string }> }) {
  const { q = "" } = await searchParams;
  const user = await getCurrentUser();
  const rows = await db
    .select({ m: schema.members, tier: schema.tiers.name })
    .from(schema.members)
    .innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id))
    .where(and(eq(schema.members.status, "active"), eq(schema.members.showInDirectory, true)))
    .orderBy(asc(schema.members.companyName))
    .all();
  const needle = q.toLowerCase();
  const list = rows.filter(({ m }) => !needle || [m.companyName, m.industry, m.city, m.contactName].join(" ").toLowerCase().includes(needle));
  return (
    <>
      <PageHero eyebrow="Directorio" title="Member directory">Find and do business with chamber members.</PageHero>
      <section className="container-x py-10">
        <form className="mb-6 flex gap-2">
          <input name="q" defaultValue={q} placeholder="Search by company, industry or city" className="input max-w-md" />
          <button className="btn-primary">Search</button>
        </form>
        {user?.member?.status === "active" ? (
          <p className="mb-4 text-sm">You&apos;re a member: <Link href="/portal/directory" className="font-semibold text-blue">open the full directory with contact details →</Link></p>
        ) : (
          <p className="mb-4 text-sm text-muted">Contact details are visible to members. <Link href="/membership" className="font-semibold text-blue">Join the chamber</Link></p>
        )}
        <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
          {list.map(({ m, tier }) => (
            <div key={m.id} className="card">
              <p className="font-semibold text-navy">{m.companyName || m.contactName}</p>
              <p className="text-sm text-muted">{[m.industry, m.city].filter(Boolean).join(" · ")}</p>
              <span className="badge mt-2 bg-paper text-muted">{tier}</span>
            </div>
          ))}
        </div>
      </section>
    </>
  );
}
