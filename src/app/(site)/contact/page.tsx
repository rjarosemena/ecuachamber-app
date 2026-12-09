import { site } from "@/lib/site";
import { sendContactMessage } from "@/app/actions/public";
import { ActionForm } from "@/components/FormState";
import { PageHero } from "@/components/ui";

export const metadata = { title: "Contact" };

export default function Contact() {
  return (
    <>
      <PageHero eyebrow="Contacto" title="Contact us">We&apos;d love to hear from you.</PageHero>
      <section className="container-x grid gap-10 py-12 md:grid-cols-5">
        <div className="card md:col-span-3">
          <ActionForm action={sendContactMessage}>
            <div className="grid gap-4 sm:grid-cols-2">
              <div><label className="label">Name</label><input name="name" required className="input" /></div>
              <div><label className="label">Email</label><input name="email" type="email" required className="input" /></div>
            </div>
            <div><label className="label">Subject</label><input name="subject" className="input" /></div>
            <div><label className="label">Message</label><textarea name="message" required rows={6} className="input" /></div>
            <button className="btn-primary">Send message</button>
          </ActionForm>
        </div>
        <aside className="space-y-4 md:col-span-2">
          <div className="card">
            <h3 className="h3">Office</h3>
            <p className="mt-2 text-sm">{site.address}</p>
            <p className="mt-2 text-sm">{site.phone}</p>
            <p className="mt-2 text-sm text-muted">{site.hours}</p>
          </div>
          <div className="card bg-navy text-white">
            <h3 className="font-semibold text-gold">Interested in membership?</h3>
            <p className="mt-2 text-sm text-white/80">Tell us about your business and we&apos;ll recommend the right tier.</p>
          </div>
        </aside>
      </section>
    </>
  );
}
