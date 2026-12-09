import { requestPasswordHelp } from "@/app/actions/public";
import { ActionForm } from "@/components/FormState";

export default function Forgot() {
  return (
    <section className="container-x max-w-md py-16">
      <h1 className="h1 mb-6 text-center">Password help</h1>
      <div className="card">
        <ActionForm action={requestPasswordHelp}>
          <div><label className="label">Email</label><input name="email" type="email" required className="input" /></div>
          <button className="btn-primary w-full">Send instructions</button>
        </ActionForm>
      </div>
    </section>
  );
}
