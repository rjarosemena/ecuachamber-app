/**
 * Seeds demo data: real tier structure from the current site + fictional sample
 * members, events, news, etc. so every screen has something to show.
 *   npm run db:seed          (add --reset to wipe the database first)
 */
import Database from "better-sqlite3";
import { drizzle } from "drizzle-orm/better-sqlite3";
import { migrate } from "drizzle-orm/better-sqlite3/migrator";
import bcrypt from "bcryptjs";
import crypto from "node:crypto";
import fs from "node:fs";
import path from "node:path";
import * as s from "../src/lib/db/schema";

const dbPath = process.env.DATABASE_PATH ?? path.join(process.cwd(), "data", "ecuachamber.db");
if (process.argv.includes("--reset")) for (const f of [dbPath, `${dbPath}-wal`, `${dbPath}-shm`]) fs.rmSync(f, { force: true });
fs.mkdirSync(path.dirname(dbPath), { recursive: true });
const sqlite = new Database(dbPath);
sqlite.pragma("foreign_keys = ON");
const db = drizzle(sqlite, { schema: s });
migrate(db, { migrationsFolder: path.join(process.cwd(), "drizzle") });

if (db.select().from(s.tiers).all().length) {
  console.log("Database already has data. Run with --reset to start over.");
  process.exit(0);
}

const day = 864e5;
const at = (days: number, hour = 18) => {
  const d = new Date(Date.now() + days * day);
  d.setUTCHours(hour + 5, 30, 0, 0); // Eastern (EST) wall-clock time
  return d;
};
const token = () => crypto.randomBytes(16).toString("hex");
const hash = (pw: string) => bcrypt.hashSync(pw, 10);

// ---- Tiers (prices from the chamber's current site) ----
const tierRows = db.insert(s.tiers).values([
  { slug: "estudiante", name: "Estudiante", level: 1, priceCents: 5000, tagline: "For students building their network", description: "For full-time students who want to grow professionally alongside the business community.", features: ["Member pricing on networking events", "Access to the member portal and directory", "Needs & offers board", "Chamber newsletter"] },
  { slug: "emprendedor", name: "Emprendedor / Individual", level: 2, priceCents: 15000, tagline: "For entrepreneurs and independent professionals", description: "For individuals and early-stage entrepreneurs who want visibility and connections.", features: ["Everything in Estudiante", "Listing in the business directory", "Discounted invitations to binational chamber events", "Partner discounts"] },
  { slug: "empresarial", name: "Empresarial", level: 3, priceCents: 45000, featured: true, tagline: "For small and medium businesses", description: "Our most popular option for established small businesses.", features: ["Everything in Emprendedor", "Company profile in the directory", "Promotion on chamber channels", "Access to FEBICHAM member network", "Member-only vendor apps"] },
  { slug: "corporativo", name: "Corporativo", level: 4, priceCents: 75000, tagline: "For companies with larger teams", description: "For companies that want to engage several team members with the chamber.", features: ["Everything in Empresarial", "Up to 3 representatives at events", "Speaking and sponsorship opportunities", "Premium vendor apps"] },
  { slug: "benefactor", name: "Benefactor", level: 5, priceCents: 200000, tagline: "Leading supporters of the chamber", description: "For organizations that champion the chamber's mission and want maximum visibility.", features: ["Everything in Corporativo", "Logo recognition at all events and on the website", "Reserved table at the annual awards", "Board and committee engagement"] },
]).returning().all();
const tier = (slug: string) => tierRows.find((t) => t.slug === slug)!;

// ---- Staff ----
const admin = db.insert(s.users).values({ email: "admin@ecuachamber.example", name: "Chamber Admin", role: "admin", passwordHash: hash("ChangeMe123!") }).returning().get();
db.insert(s.users).values({ email: "staff@ecuachamber.example", name: "Office Staff", role: "staff", passwordHash: hash("ChangeMe123!") }).run();

