import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { money } from "@/lib/format";
import { completeMockPayment } from "@/app/actions/public";
import { Notice } from "@/components/ui";

export const metadata = { title: "Checkout" };

/** Built-in TEST checkout used while PAYMENT_PROVIDER=mock. With Stripe, payers go to Stripe Checkout instead. */
export default async function MockCheckout({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const p = await db.select().from(schema.payments).where(eq(schema.payments.id, Number(id))).get();
  if (!p || p.provider !== "mock") notFound();
  return (
    <section className="container-x max-w-md py-16">
      <div className="card space-y-4">
        <Notice tone="warn">Test checkout. No card is charged. Connect Stripe to take real payments.</Notice>
        <div>
          <p className="text-sm text-muted">Paying for</p>
          <p className="font-semibold">{p.description}</p>
          <p className="mt-2 text-3xl font-bold text-navy">{money(p.amountCents)}</p>
        </div>
        {p.status === "pending" ? (
          <form action={completeMockPayment} className="space-y-3">
            <input type="hidden" name="paymentId" value={p.id} />
            <input className="input" defaultValue="4242 4242 4242 4242" aria-label="Card number" readOnly />
            <div className="grid grid-cols-2 gap-2">
              <input className="input" defaultValue="12/30" aria-label="Expiry" readOnly />
              <input className="input" defaultValue="123" aria-label="CVC" readOnly />
            </div>
            <button name="outcome" value="pay" className="btn-gold w-full py-3">Pay {money(p.amountCents)}</button>
            <button name="outcome" value="fail" className="btn-outline w-full">Simulate a declined card</button>
          </form>
        ) : (
          <Notice>This payment is already {p.status}.</Notice>
        )}
      </div>
    </section>
  );
}
