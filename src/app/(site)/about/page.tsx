import Link from "next/link";
import { PageHero, PhotoTile } from "@/components/ui";
import { site } from "@/lib/site";

export const metadata = { title: "About the chamber" };

export default function About() {
  return (
    <>
      <PageHero eyebrow="La Cámara" title="About the chamber">
        A nonprofit organization founded in {site.founded} by Ecuadorian-American businesses in South Florida.
      </PageHero>
      <section className="container-x grid gap-12 py-14 md:grid-cols-5">
        <div className="prose-ec md:col-span-3">
          <h2 className="h2 mb-4">Our mission</h2>
          <p>
            We strengthen commercial, cultural and professional ties between Ecuador and the United States. We create
            opportunities for our members, share information that helps them grow, and build networks that open doors in both
            countries.
          </p>
          <p>
            Through our affiliation with binational chambers across Latin America (FEBICHAM), our members reach a wider
            network of companies, trade missions and partners.
          </p>
          <h2 className="h2 mb-4 mt-10">What we do</h2>
          <ul className="list-disc space-y-2 pl-5">
            <li>Monthly networking events and business roundtables</li>
            <li>The annual Ecuachamber Business Awards</li>
            <li>Trade missions, seminars and workshops</li>
            <li>A member business directory and promotion channels</li>
            <li>Partnerships with organizations that share our goals</li>
          </ul>
        </div>
        <aside className="space-y-4 md:col-span-2">
          <PhotoTile className="h-56" label="Board of directors" />
          <div className="card">
            <h3 className="h3">Visit us</h3>
            <p className="mt-2 text-sm text-muted">{site.address}</p>
            <p className="mt-1 text-sm text-muted">{site.phone} · {site.hours}</p>
            <Link href="/contact" className="btn-primary mt-4">Contact us</Link>
          </div>
        </aside>
      </section>
      <section className="bg-paper py-14">
        <div className="container-x">
          <h2 className="h2 mb-6">Board of directors</h2>
          <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
            {["President", "Vice President", "Treasurer", "Secretary"].map((r) => (
              <div key={r} className="card text-center">
                <div className="mx-auto mb-3 h-20 w-20 rounded-full bg-gradient-to-br from-navy to-blue" />
                <p className="font-semibold">Name to be added</p>
                <p className="text-sm text-muted">{r}</p>
              </div>
            ))}
          </div>
        </div>
      </section>
    </>
  );
}