// ---- Sample members (fictional) ----
const sample: [string, string, string, string, string, string, number][] = [
  // contact, company, email, industry, city, tier, days until expiry
  ["María Andrade", "Andes Coffee Imports", "maria@andescoffee.example", "Import/Export", "Miami", "empresarial", 220],
  ["Carlos Benítez", "Benítez & Associates Law", "carlos@benitezlaw.example", "Legal", "Weston", "corporativo", 25],
  ["Lucía Torres", "Galápagos Travel Co.", "lucia@galapagostravel.example", "Travel & Tourism", "Doral", "empresarial", 6],
  ["Diego Salazar", "Salazar Realty Group", "diego@salazarrealty.example", "Real Estate", "Fort Lauderdale", "benefactor", 300],
  ["Valentina Ruiz", "", "valentina.ruiz@student.example", "Student — Business", "Miami", "estudiante", 150],
  ["Andrés Mejía", "Mejía Accounting", "andres@mejiacpa.example", "Accounting", "Coral Springs", "emprendedor", 90],
  ["Sofía Cárdenas", "Rosas del Ecuador", "sofia@rosasec.example", "Floral Import", "Miami", "empresarial", -12],
  ["Javier Ortega", "Ortega Logistics", "javier@ortegalogistics.example", "Logistics", "Medley", "corporativo", 180],
  ["Gabriela Paz", "Paz Marketing Studio", "gabriela@pazstudio.example", "Marketing", "Weston", "emprendedor", 45],
  ["Fernando Vega", "Cacao Origen", "fernando@cacaoorigen.example", "Food & Beverage", "Hialeah", "empresarial", 120],
  ["Isabel Moreno", "Moreno Insurance", "isabel@morenoins.example", "Insurance", "Pembroke Pines", "emprendedor", 28],
];
const memberIds: number[] = [];
for (const [name, company, email, industry, city, slug, days] of sample) {
  const u = db.insert(s.users).values({ email, name, passwordHash: hash("Member123!") }).returning().get();
  const t = tier(slug);
  const expiresAt = new Date(Date.now() + days * day);
  const m = db.insert(s.members).values({
    userId: u.id, tierId: t.id, contactName: name, companyName: company, industry, city,
    phone: `(305) 555-0${100 + memberIds.length}`, website: company ? `https://${email.split("@")[1]}` : "",
    bio: company ? `${company} serves clients across South Florida and Ecuador.` : "Business student interested in international trade.",
    status: days < 0 ? "expired" : "active", joinedAt: new Date(expiresAt.getTime() - 365 * day), expiresAt, lastReminderDays: days < 0 ? 0 : null,
  }).returning().get();
  memberIds.push(m.id);
  db.insert(s.payments).values({ userId: u.id, memberId: m.id, kind: "membership", description: `${t.name} membership (1 year)`, amountCents: t.priceCents, status: "paid", provider: "mock", method: "card", meta: { tierId: t.id }, createdAt: new Date(expiresAt.getTime() - 365 * day), paidAt: new Date(expiresAt.getTime() - 365 * day) }).run();
  const [first, ...last] = name.split(" ");
  db.insert(s.contacts).values({ email, firstName: first, lastName: last.join(" "), company, tags: ["member", industry.toLowerCase()], source: "signup", userId: u.id, unsubscribeToken: token() }).run();
}
// a pending signup
const pu = db.insert(s.users).values({ email: "pedro@nuevonegocio.example", name: "Pedro Castillo", passwordHash: hash("Member123!") }).returning().get();
const pm = db.insert(s.members).values({ userId: pu.id, tierId: tier("emprendedor").id, contactName: "Pedro Castillo", companyName: "Nuevo Negocio LLC", industry: "Consulting", city: "Miramar" }).returning().get();
db.insert(s.payments).values({ userId: pu.id, memberId: pm.id, kind: "membership", description: "Emprendedor / Individual membership (1 year)", amountCents: 15000, provider: "mock", meta: { tierId: tier("emprendedor").id } }).run();
db.insert(s.contacts).values({ email: pu.email, firstName: "Pedro", lastName: "Castillo", company: "Nuevo Negocio LLC", tags: ["applicant"], source: "signup", userId: pu.id, unsubscribeToken: token() }).run();

// newsletter-only contacts
for (const [e, f, l, c, tags] of [
  ["ana.lopez@example.com", "Ana", "López", "", ["newsletter"]],
  ["roberto@quitotextiles.example", "Roberto", "Guerrero", "Quito Textiles", ["newsletter", "prospect", "import/export"]],
  ["consulado@example.gov", "Consulate", "Office", "Consulate partner", ["partner"]],
  ["press@latinbiznews.example", "Editor", "", "Latin Biz News", ["press"]],
] as [string, string, string, string, string[]][])
  db.insert(s.contacts).values({ email: e, firstName: f, lastName: l, company: c, tags, source: "newsletter", unsubscribeToken: token() }).run();

