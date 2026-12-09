import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { getCurrentUser, isStaff } from "@/lib/auth";

const csv = (rows: (string | number | boolean | null | undefined)[][]) =>
  rows.map((r) => r.map((v) => `"${String(v ?? "").replaceAll('"', '""')}"`).join(",")).join("\n");

/** CSV exports for staff: ?members=1 | ?event=<id> | contacts (optionally ?tag=) */
export async function GET(req: Request) {
  const u = await getCurrentUser();
  if (!isStaff(u)) return new NextResponse("Forbidden", { status: 403 });
  const url = new URL(req.url);
  let body: string;
  let name: string;
  if (url.searchParams.get("members")) {
    const rows = await db.select({ m: schema.members, u: schema.users, t: schema.tiers.name }).from(schema.members).innerJoin(schema.users, eq(schema.members.userId, schema.users.id)).innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id)).all();
    body = csv([["company", "contact", "email", "phone", "tier", "status", "joined", "expires", "industry", "city"], ...rows.map(({ m, u, t }) => [m.companyName, m.contactName, u.email, m.phone, t, m.status, m.joinedAt?.toISOString().slice(0, 10), m.expiresAt?.toISOString().slice(0, 10), m.industry, m.city])]);
    name = "members.csv";
  } else if (url.searchParams.get("event")) {
    const rows = await db.select().from(schema.registrations).where(eq(schema.registrations.eventId, Number(url.searchParams.get("event")))).all();
    body = csv([["name", "email", "company", "tickets", "amount", "status", "checked_in"], ...rows.map((r) => [r.name, r.email, r.company, r.tickets, (r.amountCents / 100).toFixed(2), r.status, r.checkedIn])]);
    name = "attendees.csv";
  } else {
    const tag = url.searchParams.get("tag");
    const rows = (await db.select().from(schema.contacts).all()).filter((c) => !tag || c.tags.includes(tag));
    body = csv([["email", "first_name", "last_name", "company", "phone", "tags", "source", "subscribed"], ...rows.map((c) => [c.email, c.firstName, c.lastName, c.company, c.phone, c.tags.join(";"), c.source, c.subscribed])]);
    name = "contacts.csv";
  }
  return new NextResponse(body, { headers: { "Content-Type": "text/csv; charset=utf-8", "Content-Disposition": `attachment; filename="${name}"` } });
}
