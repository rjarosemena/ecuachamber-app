import Link from "next/link";
import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { adminDeleteNews, adminSaveNews } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";

export default async function EditNews({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const n = await db.select().from(schema.news).where(eq(schema.news.id, Number(id))).get();
  if (!n) notFound();
  return (
    <div className="space-y-4">
      <Link href="/admin/news" className="text-sm text-blue">← News</Link>
      <div className="card">
        <ActionForm action={adminSaveNews} className="space-y-3">
          <input type="hidden" name="id" value={n.id} />
          <input name="title" defaultValue={n.title} className="input" />
          <input name="slug" defaultValue={n.slug} className="input" />
          <input name="excerpt" defaultValue={n.excerpt} className="input" />
          <input type="date" name="publishedAt" defaultValue={n.publishedAt.toISOString().slice(0, 10)} className="input max-w-xs" />
          <textarea name="body" defaultValue={n.body} rows={12} className="input" />
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="published" defaultChecked={n.published} /> Published</label>
          <button className="btn-primary">Save</button>
        </ActionForm>
        <form action={adminDeleteNews} className="mt-4"><input type="hidden" name="id" value={n.id} /><button className="btn-danger btn-sm">Delete article</button></form>
      </div>
    </div>
  );
}
