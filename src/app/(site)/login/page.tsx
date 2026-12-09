import Link from "next/link";
import { login } from "@/app/actions/public";
import { ActionForm } from "@/components/FormState";

export const metadata = { title: "Log in" };

export default async function Login({ searchParams }: { searchParams: Promise<{ next?: string }> }) {
  const { next = "/portal" } = await searchParams;
  return (
    <section className="container-x flex max-w-md flex-col py-16">
      <h1 className="h1 mb-6 text-center">Member log in</h1>
      <div className="card">
        <ActionForm action={login}>
          <input type="hidden" name="next" value={next} />
          <div><label className="label" htmlFor="email">Email</label><input id="email" name="email" type="email" required className="input" autoComplete="email" /></div>
          <div><label className="label" htmlFor="password">Password</label><input id="password" name="password" type="password" required className="input" autoComplete="current-password" /></div>
          <button className="btn-primary w-full">Log in</button>
        </ActionForm>
        <div className="mt-4 flex justify-between text-sm">
          <Link href="/forgot" className="text-blue">Forgot password?</Link>
          <Link href="/membership" className="text-blue">Become a member</Link>
        </div>
      </div>
    </section>
  );
}
