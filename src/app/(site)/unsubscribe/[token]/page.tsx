import { eq } from "drizzle-orm";
import { db, schema } from "@/lib/db";
import { unsubscribe } from "@/app/actions/public";

export default async function Unsubscribe({ params, searchParams }: { params: Promise<{ token: string }>; searchParams: Promise<{ done?: string }> }) {
  const { token } = await params;
  const { done } = await searchParams;
  const c = await db.select().from(schema.contacts).where(eq(schema.contacts.unsubscribeToken, token)).get();
  return (
    <section className="container-x max-w-md py-16 text-center">
      <h1 className="h1 mb-4">Email preferences</h1>
      {!c ? (
        <p>This link is not valid.</p>
      ) : done || !c.subscribed ? (
        <p>{c.email} has been unsubscribed from chamber mailings.</p>
      ) : (
        <form action={unsubscribe} className="space-y-4">
          <input type="hidden" name="token" value={token} />
          <p>Unsubscribe <strong>{c.email}</strong> from chamber mailings?</p>
          <button className="btn-primary">Unsubscribe</button>
        </form>
      )}
    </section>
  );
}
