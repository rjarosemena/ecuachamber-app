"use server";
import { redirect } from "next/navigation";
import { revalidatePath } from "next/cache";
import { and, eq } from "drizzle-orm";
import { z } from "zod";
import { db, schema } from "@/lib/db";
import { hashPassword, requireActiveMember, requireUser, verifyPassword } from "@/lib/auth";
import { startCheckout } from "@/lib/billing";
import type { FormResult } from "@/components/FormState";

const str = (fd: FormData, k: string) => String(fd.get(k) ?? "").trim();

export async function updateProfile(_: FormResult, fd: FormData): Promise<FormResult> {
  const u = await requireUser();
  const name = str(fd, "name");
  if (name.length < 2) return { error: "Please enter your name." };
  await db.update(schema.users).set({ name }).where(eq(schema.users.id, u.id));
  if (u.member) {
    await db
      .update(schema.members)
      .set({
        contactName: name,
        companyName: str(fd, "companyName"),
        phone: str(fd, "phone"),
        website: str(fd, "website"),
        industry: str(fd, "industry"),
        city: str(fd, "city"),
        bio: str(fd, "bio").slice(0, 1000),
        showInDirectory: fd.get("showInDirectory") === "on",
      })
      .where(eq(schema.members.id, u.member.id));
  }
  revalidatePath("/portal", "layout");
  return { ok: "Profile saved." };
}

export async function changePassword(_: FormResult, fd: FormData): Promise<FormResult> {
  const u = await requireUser();
  const row = await db.select().from(schema.users).where(eq(schema.users.id, u.id)).get();
  if (!row || !(await verifyPassword(str(fd, "current"), row.passwordHash))) return { error: "Current password is incorrect." };
  const next = str(fd, "password");
  if (next.length < 8) return { error: "New password must be at least 8 characters." };
  await db.update(schema.users).set({ passwordHash: await hashPassword(next) }).where(eq(schema.users.id, u.id));
  return { ok: "Password updated." };
}

/** Renew (or upgrade/downgrade on renewal) — starts checkout for the chosen tier. */
export async function renewMembership(fd: FormData) {
  const u = await requireUser("/portal/billing");
  if (!u.member) redirect("/membership");
  const tierId = Number(fd.get("tierId")) || u.member.tierId;
  const tier = await db.select().from(schema.tiers).where(and(eq(schema.tiers.id, tierId), eq(schema.tiers.active, true))).get();
  if (!tier) redirect("/portal/billing");
  const kind = u.member.joinedAt ? "renewal" : "membership";
  const url = await startCheckout({
    userId: u.id,
    memberId: u.member.id,
    email: u.email,
    kind,
    description: `${tier.name} membership ${kind === "renewal" ? "renewal" : ""} (1 year)`.replace("  ", " "),
    amountCents: tier.priceCents,
    meta: { tierId: tier.id, returnPath: "/portal/billing" },
    returnPath: "/portal/billing",
  });
  redirect(url);
}

export async function setAutoRenew(fd: FormData) {
  const u = await requireUser();
  if (u.member) await db.update(schema.members).set({ autoRenew: fd.get("autoRenew") === "on" }).where(eq(schema.members.id, u.member.id));
  revalidatePath("/portal/billing");
}

export async function createBoardPost(_: FormResult, fd: FormData): Promise<FormResult> {
  const u = await requireActiveMember("/portal/board");
  if (!u.member) return { error: "Only members can post." };
  const parsed = z
    .object({ type: z.enum(["need", "offer"]), title: z.string().min(4).max(120), body: z.string().min(10).max(2000), category: z.string().min(1) })
    .safeParse({ type: str(fd, "type"), title: str(fd, "title"), body: str(fd, "body"), category: str(fd, "category") || "General" });
  if (!parsed.success) return { error: "Please add a title (4+ characters) and a description (10+ characters)." };
  await db.insert(schema.boardPosts).values({ ...parsed.data, memberId: u.member.id });
  revalidatePath("/portal/board");
  return { ok: "Posted! Other members can now see it." };
}

export async function closeBoardPost(fd: FormData) {
  const u = await requireActiveMember("/portal/board");
  if (!u.member) return;
  await db
    .update(schema.boardPosts)
    .set({ status: "closed" })
    .where(and(eq(schema.boardPosts.id, Number(fd.get("id"))), eq(schema.boardPosts.memberId, u.member.id)));
  revalidatePath("/portal/board");
}
