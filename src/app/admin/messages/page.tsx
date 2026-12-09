import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { dateTime } from "@/lib/format";
import { adminMarkMessage } from "@/app/actions/admin";
import { Empty } from "@/components/ui";

export default async function Messages() {
  const list = await db.select().from(schema.contactMessages).orderBy(desc(schema.contactMessages.createdAt)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Contact inbox</h1>
      {!list.length && <Empty>No messages yet.</Empty>}
      {list.map((m) => (
        <div key={m.id} className={`card ${m.handled ? "opacity-60" : "border-l-4 border-l-gold"}`}>
          <div className="flex flex-wrap justify-between gap-2 text-sm"><strong>{m.name} · <a href={`mailto:${m.email}`} className="text-blue">{m.email}</a></strong><span className="text-muted">{dateTime(m.createdAt)}</span></div>
          {m.subject && <p className="mt-1 font-semibold">{m.subject}</p>}
          <p className="mt-2 whitespace-pre-line text-sm">{m.message}</p>
          <form action={adminMarkMessage} className="mt-3"><input type="hidden" name="id" value={m.id} /><button name="handled" value={m.handled ? "0" : "1"} className="btn-outline btn-sm">{m.handled ? "Mark unread" : "Mark handled"}</button></form>
        </div>
      ))}
    </div>
  );
}
