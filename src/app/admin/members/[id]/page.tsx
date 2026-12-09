import Link from "next/link";
import { notFound } from "next/navigation";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date, money } from "@/lib/format";
import { adminRecordPayment, adminUpdateMember } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import { StatusBadge } from "@/components/ui";

const d = (x: Date | null) => (x ? x.toISOString().slice(0, 10) : "");

export default async function MemberDetail({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const row = await db.select({ m: schema.members, u: schema.users }).from(schema.members).innerJoin(schema.users, eq(schema.members.userId, schema.users.id)).where(eq(schema.members.id, Number(id))).get();
  if (!row) notFound();
  const { m, u } = row;
  const [tiers, payments, posts] = await Promise.all([
    db.select().from(schema.tiers).orderBy(desc(schema.tiers.priceCents)).all(),
    db.select().from(schema.payments).where(eq(schema.payments.memberId, m.id)).orderBy(desc(schema.payments.createdAt)).all(),
    db.select().from(schema.boardPosts).where(eq(schema.boardPosts.memberId, m.id)).all(),
  ]);
  return (
    <div className="space-y-6">
      <Link href="/admin/members" className="text-sm text-blue">← Members</Link>
      <div className="flex flex-wrap items-center gap-3">
        <h1 className="h2">{m.companyName || m.contactName}</h1><StatusBadge status={m.status} />
      </div>
      <p className="text-sm text-muted">{u.email} · account since {date(u.createdAt)} · {posts.length} board posts</p>
      <div className="grid gap-6 xl:grid-cols-3">
        <div className="card xl:col-span-2">
          <ActionForm action={adminUpdateMember} className="grid gap-3 sm:grid-cols-2">
            <input type="hidden" name="id" value={m.id} />
            <label className="label">Tier<select name="tierId" defaultValue={m.tierId} className="input mt-1">{tiers.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}</select></label>
            <label className="label">Status<select name="status" defaultValue={m.status} className="input mt-1">{["pending", "active", "expired", "cancelled"].map((s) => <option key={s}>{s}</option>)}</select></label>
            <label className="label">Joined<input type="date" name="joinedAt" defaultValue={d(m.joinedAt)} className="input mt-1" /></label>
            <label className="label">Expires<input type="date" name="expiresAt" defaultValue={d(m.expiresAt)} className="input mt-1" /></label>
            <label className="label">Company<input name="companyName" defaultValue={m.companyName} className="input mt-1" /></label>
            <label className="label">Contact name<input name="contactName" defaultValue={m.contactName} className="input mt-1" /></label>
            <label className="label">Phone<input name="phone" defaultValue={m.phone} className="input mt-1" /></label>
            <label className="label">Website<input name="website" defaultValue={m.website} className="input mt-1" /></label>
            <label className="label">Industry<input name="industry" defaultValue={m.industry} className="input mt-1" /></label>
            <label className="label">City<input name="city" defaultValue={m.city} className="input mt-1" /></label>
            <label className="label sm:col-span-2">Directory bio<textarea name="bio" defaultValue={m.bio} rows={3} className="input mt-1" /></label>
            <label className="label sm:col-span-2">Staff notes (private)<textarea name="notes" defaultValue={m.notes} rows={3} className="input mt-1" /></label>
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="showInDirectory" defaultChecked={m.showInDirectory} /> Listed in directory</label>
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="autoRenew" defaultChecked={m.autoRenew} /> Auto-renew</label>
            <button className="btn-primary sm:col-span-2 sm:justify-self-start">Save member</button>
          </ActionForm>
        </div>
        <div className="card">
          <h2 className="h3 mb-3">Record offline payment</h2>
          <ActionForm action={adminRecordPayment} className="space-y-3">
            <input type="hidden" name="memberId" value={m.id} />
            <select name="kind" className="input"><option value="membership">Membership / renewal (extends 1 year)</option><option value="other">Other (no extension)</option></select>
            <select name="tierId" defaultValue={m.tierId} className="input">{tiers.map((t) => <option key={t.id} value={t.id}>{t.name} · {money(t.priceCents)}</option>)}</select>
            <input name="amount" placeholder="Amount in USD (blank = tier price)" className="input" />
            <select name="method" className="input">{["check", "cash", "zelle", "wire", "card (terminal)"].map((x) => <option key={x}>{x}</option>)}</select>
            <input name="description" placeholder="Description (optional)" className="input" />
            <button className="btn-gold w-full">Record payment</button>
          </ActionForm>
        </div>
      </div>
      <div className="card overflow-x-auto">
        <h2 className="h3 mb-3">Payments</h2>
        <table className="table">
          <thead><tr><th>#</th><th>Date</th><th>Description</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
          <tbody>{payments.map((p) => <tr key={p.id}><td>{p.id}</td><td>{date(p.paidAt ?? p.createdAt)}</td><td>{p.description}</td><td>{money(p.amountCents)}</td><td>{p.method} ({p.provider})</td><td><StatusBadge status={p.status} /></td></tr>)}</tbody>
        </table>
      </div>
    </div>
  );
}
