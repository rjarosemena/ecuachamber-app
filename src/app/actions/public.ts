"use server";
import { redirect } from "next/navigation";
import { and, eq, ne, sql } from "drizzle-orm";
import { z } from "zod";
import { db, schema } from "@/lib/db";
import { createSession, destroySession, getCurrentUser, hashPassword, verifyPassword } from "@/lib/auth";
import { upsertContact } from "@/lib/crm";
import { markPaymentPaid, startCheckout, confirmRegistration } from "@/lib/billing";
import { renderEmail, sendEmail } from "@/lib/integrations/email";
import type { FormResult } from "@/components/FormState";
import { site } from "@/lib/site";

const str = (fd: FormData, k: string) => String(fd.get(k) ?? "").trim();
const safeNext = (n: string) => (n.startsWith("/") && !n.startsWith("//") ? n : "/portal");

export async function subscribeNewsletter(fd: FormData) {
  const email = str(fd, "email");
  if (z.email().safeParse(email).success) await upsertContact({ email, tags: ["newsletter"], source: "newsletter", subscribed: true });
  redirect("/?subscribed=1");
}

export async function sendContactMessage(_: FormResult, fd: FormData): Promise<FormResult> {
  const parsed = z
    .object({ name: z.string().min(1), email: z.email(), subject: z.string(), message: z.string().min(5) })
    .safeParse({ name: str(fd, "name"), email: str(fd, "email"), subject: str(fd, "subject"), message: str(fd, "message") });
  if (!parsed.success) return { error: "Please fill in your name, a valid email and a message." };
  await db.insert(schema.contactMessages).values(parsed.data);
  const [firstName, ...rest] = parsed.data.name.split(" ");
  await upsertContact({ email: parsed.data.email, firstName, lastName: rest.join(" "), source: "contact-form", tags: ["inquiry"], subscribed: false });
  return { ok: "Thank you! Our team will get back to you within one business day." };
}

export async function login(_: FormResult, fd: FormData): Promise<FormResult> {
  const email = str(fd, "email").toLowerCase();
  const user = await db.select().from(schema.users).where(eq(schema.users.email, email)).get();
  if (!user || !(await verifyPassword(str(fd, "password"), user.passwordHash))) return { error: "Email or password is incorrect." };
  await createSession(user.id);
  redirect(safeNext(str(fd, "next")));
}

export async function logout() {
  await destroySession();
  redirect("/");
}

const joinSchema = z.object({
  tier: z.string().min(1),
  name: z.string().min(2, "Please enter your full name."),
  email: z.email("Please enter a valid email."),
  password: z.string().min(8, "Password must be at least 8 characters."),
  companyName: z.string(),
  phone: z.string(),
  industry: z.string(),
  city: z.string(),
  website: z.string(),
});

/** Membership signup: creates the account + pending membership, then sends the person to checkout. */
export async function joinChamber(_: FormResult, fd: FormData): Promise<FormResult> {
  const current = await getCurrentUser();
  const raw = Object.fromEntries(["tier", "name", "email", "password", "companyName", "phone", "industry", "city", "website"].map((k) => [k, str(fd, k)]));
  if (current) Object.assign(raw, { name: current.name, email: current.email, password: "already-signed-in" });
  const parsed = joinSchema.safeParse(raw);
  if (!parsed.success) return { error: parsed.error.issues[0].message };
  const d = parsed.data;

  const tier = await db.select().from(schema.tiers).where(and(eq(schema.tiers.slug, d.tier), eq(schema.tiers.active, true))).get();
  if (!tier) return { error: "Please choose a membership tier." };

  let userId = current?.id;
  if (!userId) {
    const exists = await db.select().from(schema.users).where(eq(schema.users.email, d.email.toLowerCase())).get();
    if (exists) return { error: "An account with this email already exists. Please log in first, then choose your tier." };
    const u = await db
      .insert(schema.users)
      .values({ email: d.email.toLowerCase(), name: d.name, passwordHash: await hashPassword(d.password) })
      .returning()
      .get();
    userId = u.id;
    await createSession(u.id);
  }

  let member = await db.select().from(schema.members).where(eq(schema.members.userId, userId)).get();
  if (member?.status === "active") return { error: "You already have an active membership. Manage it from your portal." };
  const profile = { companyName: d.companyName, phone: d.phone, industry: d.industry, city: d.city, website: d.website };
  if (member) {
    await db.update(schema.members).set({ tierId: tier.id, ...Object.fromEntries(Object.entries(profile).filter(([, v]) => v)) }).where(eq(schema.members.id, member.id));
  } else {
    member = await db.insert(schema.members).values({ userId, tierId: tier.id, contactName: d.name, ...profile }).returning().get();
  }
  const [firstName, ...rest] = d.name.split(" ");
  await upsertContact({ email: d.email, firstName, lastName: rest.join(" "), company: d.companyName, phone: d.phone, userId, source: "signup", tags: ["applicant"] });

  const url = await startCheckout({
    userId,
    memberId: member.id,
    email: d.email,
    kind: "membership",
    description: `${tier.name} membership (1 year)`,
    amountCents: tier.priceCents,
    meta: { tierId: tier.id, returnPath: "/portal?welcome=1" },
    returnPath: "/portal?welcome=1",
  });
  redirect(url);
}

