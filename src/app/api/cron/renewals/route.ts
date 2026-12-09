import { NextResponse } from "next/server";
import { runRenewalJob } from "@/lib/billing";

/** Daily scheduler entry point (e.g. Vercel Cron). Requires Authorization: Bearer $CRON_SECRET. */
export async function GET(req: Request) {
  const secret = process.env.CRON_SECRET;
  if (!secret || req.headers.get("authorization") !== `Bearer ${secret}`) return new NextResponse("Unauthorized", { status: 401 });
  return NextResponse.json(await runRenewalJob());
}
