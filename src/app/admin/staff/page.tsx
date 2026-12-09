import { asc } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { getCurrentUser } from "@/lib/auth";
import { adminSetRole } from "@/app/actions/admin";

export default async function Staff({ searchParams }: { searchParams: Promise<{ q?: string }> }) {
  const me = await getCurrentUser();
  const { q = "" } = await searchParams;
  const users = await db.select().from(schema.users).orderBy(asc(schema.users.name)).all();
  const list = users.filter((u) => (q ? `${u.name} ${u.email}`.toLowerCase().includes(q.toLowerCase()) : u.role !== "member"));
  return (
    <div className="space-y-4">
      <h1 className="h2">Staff & roles</h1>
      <p className="text-sm text-muted"><strong>Staff</strong> can manage members, events, content and the CRM. <strong>Admins</strong> can also edit tiers and roles. Search to promote any user.</p>
      <form className="flex gap-2"><input name="q" defaultValue={q} placeholder="Search users" className="input max-w-xs" /><button className="btn-primary">Search</button></form>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th></tr></thead>
          <tbody>{list.map((u) => (
            <tr key={u.id}><td>{u.name}</td><td>{u.email}</td>
              <td>{me?.role === "admin" && me.id !== u.id ? (
                <form action={adminSetRole} className="flex gap-1"><input type="hidden" name="userId" value={u.id} />
                  <select name="role" defaultValue={u.role} className="input py-1">{["member", "staff", "admin"].map((r) => <option key={r}>{r}</option>)}</select>
                  <button className="btn-outline btn-sm">Save</button></form>) : u.role}</td></tr>))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