// ---- Events ----
const ev = db.insert(s.events).values([
  { slug: "networking-night-january", title: "Networking Night: New Year, New Connections", summary: "Kick off the year meeting fellow members and guests over Ecuadorian bites.", description: "Join us for our first networking night of the year.\n\nBring business cards, meet new members and hear quick updates from the board.\n\nAppetizers and one drink included.", location: "Weston Town Center, Weston FL", startsAt: at(21), capacity: 80, memberPriceCents: 1500, publicPriceCents: 3500 },
  { slug: "export-to-ecuador-seminar", title: "Seminar: Exporting to Ecuador in 2027", summary: "Customs, logistics and trade agreement updates with industry experts.", description: "A practical seminar for companies exporting to or importing from Ecuador.\n\nTopics: tariff updates, documentation, logistics partners and financing options.", location: "Chamber office, Suite #210", startsAt: at(35, 9), capacity: 40, memberPriceCents: 0, publicPriceCents: 2500 },
  { slug: "members-breakfast-q1", title: "Members-only Breakfast with the Board", summary: "An informal breakfast to shape the chamber's 2027 agenda.", description: "Members are invited to breakfast with the board of directors to share ideas and priorities for the year.", location: "Weston, FL", startsAt: at(48, 8), capacity: 30, memberPriceCents: 0, publicPriceCents: 0, membersOnly: true },
  { slug: "ecuachamber-awards-2027", title: "Ecuachamber Business Awards 2027", summary: "Our annual gala celebrating outstanding Ecuadorian-American businesses.", description: "An evening celebrating the entrepreneurs and companies who strengthen ties between Ecuador and the United States.\n\nCocktail attire. Dinner, awards ceremony and live music.", location: "Fort Lauderdale, FL", startsAt: at(120, 19), capacity: 250, memberPriceCents: 9500, publicPriceCents: 14000 },
  { slug: "holiday-mixer-2026", title: "Holiday Mixer 2026", summary: "End-of-year celebration with members and friends.", description: "Thank you for a great year!", location: "Miami, FL", startsAt: at(-20), memberPriceCents: 2000, publicPriceCents: 3500 },
  { slug: "trade-mission-briefing", title: "Trade Mission Briefing: Guayaquil", summary: "Debrief from our delegation to Guayaquil.", description: "Highlights and opportunities from the trade mission.", location: "Online", startsAt: at(-60, 12), memberPriceCents: 0, publicPriceCents: 0 },
]).returning().all();
const regs: [number, number, string, string, string, number, number, "confirmed" | "pending"][] = [
  [ev[0].id, memberIds[0], "María Andrade", "maria@andescoffee.example", "Andes Coffee Imports", 2, 3000, "confirmed"],
  [ev[0].id, memberIds[3], "Diego Salazar", "diego@salazarrealty.example", "Salazar Realty Group", 1, 1500, "confirmed"],
  [ev[0].id, 0, "Roberto Guerrero", "roberto@quitotextiles.example", "Quito Textiles", 1, 3500, "confirmed"],
  [ev[1].id, memberIds[7], "Javier Ortega", "javier@ortegalogistics.example", "Ortega Logistics", 2, 0, "confirmed"],
  [ev[3].id, memberIds[3], "Diego Salazar", "diego@salazarrealty.example", "Salazar Realty Group", 8, 76000, "confirmed"],
  [ev[4].id, memberIds[1], "Carlos Benítez", "carlos@benitezlaw.example", "Benítez & Associates Law", 2, 4000, "confirmed"],
];
for (const [eventId, , name, email, company, tickets, amountCents, status] of regs)
  db.insert(s.registrations).values({ eventId, name, email, company, tickets, amountCents, status, checkedIn: eventId === ev[4].id }).run();

// ---- News ----
db.insert(s.news).values([
  { slug: "welcome-new-member-portal", title: "Introducing the new member portal", excerpt: "Renew online, find fellow members and unlock exclusive benefits in one place.", body: "We're excited to launch our new member portal.\n\nMembers can now renew online, update their directory profile, post needs and offers to other members, and access exclusive partner benefits and business apps.\n\nLog in with the email you used to join. If you need help, contact the chamber office.", publishedAt: at(-2) },
  { slug: "awards-2027-nominations-open", title: "Nominations open for the 2027 Business Awards", excerpt: "Recognize the businesses making a difference in our community.", body: "Nominations are now open for the Ecuachamber Business Awards 2027.\n\nCategories include Entrepreneur of the Year, Excellence in Trade, Community Impact and Young Business Leader.", publishedAt: at(-9) },
  { slug: "trade-mission-guayaquil-recap", title: "Recap: Trade mission to Guayaquil", excerpt: "Twelve member companies met with partners in Ecuador's largest port city.", body: "Our delegation of twelve member companies spent four days in Guayaquil meeting with importers, exporters and the local binational chamber.\n\nThank you to everyone who participated.", publishedAt: at(-40) },
]).run();

