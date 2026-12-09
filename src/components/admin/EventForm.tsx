import { adminSaveEvent } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";
import type { Event } from "@/lib/db/schema";

// datetime-local wants local time "YYYY-MM-DDTHH:mm" (server and admin in Eastern time in production)
const dl = (x: Date | null | undefined) => (x ? new Date(x.getTime() - x.getTimezoneOffset() * 6e4).toISOString().slice(0, 16) : "");

export function EventForm({ e }: { e?: Event }) {
  return (
    <ActionForm action={adminSaveEvent} className="grid gap-3 sm:grid-cols-4">
      <input type="hidden" name="id" value={e?.id ?? ""} />
      <label className="label sm:col-span-3">Title<input name="title" defaultValue={e?.title} required className="input mt-1" /></label>
      <label className="label">URL slug<input name="slug" defaultValue={e?.slug} placeholder="auto" className="input mt-1" /></label>
      <label className="label">Starts<input type="datetime-local" name="startsAt" defaultValue={dl(e?.startsAt)} required className="input mt-1" /></label>
      <label className="label">Ends<input type="datetime-local" name="endsAt" defaultValue={dl(e?.endsAt)} className="input mt-1" /></label>
      <label className="label sm:col-span-2">Location<input name="location" defaultValue={e?.location} className="input mt-1" /></label>
      <label className="label">Member price (USD)<input name="memberPrice" defaultValue={e ? e.memberPriceCents / 100 : 0} className="input mt-1" /></label>
      <label className="label">Public price (USD)<input name="publicPrice" defaultValue={e ? e.publicPriceCents / 100 : 0} className="input mt-1" /></label>
      <label className="label">Capacity<input name="capacity" type="number" defaultValue={e?.capacity ?? ""} placeholder="unlimited" className="input mt-1" /></label>
      <div className="flex flex-col justify-end gap-1 text-sm">
        <label className="flex items-center gap-2"><input type="checkbox" name="membersOnly" defaultChecked={e?.membersOnly} /> Members only</label>
        <label className="flex items-center gap-2"><input type="checkbox" name="published" defaultChecked={e?.published ?? true} /> Published</label>
      </div>
      <label className="label sm:col-span-4">Summary<input name="summary" defaultValue={e?.summary} className="input mt-1" /></label>
      <label className="label sm:col-span-4">Description<textarea name="description" defaultValue={e?.description} rows={6} className="input mt-1" /></label>
      <button className="btn-primary sm:col-span-4 sm:justify-self-start">{e ? "Save event" : "Create event"}</button>
    </ActionForm>
  );
}