export async function registerForEvent(_: FormResult, fd: FormData): Promise<FormResult> {
  const user = await getCurrentUser();
  const ev = await db.select().from(schema.events).where(eq(schema.events.id, Number(fd.get("eventId")))).get();
  if (!ev || !ev.published) return { error: "This event is not available." };
  if (ev.startsAt < new Date()) return { error: "Registration for this event has closed." };
  const isMember = user?.member?.status === "active";
  if (ev.membersOnly && !isMember) return { error: "This event is for active members. Please log in or join the chamber." };

  const parsed = z
    .object({ name: z.string().min(2), email: z.email(), company: z.string(), tickets: z.coerce.number().int().min(1).max(10) })
    .safeParse({ name: str(fd, "name"), email: str(fd, "email"), company: str(fd, "company"), tickets: fd.get("tickets") });
  if (!parsed.success) return { error: "Please enter your name, a valid email and 1 to 10 tickets." };
  const d = parsed.data;

  if (ev.capacity) {
    const taken = await db
      .select({ n: sql<number>`coalesce(sum(${schema.registrations.tickets}),0)` })
      .from(schema.registrations)
      .where(and(eq(schema.registrations.eventId, ev.id), ne(schema.registrations.status, "cancelled")))
      .get();
    if ((taken?.n ?? 0) + d.tickets > ev.capacity) return { error: `Sorry, only ${Math.max(0, ev.capacity - (taken?.n ?? 0))} seats remain.` };
  }

  const unit = isMember ? ev.memberPriceCents : ev.publicPriceCents;
  const amountCents = unit * d.tickets;
  const reg = await db
    .insert(schema.registrations)
    .values({ eventId: ev.id, userId: user?.id ?? null, name: d.name, email: d.email.toLowerCase(), company: d.company, tickets: d.tickets, amountCents })
    .returning()
    .get();
  const [firstName, ...rest] = d.name.split(" ");
  await upsertContact({ email: d.email, firstName, lastName: rest.join(" "), company: d.company, source: "event", tags: [`event:${ev.slug}`], userId: user?.id });

  const back = `/events/${ev.slug}?registered=${reg.id}`;
  if (amountCents === 0) {
    await confirmRegistration(reg.id);
    redirect(back);
  }
  const url = await startCheckout({
    userId: user?.id ?? null,
    memberId: user?.member?.id ?? null,
    email: d.email,
    kind: "event",
    description: `${ev.title} — ${d.tickets} ticket${d.tickets > 1 ? "s" : ""}`,
    amountCents,
    meta: { registrationId: reg.id, returnPath: back },
    returnPath: back,
  });
  redirect(url);
}

/** Test checkout (PAYMENT_PROVIDER=mock only). */
export async function completeMockPayment(fd: FormData) {
  if (process.env.PAYMENT_PROVIDER === "stripe") throw new Error("Mock checkout is disabled");
  const id = Number(fd.get("paymentId"));
  const outcome = str(fd, "outcome");
  const p = await db.select().from(schema.payments).where(eq(schema.payments.id, id)).get();
  if (!p || p.provider !== "mock" || p.status !== "pending") redirect("/");
  const back = String(p.meta.returnPath ?? "/portal");
  if (outcome === "fail") {
    await db.update(schema.payments).set({ status: "failed" }).where(eq(schema.payments.id, id));
    redirect(`${back}${back.includes("?") ? "&" : "?"}failed=1`);
  }
  await markPaymentPaid(id);
  redirect(`${back}${back.includes("?") ? "&" : "?"}paid=${id}`);
}

export async function unsubscribe(fd: FormData) {
  const token = str(fd, "token");
  await db.update(schema.contacts).set({ subscribed: false }).where(eq(schema.contacts.unsubscribeToken, token));
  redirect(`/unsubscribe/${token}?done=1`);
}

export async function requestPasswordHelp(_: FormResult, fd: FormData): Promise<FormResult> {
  const email = str(fd, "email").toLowerCase();
  const user = await db.select().from(schema.users).where(eq(schema.users.email, email)).get();
  if (user)
    await sendEmail({
      to: user.email,
      subject: "Password help",
      html: renderEmail(`Hi ${user.name},\n\nWe received a request to reset your password. Please contact the chamber office at ${site.phone} and we will reset it for you.\n\n(Self-service reset links are planned for the next release.)`),
    });
  return { ok: "If that email has an account, we've sent instructions." };
}
