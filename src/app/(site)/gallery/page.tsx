import Link from "next/link";
import { desc, eq, sql } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { PageHero, PhotoTile } from "@/components/ui";

export const metadata = { title: "Gallery" };

export default async function Gallery() {
  const albums = await db
    .select({ album: schema.albums, count: sql<number>`count(${schema.photos.id})` })
    .from(schema.albums)
    .leftJoin(schema.photos, eq(schema.photos.albumId, schema.albums.id))
    .groupBy(schema.albums.id)
    .orderBy(desc(schema.albums.date))
    .all();
  return (
    <>
      <PageHero eyebrow="Media" title="Gallery">Moments from our events, awards and trade missions.</PageHero>
      <section className="container-x grid gap-6 py-12 sm:grid-cols-2 md:grid-cols-3">
        {albums.map(({ album, count }) => (
          <Link key={album.id} href={`/gallery/${album.id}`} className="group">
            <PhotoTile className="h-52 transition group-hover:opacity-90" color={album.coverColor} label={`${count} photos`} />
            <h2 className="mt-3 font-semibold text-navy">{album.title}</h2>
            <p className="text-sm text-muted">{date(album.date)}</p>
          </Link>
        ))}
      </section>
    </>
  );
}
