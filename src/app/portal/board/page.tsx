import { desc, eq, ne } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { requireActiveMember } from "@/lib/auth";
import { date } from "@/lib/format";
import { createBoardPost, closeBoardPost } from "@/app/actions/portal";
import { ActionForm } from "@/components/FormState";
import { StatusBadge } from "@/components/ui";

const categories = ["General", "Suppliers", "Services", "Hiring", "Partnerships", "Import/Export", "Real estate", "Financing"];

export default async function Board({ searchParams }: { searchParams: Promise<{ type?: string }> }) {
  const u = await requireActiveMember("/portal/board");
  const { type } = await searchParams;
  const rows = await db
    .select({ p: schema.boardPosts, m: schema.members, email: schema.users.email })
    .from(schema.boardPosts)
    .innerJoin(schema.members, eq(schema.boardPosts.memberId, schema.members.id))
    .innerJoin(schema.users, eq(schema.members.userId, schema.users.id))
    .where(ne(schema.boardPosts.status, "hidden"))
    .orderBy(desc(schema.boardPosts.createdAt))
    .all();
  const list = rows.filter((r) => !type || r.p.type === type);
  return (
    <div className="space-y-6">
      <h1 className="h2">Needs & offers board</h1>
      <p className="text-sm text-muted">Post what your business needs or what you can offer other members. Members reply directly by email.</p>
      {u.member && (
        <details className="card">
          <summary className="cursor-pointer font-semibold text-navy">+ New post</summary>
          <ActionForm action={createBoardPost} className="mt-4 grid gap-3 sm:grid-cols-2">
            <select name="type" className="input"><option value="need">I need…</option><option value="offer">I offer…</option></select>
            <select name="category" className="input">{categories.map((c) => <option key={c}>{c}</option>)}</select>
            <input name="title" placeholder="Short title" required className="input sm:col-span-2" />
            <textarea name="body" placeholder="Details" rows={4} required className="input sm:col-span-2" />
            <button className="btn-primary sm:col-span-2 sm:justify-self-start">Post to board</button>
          </ActionForm>
        </details>
      )}
      <div className="flex gap-2 text-sm">
        {[["", "All"], ["need", "Needs"], ["offer", "Offers"]].map(([v, l]) => (
          <a key={v} href={v ? `?type=${v}` : "?"} className={`btn-sm btn ${type === v || (!type && !v) ? "bg-navy text-white" : "btn-outline"}`}>{l}</a>
        ))}
      </div>
      <div className="space-y-3">
        {list.map(({ p, m, email }) => (
          <div key={p.id} className={`card ${p.status === "closed" ? "opacity-60" : ""}`}>
            <div className="flex flex-wrap items-center gap-2">
              <StatusBadge status={p.type} /><span className="badge bg-paper text-muted">{p.category}</span>
              {p.status === "closed" && <StatusBadge status="closed" />}
              <span className="ml-auto text-xs text-muted">{date(p.createdAt)}</span>
            </div>
            <h2 className="mt-2 font-semibold text-navy">{p.title}</h2>
            <p className="mt-1 whitespace-pre-line text-sm">{p.body}</p>
            <div className="mt-3 flex items-center gap-3 text-sm">
              <span className="text-muted">{m.companyName || m.contactName}</span>
              {p.status === "open" && <a className="text-blue" href={`mailto:${email}?subject=${encodeURIComponent("Re: " + p.title)}`}>Reply by email</a>}
              {u.member?.id === m.id && p.status === "open" && (
                <form action={closeBoardPost} className="ml-auto"><input type="hidden" name="id" value={p.id} /><button className="btn-outline btn-sm">Mark as closed</button></form>
              )}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
