"use server";
import { redirect } from "next/navigation";
import { revalidatePath } from "next/cache";
import { eq } from "drizzle-orm";
import { z } from "zod";
import { db, schema } from "@/lib/db";
import type { SegmentRules } from "@/lib/db/schema";
import { hashPassword, requireAdmin, requireStaff } from "@/lib/auth";
import { extendMembership, markPaymentPaid, runRenewalJob } from "@/lib/billing";
import { sendCampaign, upsertContact } from "@/lib/crm";
import { slugify } from "@/lib/format";
import type { FormResult } from "@/components/FormState";

const str = (fd: FormData, k: string) => String(fd.get(k) ?? "").trim();
const num = (fd: FormData, k: string) => Number(fd.get(k) ?? 0);
const cents = (fd: FormData, k: string) => Math.round(parseFloat(str(fd, k) || "0") * 100);
const bool = (fd: FormData, k: string) => fd.get(k) === "on";
const dateField = (fd: FormData, k: string) => (str(fd, k) ? new Date(str(fd, k)) : null);
const lines = (s: string) => s.split("\n").map((l) => l.trim()).filter(Boolean);
const tagList = (s: string) => s.split(",").map((t) => t.trim().toLowerCase()).filter(Boolean);

// ---------- Members ----------
export async function adminCreateMember(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const email = str(fd, "email").toLowerCase();
  const name = str(fd, "name");
  if (!z.email().safeParse(email).success || name.length < 2) return { error: "Name and a valid email are required." };
  if (await db.select().from(schema.users).where(eq(schema.users.email, email)).get()) return { error: "A user with that email already exists." };
  const tempPassword = str(fd, "password") || Math.random().toString(36).slice(2, 10) + "A1";
  const user = await db.insert(schema.users).values({ email, name, passwordHash: await hashPassword(tempPassword) }).returning().get();
  const member = await db
    .insert(schema.members)
    .values({ userId: user.id, tierId: num(fd, "tierId"), contactName: name, companyName: str(fd, "companyName"), phone: str(fd, "phone"), industry: str(fd, "industry"), city: str(fd, "city") })
    .returning()
    .get();
  if (bool(fd, "activate")) await extendMembership(member.id);
  await upsertContact({ email, firstName: name.split(" ")[0], lastName: name.split(" ").slice(1).join(" "), company: str(fd, "companyName"), userId: user.id, source: "manual", tags: ["member"] });
  revalidatePath("/admin/members");
  return { ok: `Created ${name}. Temporary password: ${tempPassword}` };
}

export async function adminUpdateMember(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const id = num(fd, "id");
  const status = str(fd, "status") as "pending" | "active" | "expired" | "cancelled";
  await db
    .update(schema.members)
    .set({
      tierId: num(fd, "tierId"),
      status,
      companyName: str(fd, "companyName"),
      contactName: str(fd, "contactName"),
      phone: str(fd, "phone"),
      website: str(fd, "website"),
      industry: str(fd, "industry"),
      city: str(fd, "city"),
      bio: str(fd, "bio"),
      notes: str(fd, "notes"),
      showInDirectory: bool(fd, "showInDirectory"),
      autoRenew: bool(fd, "autoRenew"),
      expiresAt: dateField(fd, "expiresAt"),
      joinedAt: dateField(fd, "joinedAt"),
    })
    .where(eq(schema.members.id, id));
  revalidatePath(`/admin/members/${id}`);
  return { ok: "Member saved." };
}

