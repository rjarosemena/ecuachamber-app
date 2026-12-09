import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { getCurrentUser } from "@/lib/auth";
import { money } from "@/lib/format";
import { joinChamber } from "@/app/actions/public";
import { ActionForm } from "@/components/FormState";
import { PageHero, Notice } from "@/components/ui";

export const metadata = { title: "Join the chamber" };

export default async function Join({ searchParams }: { searchParams: Promise<{ tier?: string }> }) {
  const { tier: tierSlug } = await searchParams;
  const user = await getCurrentUser();
  const tiers = await db.select().from(schema.tiers).where(eq(schema.tiers.active, true)).orderBy(desc(schema.tiers.priceCents)).all();
  const selected = tiers.find((t) => t.slug === tierSlug)?.slug ?? tiers.find((t) => t.featured)?.slug;
  const m = user?.member;

  return (
    <>
      <PageHero eyebrow="Join" title="Become a member" />
      <section className="container-x max-w-3xl py-12">
        {m?.status === "active" ? (
          <Notice>
            You already have an active membership. <Link href="/portal/billing" className="font-semibold underline">Manage or upgrade it in your portal.</Link>
          </Notice>
        ) : (
          <ActionForm action={joinChamber} className="space-y-6">
            <div className="card space-y-3">
              <h2 className="h3">1. Membership tier</h2>
              <div className="grid gap-2 sm:grid-cols-2">
                {tiers.map((t) => (
                  <label key={t.id} className="flex cursor-pointer items-start gap-3 rounded-lg border border-line p-3 has-[:checked]:border-blue has-[:checked]:bg-blue/5">
                    <input type="radio" name="tier" value={t.slug} defaultChecked={t.slug === selected} className="mt-1" />
                    <span>
                      <span className="block font-semibold">{t.name} · {money(t.priceCents)}/yr</span>
                      <span className="block text-xs text-muted">{t.tagline}</span>
                    </span>
                  </label>
                ))}
              </div>
            </div>

            {!user ? (
              <div className="card grid gap-4 sm:grid-cols-2">
                <h2 className="h3 sm:col-span-2">2. Your account</h2>
                <div>
                  <label className="label" htmlFor="name">Full name</label>
                  <input id="name" name="name" required className="input" autoComplete="name" />
                </div>
                <div>
                  <label className="label" htmlFor="email">Email</label>
                  <input id="email" name="email" type="email" required className="input" autoComplete="email" />
                </div>
                <div className="sm:col-span-2">
                  <label className="label" htmlFor="password">Password (8+ characters)</label>
                  <input id="password" name="password" type="password" minLength={8} required className="input" autoComplete="new-password" />
                </div>
                <p className="text-xs text-muted sm:col-span-2">
                  Already have an account? <Link href="/login?next=/join" className="font-semibold text-blue">Log in</Link> first.
                </p>
              </div>
            ) : (
              <Notice>Signed in as {user.email}.</Notice>
            )}

            <div className="card grid gap-4 sm:grid-cols-2">
              <h2 className="h3 sm:col-span-2">{user ? "2" : "3"}. Business details (for the directory)</h2>
              <div>
                <label className="label" htmlFor="companyName">Company / organization</label>
                <input id="companyName" name="companyName" className="input" defaultValue={m?.companyName} />
              </div>
              <div>
                <label className="label" htmlFor="industry">Industry</label>
                <input id="industry" name="industry" className="input" placeholder="e.g. Import/Export, Legal, Real Estate" defaultValue={m?.industry} />
              </div>
              <div>
                <label className="label" htmlFor="phone">Phone</label>
                <input id="phone" name="phone" className="input" defaultValue={m?.phone} />
              </div>
              <div>
                <label className="label" htmlFor="city">City</label>
                <input id="city" name="city" className="input" defaultValue={m?.city} />
              </div>
              <div className="sm:col-span-2">
                <label className="label" htmlFor="website">Website</label>
                <input id="website" name="website" className="input" placeholder="https://" defaultValue={m?.website} />
              </div>
            </div>

            <button className="btn-gold w-full py-3 text-base">Continue to secure payment</button>
            <p className="text-center text-xs text-muted">Your membership activates as soon as payment is confirmed.</p>
          </ActionForm>
        )}
      </section>
    </>
  );
}