// ---- Gallery ----
const albums = db.insert(s.albums).values([
  { title: "Holiday Mixer 2026", description: "Celebrating the year with members and friends.", date: at(-20), coverColor: "#c8102e" },
  { title: "Trade Mission: Guayaquil", description: "Our delegation in Ecuador.", date: at(-60), coverColor: "#1d4e9e" },
  { title: "Business Awards 2026", description: "Our annual gala.", date: at(-300), coverColor: "#0b2a5b" },
]).returning().all();
for (const a of albums) for (let i = 1; i <= 6; i++) db.insert(s.photos).values({ albumId: a.id, url: "", caption: `${a.title} — photo ${i}` }).run();

// ---- Benefits & vendor apps (fictional partners) ----
db.insert(s.benefits).values([
  { title: "15% off business insurance review", partner: "Sample Insurance Partner", category: "Insurance", description: "Free policy review and 15% off a new commercial policy.", code: "ECUA15", minLevel: 1 },
  { title: "Free initial legal consultation", partner: "Sample Law Partner", category: "Legal", description: "45-minute consultation on immigration, contracts or incorporation.", code: "ECUALEGAL", minLevel: 2 },
  { title: "Discounted air cargo to Quito & Guayaquil", partner: "Sample Logistics Partner", category: "Logistics", description: "Preferred member rates on air cargo shipments.", code: "CARGO-EC", minLevel: 3 },
  { title: "Co-working day passes", partner: "Sample Co-working Space", category: "Office", description: "Two free day passes per month in Weston.", code: "", url: "https://example.com", minLevel: 2 },
  { title: "Marketing audit", partner: "Sample Marketing Studio", category: "Marketing", description: "Free digital marketing audit for your business.", code: "AUDITEC", minLevel: 3 },
  { title: "Executive event table", partner: "Ecuachamber", category: "Events", description: "Reserved table at chamber gala events.", code: "", minLevel: 5 },
]).run();
db.insert(s.vendorApps).values([
  { name: "TradeDocs", vendor: "Sample Vendor A", description: "Prepare export/import documentation and track shipments to Ecuador.", url: "https://example.com/tradedocs", accessType: "token", minLevel: 3 },
  { name: "BizBooks Lite", vendor: "Sample Vendor B", description: "Simple bookkeeping and invoicing for small businesses, free for members.", url: "https://example.com/bizbooks", accessType: "link", minLevel: 1 },
  { name: "LeadFinder LatAm", vendor: "Sample Vendor C", description: "Search verified buyers and suppliers across Latin America.", url: "https://example.com/leadfinder", accessType: "token", minLevel: 4 },
]).run();

// ---- Needs & offers ----
db.insert(s.boardPosts).values([
  { memberId: memberIds[0], type: "need", category: "Suppliers", title: "Looking for a co-packer for specialty coffee", body: "We need a co-packing partner in South Florida for 12oz bags, about 5,000 units/month." },
  { memberId: memberIds[7], type: "offer", category: "Import/Export", title: "Consolidated containers to Guayaquil every 2 weeks", body: "Space available on our consolidated ocean shipments. Members get preferred rates." },
  { memberId: memberIds[1], type: "offer", category: "Services", title: "Free webinar: forming an LLC in Florida", body: "Happy to host a free webinar for members on business formation and contracts." },
  { memberId: memberIds[3], type: "need", category: "Hiring", title: "Bilingual real estate assistant", body: "Looking to hire a bilingual (Spanish/English) assistant, part-time, Fort Lauderdale." },
  { memberId: memberIds[8], type: "offer", category: "Services", title: "Social media packages for members", body: "10% member discount on monthly social media management." },
]).run();

// ---- CRM segments + a draft campaign ----
const segs = db.insert(s.segments).values([
  { name: "Active members", description: "Everyone with an active membership", rules: { memberStatus: ["active"] } },
  { name: "Lapsed members", description: "Win-back audience", rules: { memberStatus: ["expired"] } },
  { name: "Prospects & newsletter", description: "Non-members on the list", rules: { memberStatus: ["non-member"] } },
]).returning().all();
db.insert(s.campaigns).values({ name: "January networking invite", subject: "You're invited: Networking Night, New Year edition", segmentId: null, body: "Hi {{firstName}},\n\nStart the year with new connections! Join us for **Networking Night** at Weston Town Center.\n\nMembers pay $15, guests $35. Reserve your spot on our events page.\n\nSee you there,\nThe Ecuachamber team" }).run();
void segs;
void admin;

console.log(`Seeded ${dbPath}
  Admin:  admin@ecuachamber.example / ChangeMe123!
  Staff:  staff@ecuachamber.example / ChangeMe123!
  Member: maria@andescoffee.example / Member123!`);