/** Record an offline payment (check, cash, Zelle, wire) and fulfil it like an online one. */
export async function adminRecordPayment(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const memberId = num(fd, "memberId");
  const m = await db.select().from(schema.members).where(eq(schema.members.id, memberId)).get();
  if (!m) return { error: "Member not found." };
  const tier = await db.select().from(schema.tiers).where(eq(schema.tiers.id, num(fd, "tierId") || m.tierId)).get();
  const amount = cents(fd, "amount") || tier?.priceCents || 0;
  const kind = str(fd, "kind") === "other" ? "other" : m.joinedAt ? "renewal" : "membership";
  const p = await db
    .insert(schema.payments)
    .values({
      userId: m.userId, memberId, kind, amountCents: amount, provider: "manual", method: str(fd, "method") || "check",
      description: str(fd, "description") || `${tier?.name} membership ${kind === "renewal" ? "renewal" : ""} (1 year)`.replace("  ", " "),
      meta: kind === "other" ? {} : { tierId: tier?.id },
    })
    .returning()
    .get();
  await markPaymentPaid(p.id, str(fd, "method") || "check");
  revalidatePath(`/admin/members/${memberId}`);
  return { ok: `Recorded ${(amount / 100).toFixed(2)} payment.${kind !== "other" ? " Membership extended one year." : ""}` };
}

export async function adminSetPaymentStatus(fd: FormData) {
  await requireStaff();
  const id = num(fd, "id");
  const status = str(fd, "status");
  if (status === "paid") await markPaymentPaid(id, "manual");
  else if (status === "refunded" || status === "failed") await db.update(schema.payments).set({ status }).where(eq(schema.payments.id, id));
  revalidatePath("/admin/payments");
}

export async function adminRunRenewals(): Promise<FormResult> {
  await requireStaff();
  const r = await runRenewalJob();
  revalidatePath("/admin/renewals");
  return { ok: `Renewal run complete: ${r.reminded} reminder(s) sent, ${r.expired} membership(s) marked expired.` };
}

export async function adminSetRole(fd: FormData) {
  const me = await requireAdmin();
  const id = num(fd, "userId");
  if (id === me.id) return;
  const role = str(fd, "role") as "member" | "staff" | "admin";
  await db.update(schema.users).set({ role }).where(eq(schema.users.id, id));
  revalidatePath("/admin/staff");
}

// ---------- Tiers ----------
export async function adminSaveTier(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireAdmin();
  const id = num(fd, "id");
  const values = {
    name: str(fd, "name"),
    slug: slugify(str(fd, "slug") || str(fd, "name")),
    tagline: str(fd, "tagline"),
    description: str(fd, "description"),
    priceCents: cents(fd, "price"),
    features: lines(str(fd, "features")),
    level: num(fd, "level") || 1,
    featured: bool(fd, "featured"),
    active: bool(fd, "active"),
  };
  if (!values.name) return { error: "Name is required." };
  if (id) await db.update(schema.tiers).set(values).where(eq(schema.tiers.id, id));
  else await db.insert(schema.tiers).values(values);
  revalidatePath("/admin/tiers");
  return { ok: `Saved ${values.name}.` };
}

// ---------- Events ----------
export async function adminSaveEvent(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const id = num(fd, "id");
  const title = str(fd, "title");
  const startsAt = dateField(fd, "startsAt");
  if (!title || !startsAt) return { error: "Title and start date/time are required." };
  const values = {
    title,
    slug: slugify(str(fd, "slug") || title),
    summary: str(fd, "summary"),
    description: str(fd, "description"),
    location: str(fd, "location"),
    startsAt,
    endsAt: dateField(fd, "endsAt"),
    capacity: num(fd, "capacity") || null,
    memberPriceCents: cents(fd, "memberPrice"),
    publicPriceCents: cents(fd, "publicPrice"),
    membersOnly: bool(fd, "membersOnly"),
    published: bool(fd, "published"),
  };
  if (id) {
    await db.update(schema.events).set(values).where(eq(schema.events.id, id));
    revalidatePath(`/admin/events/${id}`);
    return { ok: "Event saved." };
  }
  const ev = await db.insert(schema.events).values(values).returning().get();
  redirect(`/admin/events/${ev.id}`);
}

export async function adminToggleCheckIn(fd: FormData) {
  await requireStaff();
  const r = await db.select().from(schema.registrations).where(eq(schema.registrations.id, num(fd, "id"))).get();
  if (r) await db.update(schema.registrations).set({ checkedIn: !r.checkedIn }).where(eq(schema.registrations.id, r.id));
  revalidatePath(`/admin/events/${r?.eventId}`);
}

