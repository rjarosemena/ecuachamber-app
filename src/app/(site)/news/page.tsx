import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { PageHero, PhotoTile } from "@/components/ui";

export const metadata = { title: "News" };

export default async function News() {
  const items = await db.select().from(schema.news).where(eq(schema.news.published, true)).orderBy(desc(schema.news.publishedAt)).all();
  return (
    <>
      <PageHero eyebrow="Noticias" title="News & announcements" />
      <section className="container-x grid gap-6 py-12 md:grid-cols-3">
        {items.map((n, i) => (
          <Link key={n.id} href={`/news/${n.slug}`} className="card flex flex-col hover:shadow-md">
            <PhotoTile className="mb-4 h-36" color={["#0b2a5b", "#c8102e", "#1d4e9e"][i % 3]} />
            <p className="text-xs text-muted">{date(n.publishedAt)}</p>
            <h2 className="h3 mt-1">{n.title}</h2>
            <p className="mt-2 text-sm text-muted">{n.excerpt}</p>
          </Link>
        ))}
      </section>
    </>
  );
}
