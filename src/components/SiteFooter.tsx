import Link from "next/link";
import { site } from "@/lib/site";
import { Logo } from "./Logo";
import { subscribeNewsletter } from "@/app/actions/public";

export function SiteFooter() {
  return (
    <footer className="mt-auto bg-navy-dark text-white/80">
      <div className="container-x grid gap-10 py-12 md:grid-cols-4">
        <div className="md:col-span-2">
          <Logo light />
          <p className="mt-4 max-w-md text-sm">
            A nonprofit founded in {site.founded} by Ecuadorian-American businesses to strengthen commercial ties between
            Ecuador and the United States.
          </p>
          <form action={subscribeNewsletter} className="mt-5 flex max-w-md gap-2">
            <input name="email" type="email" required placeholder="Your email for our newsletter" className="input text-ink" />
            <button className="btn-gold">Subscribe</button>
          </form>
        </div>
        <div className="text-sm">
          <h4 className="mb-3 font-semibold text-gold">Chamber</h4>
          <ul className="space-y-2">
            <li><Link href="/about">About us</Link></li>
            <li><Link href="/membership">Membership tiers</Link></li>
            <li><Link href="/events">Events</Link></li>
            <li><Link href="/news">News</Link></li>
            <li><Link href="/gallery">Gallery</Link></li>
            <li><Link href="/portal">Member portal</Link></li>
          </ul>
        </div>
        <div className="text-sm">
          <h4 className="mb-3 font-semibold text-gold">Contact</h4>
          <p>{site.address}</p>
          <p className="mt-2">{site.phone}</p>
          <p className="mt-2">{site.hours}</p>
        </div>
      </div>
      <div className="border-t border-white/10 py-4 text-center text-xs">
        © {new Date().getFullYear()} {site.name}. All rights reserved.
      </div>
    </footer>
  );
}