export async function adminSetRegistrationStatus(fd: FormData) {
  await requireStaff();
  const r = await db
    .update(schema.registrations)
    .set({ status: str(fd, "status") as "pending" | "confirmed" | "cancelled" })
    .where(eq(schema.registrations.id, num(fd, "id")))
    .returning()
    .get();
  revalidatePath(`/admin/events/${r?.eventId}`);
}

// ---------- Content ----------
export async function adminSaveNews(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const id = num(fd, "id");
  const title = str(fd, "title");
  if (!title || !str(fd, "body")) return { error: "Title and body are required." };
  const values = { title, slug: slugify(str(fd, "slug") || title), excerpt: str(fd, "excerpt"), body: str(fd, "body"), published: bool(fd, "published"), publishedAt: dateField(fd, "publishedAt") ?? new Date() };
  if (id) await db.update(schema.news).set(values).where(eq(schema.news.id, id));
  else await db.insert(schema.news).values(values);
  revalidatePath("/admin/news");
  if (!id) redirect("/admin/news");
  return { ok: "Article saved." };
}

export async function adminDeleteNews(fd: FormData) {
  await requireStaff();
  await db.delete(schema.news).where(eq(schema.news.id, num(fd, "id")));
  redirect("/admin/news");
}

export async function adminSaveAlbum(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const title = str(fd, "title");
  if (!title) return { error: "Title is required." };
  await db.insert(schema.albums).values({ title, description: str(fd, "description"), date: dateField(fd, "date") ?? new Date(), coverColor: str(fd, "coverColor") || "#0b2a5b" });
  revalidatePath("/admin/gallery");
  return { ok: "Album created." };
}

export async function adminAddPhotos(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const albumId = num(fd, "albumId");
  // one per line: URL | caption   (file uploads will plug into object storage, e.g. S3 / Vercel Blob)
  const rows = lines(str(fd, "photos")).map((l) => {
    const [url, ...cap] = l.split("|");
    return { albumId, url: url.trim(), caption: cap.join("|").trim() };
  });
  if (!rows.length) return { error: "Add at least one line: image URL | caption" };
  await db.insert(schema.photos).values(rows);
  revalidatePath("/admin/gallery");
  return { ok: `Added ${rows.length} photo(s).` };
}

export async function adminDeleteAlbum(fd: FormData) {
  await requireStaff();
  await db.delete(schema.albums).where(eq(schema.albums.id, num(fd, "id")));
  revalidatePath("/admin/gallery");
}

// ---------- Benefits & vendor apps ----------
export async function adminSaveBenefit(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const id = num(fd, "id");
  const values = { title: str(fd, "title"), partner: str(fd, "partner"), category: str(fd, "category") || "General", description: str(fd, "description"), code: str(fd, "code"), url: str(fd, "url"), minLevel: num(fd, "minLevel") || 1, active: bool(fd, "active") };
  if (!values.title) return { error: "Title is required." };
  if (id) await db.update(schema.benefits).set(values).where(eq(schema.benefits.id, id));
  else await db.insert(schema.benefits).values(values);
  revalidatePath("/admin/benefits");
  return { ok: "Benefit saved." };
}

