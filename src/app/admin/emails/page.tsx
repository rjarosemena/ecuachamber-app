import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { dateTime } from "@/lib/format";

export default async function EmailLog({ searchParams }: { searchParams: Promise<{ id?: string }> }) {
  const { id } = await searchParams;
  const list = await db.select().from(schema.emailLog).orderBy(desc(schema.emailLog.id)).limit(200).all();
  const open = list.find((e) => String(e.id) === id);
  return (
    <div className="space-y-4">
      <h1 className="h2">Email log</h1>
      <p className="text-sm text-muted">Every email the app sends. With the mock provider (no email service connected yet), messages are recorded here instead of being delivered.</p>
      <div className="grid gap-4 lg:grid-cols-2">
        <div className="card overflow-x-auto p-0">
          <table className="table">
            <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Via</th></tr></thead>
            <tbody>{list.map((e) => <tr key={e.id} className={open?.id === e.id ? "bg-gold-light" : ""}><td className="whitespace-nowrap">{dateTime(e.createdAt)}</td><td>{e.to}</td><td><a className="text-blue" href={`?id=${e.id}`}>{e.subject}</a></td><td>{e.provider}{e.status !== "sent" && ` · ${e.status}`}</td></tr>)}</tbody>
          </table>
        </div>
        {open && <iframe title="Email preview" srcDoc={open.html} sandbox="" className="h-[600px] w-full rounded-xl border border-line bg-white" />}
      </div>
    </div>
  );
}
