import Link from "next/link";
import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { adminSaveNews } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";

export default async function AdminNews() {
  const items = await db.select().from(schema.news).orderBy(desc(schema.news.publishedAt)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">News</h1>
      <div className="card overflow-x-auto p-0">
        <table className="table"><thead><tr><th>Title</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>{items.map((n) => <tr key={n.id}><td><Link href={`/admin/news/${n.id}`} className="text-blue">{n.title}</Link></td><td>{date(n.publishedAt)}</td><td>{n.published ? "Published" : "Draft"}</td></tr>)}</tbody>
        </table>
      </div>
      <details className="card"><summary className="cursor-pointer font-semibold text-navy">+ New article</summary>
        <ActionForm action={adminSaveNews} className="mt-4 space-y-3">
          <input name="title" placeholder="Title" className="input" required />
          <input name="excerpt" placeholder="Short excerpt" className="input" />
          <textarea name="body" placeholder="Body (blank line between paragraphs)" rows={8} className="input" required />
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="published" defaultChecked /> Publish now</label>
          <button className="btn-primary">Save article</button>
        </ActionForm>
      </details>
    </div>
  );
}
