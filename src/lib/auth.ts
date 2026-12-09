import "server-only";
import crypto from "node:crypto";
import bcrypt from "bcryptjs";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { cache } from "react";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";

export const SESSION_COOKIE = "ec_session";
const SESSION_DAYS = 30;

const hashToken = (t: string) => crypto.createHash("sha256").update(t).digest("hex");

export async function hashPassword(pw: string) {
  return bcrypt.hash(pw, 10);
}
export async function verifyPassword(pw: string, hash: string) {
  return bcrypt.compare(pw, hash);
}

export async function createSession(userId: number) {
  const token = crypto.randomBytes(32).toString("base64url");
  const expiresAt = new Date(Date.now() + SESSION_DAYS * 864e5);
  await db.insert(schema.sessions).values({ id: hashToken(token), userId, expiresAt });
  (await cookies()).set(SESSION_COOKIE, token, {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    expires: expiresAt,
  });
}

export async function destroySession() {
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (token) await db.delete(schema.sessions).where(eq(schema.sessions.id, hashToken(token)));
  jar.delete(SESSION_COOKIE);
}

/** Current user + their member record (if any). Cached per request. */
export const getCurrentUser = cache(async () => {
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return null;
  const row = await db
    .select({ user: schema.users, session: schema.sessions })
    .from(schema.sessions)
    .innerJoin(schema.users, eq(schema.sessions.userId, schema.users.id))
    .where(eq(schema.sessions.id, hashToken(token)))
    .get();
  if (!row || row.session.expiresAt < new Date()) return null;
  const memberRow = await db
    .select({ member: schema.members, tier: schema.tiers })
    .from(schema.members)
    .innerJoin(schema.tiers, eq(schema.members.tierId, schema.tiers.id))
    .where(eq(schema.members.userId, row.user.id))
    .get();
  return { ...row.user, member: memberRow?.member ?? null, tier: memberRow?.tier ?? null };
});

export type CurrentUser = NonNullable<Awaited<ReturnType<typeof getCurrentUser>>>;

export const isStaff = (u: { role: string } | null) => !!u && (u.role === "admin" || u.role === "staff");

export async function requireUser(next = "/portal") {
  const u = await getCurrentUser();
  if (!u) redirect(`/login?next=${encodeURIComponent(next)}`);
  return u;
}

/** Signed-in user with an ACTIVE membership (staff always pass). */
export async function requireActiveMember(next = "/portal") {
  const u = await requireUser(next);
  if (isStaff(u)) return u;
  if (!u.member || u.member.status !== "active") redirect("/portal?inactive=1");
  return u;
}

export async function requireStaff() {
  const u = await requireUser("/admin");
  if (!isStaff(u)) redirect("/portal");
  return u;
}

export async function requireAdmin() {
  const u = await requireUser("/admin");
  if (u.role !== "admin") redirect("/admin");
  return u;
}
