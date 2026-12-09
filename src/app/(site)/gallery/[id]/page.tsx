import Link from "next/link";
import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { PhotoTile } from "@/components/ui";

export default async function Album({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const album = await db.select().from(schema.albums).where(eq(schema.albums.id, Number(id))).get();
  if (!album) notFound();
  const photos = await db.select().from(schema.photos).where(eq(schema.photos.albumId, album.id)).all();
  return (
    <section className="container-x py-12">
      <Link href="/gallery" className="text-sm text-blue">← Gallery</Link>
      <h1 className="h1 mt-3">{album.title}</h1>
      <p className="text-muted">{date(album.date)} · {album.description}</p>
      <div className="mt-8 grid gap-4 sm:grid-cols-2 md:grid-cols-3">
        {photos.map((p) => (
          <figure key={p.id}>
            {p.url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={p.url} alt={p.caption} className="h-56 w-full rounded-lg object-cover" />
            ) : (
              <PhotoTile className="h-56" color={album.coverColor} />
            )}
            {p.caption && <figcaption className="mt-2 text-sm text-muted">{p.caption}</figcaption>}
          </figure>
        ))}
      </div>
    </section>
  );
}
