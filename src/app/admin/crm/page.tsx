import { desc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { allTags } from "@/lib/crm";
import { adminImportContacts, adminSaveContact } from "@/app/actions/admin";
import { ActionForm } from "@/components/FormState";

export default async function Contacts({ searchParams }: { searchParams: Promise<{ q?: string; tag?: string; sub?: string; edit?: string }> }) {
  const { q = "", tag = "", sub = "", edit } = await searchParams;
  const [all, tags] = await Promise.all([db.select().from(schema.contacts).orderBy(desc(schema.contacts.createdAt)).all(), allTags()]);
  const n = q.toLowerCase();
  const list = all.filter((c) => (!tag || c.tags.includes(tag)) && (!sub || String(c.subscribed) === sub) && (!n || [c.email, c.firstName, c.lastName, c.company].join(" ").toLowerCase().includes(n)));
  const editing = all.find((c) => String(c.id) === edit);
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="h2">Contacts <span className="text-base font-normal text-muted">({all.length})</span></h1>
        <a href={`/admin/crm/export?tag=${encodeURIComponent(tag)}`} className="btn-outline btn-sm">Export CSV</a>
      </div>
      <p className="text-sm text-muted">Contacts are added automatically from signups, event registrations, the newsletter form and the contact form, and you can add or import them here.</p>
      <form className="flex flex-wrap gap-2">
        <input name="q" defaultValue={q} placeholder="Search" className="input max-w-xs" />
        <select name="tag" defaultValue={tag} className="input max-w-[200px]"><option value="">All tags</option>{tags.map((t) => <option key={t}>{t}</option>)}</select>
        <select name="sub" defaultValue={sub} className="input max-w-[180px]"><option value="">Any subscription</option><option value="true">Subscribed</option><option value="false">Unsubscribed</option></select>
        <button className="btn-primary">Filter</button>
      </form>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>Contact</th><th>Company</th><th>Tags</th><th>Source</th><th>Subscribed</th><th>Added</th></tr></thead>
          <tbody>{list.slice(0, 500).map((c) => (
            <tr key={c.id}>
              <td><a href={`?edit=${c.id}`} className="text-blue">{c.email}</a><p className="text-xs text-muted">{c.firstName} {c.lastName}</p></td>
              <td>{c.company}</td><td><div className="flex flex-wrap gap-1">{c.tags.map((t) => <span key={t} className="badge bg-paper text-muted">{t}</span>)}</div></td>
              <td>{c.source}</td><td>{c.subscribed ? "Yes" : "No"}</td><td>{date(c.createdAt)}</td>
            </tr>))}
          </tbody>
        </table>
      </div>
      <div className="grid gap-4 lg:grid-cols-2">
        <div className="card">
          <h2 className="h3 mb-3">{editing ? `Edit ${editing.email}` : "Add contact"}</h2>
          <ActionForm action={adminSaveContact} className="grid gap-3 sm:grid-cols-2" key={editing?.id ?? "new"}>
            <input type="hidden" name="id" value={editing?.id ?? ""} />
            <input name="email" type="email" defaultValue={editing?.email} readOnly={!!editing} placeholder="Email" className="input sm:col-span-2" required />
            <input name="firstName" defaultValue={editing?.firstName} placeholder="First name" className="input" />
            <input name="lastName" defaultValue={editing?.lastName} placeholder="Last name" className="input" />
            <input name="company" defaultValue={editing?.company} placeholder="Company" className="input" />
            <input name="phone" defaultValue={editing?.phone} placeholder="Phone" className="input" />
            <input name="tags" defaultValue={editing?.tags.join(", ")} placeholder="Tags, comma separated" className="input sm:col-span-2" />
            <label className="flex items-center gap-2 text-sm"><input type="checkbox" name="subscribed" defaultChecked={editing?.subscribed ?? true} /> Subscribed to mailings</label>
            <button className="btn-primary sm:justify-self-end">Save contact</button>
          </ActionForm>
        </div>
        <div className="card">
          <h2 className="h3 mb-1">Import CSV</h2>
          <p className="mb-3 text-xs text-muted">Columns: email, first_name, last_name, company, phone, tags (separate tags with ;). Existing emails are updated, not duplicated.</p>
          <ActionForm action={adminImportContacts} className="space-y-3">
            <input type="file" name="file" accept=".csv,text/csv" className="text-sm" />
            <textarea name="csv" rows={4} placeholder={"…or paste rows:\nana@example.com,Ana,Pérez,Andes Imports,305-555-0100,importer;miami"} className="input" />
            <input name="tags" placeholder="Add these tags to every imported contact (optional)" className="input" />
            <button className="btn-outline">Import</button>
          </ActionForm>
        </div>
      </div>
    </div>
  );
}
