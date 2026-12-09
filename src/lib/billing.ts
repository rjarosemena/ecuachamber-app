import "server-only";
import { and, eq, lte, gt, inArray } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { paymentProvider } from "@/lib/integrations/payments";
import { renderEmail, sendEmail } from "@/lib/integrations/email";
import { money, date } from "@/lib/format";
import { site } from "@/lib/site";
import { upsertContact } from "@/lib/crm";

const YEAR_MS = 365 * 864e5;

/** Creates a pending payment and returns the URL to send the payer to. */
export async function startCheckout(input: {
  userId: number | null;
  memberId?: number | null;
  email: string;
  kind: "membership" | "renewal" | "event";
  description: string;
  amountCents: number;
  meta: Record<string, unknown>;
  returnPath: string;
}) {
  const p = paymentProvider();
  const payment = await db
    .insert(schema.payments)
    .values({
      userId: input.userId,
      memberId: input.memberId ?? null,
      kind: input.kind,
      description: input.description,
      amountCents: input.amountCents,
      provider: p.name,
      meta: input.meta,
    })
    .returning()
    .get();
  const { redirectUrl, providerRef } = await p.createCheckout({
    paymentId: payment.id,
    amountCents: input.amountCents,
    description: input.description,
    customerEmail: input.email,
    successUrl: `${site.url}${input.returnPath}${input.returnPath.includes("?") ? "&" : "?"}paid=${payment.id}`,
    cancelUrl: `${site.url}${input.returnPath}`,
  });
  await db.update(schema.payments).set({ providerRef }).where(eq(schema.payments.id, payment.id));
  return redirectUrl;
}

/** Single fulfilment path for every payment (mock checkout, Stripe webhook, or staff recording a check). */
export async function markPaymentPaid(paymentId: number, method?: string) {
  const payment = await db.select().from(schema.payments).where(eq(schema.payments.id, paymentId)).get();
  if (!payment || payment.status === "paid") return payment;
  await db
    .update(schema.payments)
    .set({ status: "paid", paidAt: new Date(), ...(method ? { method } : {}) })
    .where(eq(schema.payments.id, paymentId));

  if ((payment.kind === "membership" || payment.kind === "renewal") && payment.memberId) {
    await extendMembership(payment.memberId, Number(payment.meta.tierId) || undefined);
  }
  if (payment.kind === "event" && payment.meta.registrationId) {
    await confirmRegistration(Number(payment.meta.registrationId));
  }
  if (payment.userId) {
    const user = await db.select().from(schema.users).where(eq(schema.users.id, payment.userId)).get();
    if (user)
      await sendEmail({
        to: user.email,
        subject: `Receipt: ${payment.description}`,
        html: renderEmail(
          `Hi ${user.name},\n\nThank you! We received your payment of **${money(payment.amountCents)}** for ${payment.description}.\n\nReceipt #${payment.id} · ${date(new Date())}`,
        ),
      });
  }
  return payment;
}

/** Activates or extends a membership by one year from the later of today or the current expiry. */
export async function extendMembership(memberId: number, tierId?: number) {
  const m = await db.select().from(schema.members).where(eq(schema.members.id, memberId)).get();
  if (!m) return;
  const now = Date.now();
  const base = m.expiresAt && m.expiresAt.getTime() > now && m.status === "active" ? m.expiresAt.getTime() : now;
  await db
    .update(schema.members)
    .set({
      status: "active",
      tierId: tierId ?? m.tierId,
      joinedAt: m.joinedAt ?? new Date(),
      expiresAt: new Date(base + YEAR_MS),
      lastReminderDays: null,
    })
    .where(eq(schema.members.id, memberId));
  const user = await db.select().from(schema.users).where(eq(schema.users.id, m.userId)).get();
  if (user) await upsertContact({ email: user.email, userId: user.id, tags: ["member"], source: "signup" });
}

export async function confirmRegistration(registrationId: number) {
  const reg = await db
    .update(schema.registrations)
    .set({ status: "confirmed" })
    .where(eq(schema.registrations.id, registrationId))
    .returning()
    .get();
  if (!reg) return;
  const ev = await db.select().from(schema.events).where(eq(schema.events.id, reg.eventId)).get();
  if (ev)
    await sendEmail({
      to: reg.email,
      subject: `You're registered: ${ev.title}`,
      html: renderEmail(
        `Hi ${reg.name},\n\nYou're confirmed for **${ev.title}** (${reg.tickets} ticket${reg.tickets > 1 ? "s" : ""}).\n\nWhen: ${ev.startsAt.toLocaleString("en-US", { timeZone: "America/New_York" })}\nWhere: ${ev.location}\n\nSee you there!`,
      ),
    });
}

/**
 * Daily renewal job: sends reminders 30 and 7 days before expiry, and marks
 * lapsed memberships as expired. Run from a scheduler via GET /api/cron/renewals
 * (Authorization: Bearer CRON_SECRET) or from Admin -> Renewals.
 */
export async function runRenewalJob() {
  const now = new Date();
  const result = { reminded: 0, expired: 0 };

  const lapsed = await db
    .select({ member: schema.members, user: schema.users })
    .from(schema.members)
    .innerJoin(schema.users, eq(schema.members.userId, schema.users.id))
    .where(and(eq(schema.members.status, "active"), lte(schema.members.expiresAt, now)))
    .all();
  for (const { member, user } of lapsed) {
    await db.update(schema.members).set({ status: "expired", lastReminderDays: 0 }).where(eq(schema.members.id, member.id));
    await sendEmail({
      to: user.email,
      subject: "Your chamber membership has expired",
      html: renderEmail(
        `Hi ${user.name},\n\nYour membership expired on ${date(member.expiresAt)}. Renew any time to restore access to member benefits, the directory and vendor apps:\n\n${site.url}/portal/billing`,
      ),
    });
    result.expired++;
  }

  for (const days of [30, 7]) {
    const horizon = new Date(now.getTime() + days * 864e5);
    const due = await db
      .select({ member: schema.members, user: schema.users })
      .from(schema.members)
      .innerJoin(schema.users, eq(schema.members.userId, schema.users.id))
      .where(and(eq(schema.members.status, "active"), lte(schema.members.expiresAt, horizon), gt(schema.members.expiresAt, now)))
      .all();
    for (const { member, user } of due) {
      if (member.lastReminderDays !== null && member.lastReminderDays <= days) continue;
      await sendEmail({
        to: user.email,
        subject: `Your membership renews on ${date(member.expiresAt)}`,
        html: renderEmail(
          `Hi ${user.name},\n\nYour chamber membership expires on **${date(member.expiresAt)}**. Renew now to keep your benefits without interruption:\n\n${site.url}/portal/billing`,
        ),
      });
      await db.update(schema.members).set({ lastReminderDays: days }).where(eq(schema.members.id, member.id));
      result.reminded++;
    }
  }
  return result;
}

export async function memberIdsByStatus(statuses: ("active" | "expired" | "pending" | "cancelled")[]) {
  return db.select({ id: schema.members.id }).from(schema.members).where(inArray(schema.members.status, statuses)).all();
}
