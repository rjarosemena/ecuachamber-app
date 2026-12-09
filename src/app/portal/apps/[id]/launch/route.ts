import crypto from "node:crypto";
import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { getCurrentUser, isStaff } from "@/lib/auth";

/**
 * Member-only handoff to a vendor app.
 * accessType "link":  redirect to the app URL (vendor gates access some other way, e.g. a shared code).
 * accessType "token": append ?ec_token=<signed token> the vendor verifies with VENDOR_SSO_SECRET
 *                     (HMAC-SHA256, JWT format). Swap for OIDC/SAML later if a vendor requires it.
 */
export async function GET(req: Request, { params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const u = await getCurrentUser();
  if (!u) return NextResponse.redirect(new URL(`/login?next=/portal/apps`, req.url));
  const active = isStaff(u) || u.member?.status === "active";
  const app = await db.select().from(schema.vendorApps).where(eq(schema.vendorApps.id, Number(id))).get();
  if (!active || !app || !app.active || (!isStaff(u) && (u.tier?.level ?? 0) < app.minLevel))
    return NextResponse.redirect(new URL("/portal/apps", req.url));

  await db.insert(schema.appLaunches).values({ appId: app.id, userId: u.id });
  const target = new URL(app.url);
  if (app.accessType === "token") {
    const b64 = (o: object) => Buffer.from(JSON.stringify(o)).toString("base64url");
    const now = Math.floor(Date.now() / 1000);
    const head = b64({ alg: "HS256", typ: "JWT" });
    const body = b64({
      iss: "ecuachamber", aud: `vendor-app-${app.id}`, sub: String(u.id), email: u.email, name: u.name,
      company: u.member?.companyName ?? "", tier: u.tier?.slug ?? "staff", iat: now, exp: now + 300,
    });
    const sig = crypto.createHmac("sha256", process.env.VENDOR_SSO_SECRET ?? "dev-vendor-secret").update(`${head}.${body}`).digest("base64url");
    target.searchParams.set("ec_token", `${head}.${body}.${sig}`);
  }
  return NextResponse.redirect(target);
}
