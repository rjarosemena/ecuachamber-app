import "server-only";
import crypto from "node:crypto";

/**
 * Payment provider integration point.
 *
 * PAYMENT_PROVIDER=mock   (default) sends the payer to a built-in test checkout page.
 * PAYMENT_PROVIDER=stripe uses Stripe Checkout. Set STRIPE_SECRET_KEY and
 *                         STRIPE_WEBHOOK_SECRET, and point a Stripe webhook at
 *                         /api/webhooks/stripe (event: checkout.session.completed).
 *
 * Either way, fulfilment happens in one place: markPaymentPaid() in lib/billing.ts.
 */
export type CheckoutRequest = {
  paymentId: number;
  amountCents: number;
  description: string;
  customerEmail: string;
  successUrl: string;
  cancelUrl: string;
};

export interface PaymentProvider {
  name: string;
  createCheckout(req: CheckoutRequest): Promise<{ redirectUrl: string; providerRef: string }>;
}

const mockProvider: PaymentProvider = {
  name: "mock",
  async createCheckout(req) {
    const ref = `mock_${crypto.randomBytes(8).toString("hex")}`;
    return { redirectUrl: `/pay/${req.paymentId}`, providerRef: ref };
  },
};

const stripeProvider: PaymentProvider = {
  name: "stripe",
  async createCheckout(req) {
    const key = process.env.STRIPE_SECRET_KEY;
    if (!key) throw new Error("STRIPE_SECRET_KEY is not set");
    const body = new URLSearchParams({
      mode: "payment",
      success_url: req.successUrl,
      cancel_url: req.cancelUrl,
      customer_email: req.customerEmail,
      client_reference_id: String(req.paymentId),
      "metadata[paymentId]": String(req.paymentId),
      "line_items[0][quantity]": "1",
      "line_items[0][price_data][currency]": "usd",
      "line_items[0][price_data][unit_amount]": String(req.amountCents),
      "line_items[0][price_data][product_data][name]": req.description,
    });
    const res = await fetch("https://api.stripe.com/v1/checkout/sessions", {
      method: "POST",
      headers: { Authorization: `Bearer ${key}`, "Content-Type": "application/x-www-form-urlencoded" },
      body,
    });
    const json = (await res.json()) as { id?: string; url?: string; error?: { message: string } };
    if (!res.ok || !json.url || !json.id) throw new Error(json.error?.message ?? "Stripe checkout failed");
    return { redirectUrl: json.url, providerRef: json.id };
  },
};

export function paymentProvider(): PaymentProvider {
  return process.env.PAYMENT_PROVIDER === "stripe" ? stripeProvider : mockProvider;
}

/** Verifies a Stripe webhook signature header (t=...,v1=...). */
export function verifyStripeSignature(payload: string, header: string | null, secret: string, toleranceSec = 300) {
  if (!header) return false;
  const parts = Object.fromEntries(
    header.split(",").map((p) => {
      const [k, ...v] = p.split("=");
      return [k, v.join("=")];
    }),
  );
  const t = Number(parts.t);
  if (!t || Math.abs(Date.now() / 1000 - t) > toleranceSec) return false;
  const expected = crypto.createHmac("sha256", secret).update(`${t}.${payload}`).digest("hex");
  const sig = header
    .split(",")
    .filter((p) => p.startsWith("v1="))
    .map((p) => p.slice(3));
  return sig.some((s) => s.length === expected.length && crypto.timingSafeEqual(Buffer.from(s), Buffer.from(expected)));
}
