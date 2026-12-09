import Link from "next/link";
import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";

export default async function Article({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const n = await db.select().from(schema.news).where(eq(schema.news.slug, slug)).get();
  if (!n || !n.published) notFound();
  return (
    <article className="container-x max-w-3xl py-12">
      <Link href="/news" className="text-sm text-blue">← All news</Link>
      <p className="mt-4 text-sm text-muted">{date(n.publishedAt)}</p>
      <h1 className="h1 mt-1">{n.title}</h1>
      <div className="prose-ec mt-6 text-lg">
        {n.body.split(/\n{2,}/).map((p, i) => <p key={i}>{p}</p>)}
      </div>
    </article>
  );
}
