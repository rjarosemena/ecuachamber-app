import { desc, eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { date } from "@/lib/format";
import { adminModeratePost } from "@/app/actions/admin";
import { StatusBadge } from "@/components/ui";

export default async function AdminBoard() {
  const rows = await db.select({ p: schema.boardPosts, company: schema.members.companyName }).from(schema.boardPosts).innerJoin(schema.members, eq(schema.boardPosts.memberId, schema.members.id)).orderBy(desc(schema.boardPosts.createdAt)).all();
  return (
    <div className="space-y-4">
      <h1 className="h2">Needs & offers moderation</h1>
      <div className="card overflow-x-auto p-0">
        <table className="table">
          <thead><tr><th>Post</th><th>Member</th><th>Date</th><th>Status</th><th></th></tr></thead>
          <tbody>{rows.map(({ p, company }) => (
            <tr key={p.id}>
              <td><StatusBadge status={p.type} /> <strong>{p.title}</strong><p className="text-xs text-muted line-clamp-2">{p.body}</p></td>
              <td>{company}</td><td>{date(p.createdAt)}</td><td><StatusBadge status={p.status} /></td>
              <td><form action={adminModeratePost} className="flex gap-1"><input type="hidden" name="id" value={p.id} />
                {p.status !== "hidden" ? <button name="status" value="hidden" className="btn-outline btn-sm">Hide</button> : <button name="status" value="open" className="btn-outline btn-sm">Restore</button>}
              </form></td>
            </tr>))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