export async function adminSaveApp(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const id = num(fd, "id");
  const values = { name: str(fd, "name"), vendor: str(fd, "vendor"), description: str(fd, "description"), url: str(fd, "url"), accessType: (str(fd, "accessType") === "token" ? "token" : "link") as "link" | "token", minLevel: num(fd, "minLevel") || 1, active: bool(fd, "active") };
  if (!values.name || !/^https?:\/\//.test(values.url)) return { error: "Name and a full https:// URL are required." };
  if (id) await db.update(schema.vendorApps).set(values).where(eq(schema.vendorApps.id, id));
  else await db.insert(schema.vendorApps).values(values);
  revalidatePath("/admin/apps");
  return { ok: "App saved." };
}

export async function adminModeratePost(fd: FormData) {
  await requireStaff();
  await db.update(schema.boardPosts).set({ status: str(fd, "status") as "open" | "closed" | "hidden" }).where(eq(schema.boardPosts.id, num(fd, "id")));
  revalidatePath("/admin/board");
}

export async function adminMarkMessage(fd: FormData) {
  await requireStaff();
  await db.update(schema.contactMessages).set({ handled: fd.get("handled") === "1" }).where(eq(schema.contactMessages.id, num(fd, "id")));
  revalidatePath("/admin/messages");
}

// ---------- CRM ----------
export async function adminSaveContact(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const email = str(fd, "email");
  if (!z.email().safeParse(email).success) return { error: "Valid email required." };
  const id = num(fd, "id");
  if (id) {
    await db
      .update(schema.contacts)
      .set({ firstName: str(fd, "firstName"), lastName: str(fd, "lastName"), company: str(fd, "company"), phone: str(fd, "phone"), tags: tagList(str(fd, "tags")), subscribed: bool(fd, "subscribed") })
      .where(eq(schema.contacts.id, id));
  } else {
    await upsertContact({ email, firstName: str(fd, "firstName"), lastName: str(fd, "lastName"), company: str(fd, "company"), phone: str(fd, "phone"), tags: tagList(str(fd, "tags")), source: "manual" });
  }
  revalidatePath("/admin/crm");
  return { ok: "Contact saved." };
}

/** CSV import: email,first_name,last_name,company,phone,tags(separated by ;) — header row optional. */
export async function adminImportContacts(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const file = fd.get("file");
  let text = str(fd, "csv");
  if (file instanceof File && file.size) text = await file.text();
  const extraTags = tagList(str(fd, "tags"));
  let n = 0;
  for (const line of lines(text)) {
    const cols = line.split(",").map((c) => c.trim().replace(/^"|"$/g, ""));
    if (!z.email().safeParse(cols[0]).success) continue;
    await upsertContact({ email: cols[0], firstName: cols[1], lastName: cols[2], company: cols[3], phone: cols[4], tags: [...tagList((cols[5] ?? "").replaceAll(";", ",")), ...extraTags], source: "import" });
    n++;
  }
  revalidatePath("/admin/crm");
  return n ? { ok: `Imported ${n} contact(s).` } : { error: "No valid rows found. First column must be an email." };
}

function rulesFromForm(fd: FormData): SegmentRules {
  return {
    tags: tagList(str(fd, "tags")),
    memberStatus: fd.getAll("memberStatus").map(String) as SegmentRules["memberStatus"],
    tierIds: fd.getAll("tierIds").map(Number),
    sources: fd.getAll("sources").map(String),
  };
}

export async function adminSaveSegment(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const name = str(fd, "name");
  if (!name) return { error: "Name is required." };
  const id = num(fd, "id");
  const values = { name, description: str(fd, "description"), rules: rulesFromForm(fd) };
  if (id) await db.update(schema.segments).set(values).where(eq(schema.segments.id, id));
  else await db.insert(schema.segments).values(values);
  revalidatePath("/admin/crm/segments");
  return { ok: "Segment saved." };
}

export async function adminSaveCampaign(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  const id = num(fd, "id");
  const values = { name: str(fd, "name"), subject: str(fd, "subject"), body: str(fd, "body"), segmentId: num(fd, "segmentId") || null };
  if (!values.name || !values.subject || !values.body) return { error: "Name, subject and body are required." };
  if (id) {
    await db.update(schema.campaigns).set(values).where(eq(schema.campaigns.id, id));
    revalidatePath(`/admin/crm/campaigns/${id}`);
    return { ok: "Draft saved." };
  }
  const c = await db.insert(schema.campaigns).values(values).returning().get();
  redirect(`/admin/crm/campaigns/${c.id}`);
}

export async function adminSendCampaign(_: FormResult, fd: FormData): Promise<FormResult> {
  await requireStaff();
  try {
    const n = await sendCampaign(num(fd, "id"));
    revalidatePath(`/admin/crm/campaigns/${num(fd, "id")}`);
    return { ok: `Campaign sent to ${n} recipient(s).` };
  } catch (e) {
    return { error: (e as Error).message };
  }
}
