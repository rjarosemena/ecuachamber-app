import "server-only";
import crypto from "node:crypto";
import { and, eq, inArray } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import type { SegmentRules } from "@/lib/db/schema";
import { renderEmail, sendEmail } from "@/lib/integrations/email";
import { site } from "@/lib/site";

/** Creates or updates a CRM contact by email, merging tags. */
export async function upsertContact(input: {
  email: string;
  firstName?: string;
  lastName?: string;
  company?: string;
  phone?: string;
  tags?: string[];
  source?: string;
  userId?: number | null;
  subscribed?: boolean;
}) {
  const email = input.email.trim().toLowerCase();
  const existing = await db.select().from(schema.contacts).where(eq(schema.contacts.email, email)).get();
  if (existing) {
    const tags = Array.from(new Set([...(existing.tags ?? []), ...(input.tags ?? [])]));
    await db
      .update(schema.contacts)
      .set({
        firstName: input.firstName || existing.firstName,
        lastName: input.lastName || existing.lastName,
        company: input.company || existing.company,
        phone: input.phone || existing.phone,
        userId: input.userId ?? existing.userId,
        subscribed: input.subscribed ?? existing.subscribed,
        tags,
      })
      .where(eq(schema.contacts.id, existing.id));
    return existing.id;
  }
  const row = await db
    .insert(schema.contacts)
    .values({
      email,
      firstName: input.firstName ?? "",
      lastName: input.lastName ?? "",
      company: input.company ?? "",
      phone: input.phone ?? "",
      tags: input.tags ?? [],
      source: input.source ?? "manual",
      userId: input.userId ?? null,
      subscribed: input.subscribed ?? true,
      unsubscribeToken: crypto.randomBytes(16).toString("hex"),
    })
    .returning({ id: schema.contacts.id })
    .get();
  return row.id;
}

/** Returns the subscribed contacts matching a segment's rules (all subscribed contacts if no rules). */
export async function resolveSegment(rules: SegmentRules | null) {
  const rows = await db
    .select({ contact: schema.contacts, member: schema.members })
    .from(schema.contacts)
    .leftJoin(schema.members, eq(schema.members.userId, schema.contacts.userId))
    .where(eq(schema.contacts.subscribed, true))
    .all();
  if (!rules) return rows.map((r) => r.contact);
  return rows
    .filter(({ contact, member }) => {
      if (rules.tags?.length && !rules.tags.some((t) => contact.tags.includes(t))) return false;
      if (rules.sources?.length && !rules.sources.includes(contact.source)) return false;
      if (rules.memberStatus?.length) {
        const status = member?.status ?? "non-member";
        if (!rules.memberStatus.includes(status)) return false;
      }
      if (rules.tierIds?.length && (!member || !rules.tierIds.includes(member.tierId))) return false;
      return true;
    })
    .map((r) => r.contact);
}

export async function sendCampaign(campaignId: number) {
  const campaign = await db.select().from(schema.campaigns).where(eq(schema.campaigns.id, campaignId)).get();
  if (!campaign || campaign.status === "sent") throw new Error("Campaign not found or already sent");
  const segment = campaign.segmentId
    ? await db.select().from(schema.segments).where(eq(schema.segments.id, campaign.segmentId)).get()
    : null;
  const recipients = await resolveSegment(segment?.rules ?? null);
  let sent = 0;
  for (const c of recipients) {
    const personal = campaign.body.replaceAll("{{firstName}}", c.firstName || "friend").replaceAll("{{company}}", c.company);
    const html = renderEmail(personal, { unsubscribeUrl: `${site.url}/unsubscribe/${c.unsubscribeToken}` });
    const res = await sendEmail({ to: c.email, subject: campaign.subject, html });
    await db.insert(schema.campaignSends).values({
      campaignId,
      contactId: c.id,
      status: res.ok ? "sent" : "failed",
      providerRef: res.providerRef,
    });
    if (res.ok) sent++;
  }
  await db
    .update(schema.campaigns)
    .set({ status: "sent", sentAt: new Date(), recipientCount: sent })
    .where(eq(schema.campaigns.id, campaignId));
  return sent;
}

export async function allTags() {
  const rows = await db.select({ tags: schema.contacts.tags }).from(schema.contacts).all();
  return Array.from(new Set(rows.flatMap((r) => r.tags))).sort();
}

export async function contactsByIds(ids: number[]) {
  if (!ids.length) return [];
  return db.select().from(schema.contacts).where(and(inArray(schema.contacts.id, ids))).all();
}
