import { NextResponse } from "next/server";
import { markPaymentPaid } from "@/lib/billing";
import { verifyStripeSignature } from "@/lib/integrations/payments";

/** Stripe webhook: on checkout.session.completed, fulfil the matching payment. */
export async function POST(req: Request) {
  const secret = process.env.STRIPE_WEBHOOK_SECRET;
  const payload = await req.text();
  if (!secret || !verifyStripeSignature(payload, req.headers.get("stripe-signature"), secret))
    return new NextResponse("Invalid signature", { status: 400 });
  const event = JSON.parse(payload) as { type: string; data: { object: { client_reference_id?: string; payment_status?: string } } };
  if (event.type === "checkout.session.completed" && event.data.object.payment_status === "paid") {
    const id = Number(event.data.object.client_reference_id);
    if (id) await markPaymentPaid(id, "card");
  }
  return NextResponse.json({ received: true });
}
