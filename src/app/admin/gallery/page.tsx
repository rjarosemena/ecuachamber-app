import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { adminAddPhotos, adminDeleteAlbum, adminSaveAlbum } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";

export default async function AdminGallery() {
  const albums = await db.select().from(schema.albums).orderBy(desc(schema.albums.date)).all();
  const photos = await db.select().from(schema.photos).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Gallery</h1>
      <div className="card">
        <h2 className="h3 mb-3">New album</h2>
        <ActionForm action={adminSaveAlbum} className="grid gap-3 sm:grid-cols-4">
          <input name="title" placeholder="Album title" className="input sm:col-span-2" required />
          <input type="date" name="date" className="input" />
          <input type="color" name="coverColor" defaultValue="#0b2a5b" className="input h-10" />
          <input name="description" placeholder="Description" className="input sm:col-span-4" />
          <button className="btn-primary sm:justify-self-start">Create album</button>
        </ActionForm>
      </div>
      {albums.map((a) => {
        const ps = photos.filter((p) => p.albumId === a.id);
        return (
          <details key={a.id} className="card">
            <summary className="cursor-pointer font-semibold text-navy">{a.title} · {date(a.date)} · {ps.length} photos</summary>
            <ul className="mt-3 space-y-1 text-sm">{ps.map((p) => <li key={p.id} className="truncate">{p.url || "(placeholder)"} — {p.caption}</li>)}</ul>
            <ActionForm action={adminAddPhotos} className="mt-3 space-y-2">
              <input type="hidden" name="albumId" value={a.id} />
              <textarea name="photos" rows={3} placeholder={"https://…/photo1.jpg | Caption\nhttps://…/photo2.jpg | Caption"} className="input" />
              <button className="btn-outline btn-sm">Add photos</button>
            </ActionForm>
            <form action={adminDeleteAlbum} className="mt-3"><input type="hidden" name="id" value={a.id} /><button className="text-xs text-red underline">Delete album</button></form>
          </details>
        );
      })}
      <p className="text-xs text-muted">Direct photo uploads will connect to file storage (e.g. Vercel Blob or S3) when hosting is set up. For now, paste image URLs.</p>
    </div>
  );
}
