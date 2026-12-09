import { sqliteTable, text, integer, uniqueIndex } from "drizzle-orm/sqlite-core";
import { sql } from "drizzle-orm";

const id = () => integer("id").primaryKey({ autoIncrement: true });
const createdAt = () =>
  integer("created_at", { mode: "timestamp" }).notNull().default(sql`(unixepoch())`);

// ---------- Auth ----------
export const users = sqliteTable("users", {
  id: id(),
  email: text("email").notNull().unique(),
  name: text("name").notNull(),
  passwordHash: text("password_hash").notNull(),
  role: text("role", { enum: ["member", "staff", "admin"] }).notNull().default("member"),
  createdAt: createdAt(),
});

export const sessions = sqliteTable("sessions", {
  id: text("id").primaryKey(), // sha256 of the cookie token
  userId: integer("user_id").notNull().references(() => users.id, { onDelete: "cascade" }),
  expiresAt: integer("expires_at", { mode: "timestamp" }).notNull(),
});

// ---------- Membership ----------
export const tiers = sqliteTable("tiers", {
  id: id(),
  slug: text("slug").notNull().unique(),
  name: text("name").notNull(),
  tagline: text("tagline").notNull().default(""),
  description: text("description").notNull().default(""),
  priceCents: integer("price_cents").notNull(),
  // JSON array of benefit bullet strings shown on the pricing page
  features: text("features", { mode: "json" }).$type<string[]>().notNull().default(sql`'[]'`),
  level: integer("level").notNull().default(1), // higher = more access
  featured: integer("featured", { mode: "boolean" }).notNull().default(false),
  active: integer("active", { mode: "boolean" }).notNull().default(true),
});

export const members = sqliteTable("members", {
  id: id(),
  userId: integer("user_id").notNull().unique().references(() => users.id, { onDelete: "cascade" }),
  tierId: integer("tier_id").notNull().references(() => tiers.id),
  status: text("status", { enum: ["pending", "active", "expired", "cancelled"] })
    .notNull()
    .default("pending"),
  companyName: text("company_name").notNull().default(""),
  contactName: text("contact_name").notNull(),
  phone: text("phone").notNull().default(""),
  website: text("website").notNull().default(""),
  industry: text("industry").notNull().default(""),
  city: text("city").notNull().default(""),
  bio: text("bio").notNull().default(""),
  showInDirectory: integer("show_in_directory", { mode: "boolean" }).notNull().default(true),
  autoRenew: integer("auto_renew", { mode: "boolean" }).notNull().default(false),
  joinedAt: integer("joined_at", { mode: "timestamp" }),
  expiresAt: integer("expires_at", { mode: "timestamp" }),
  lastReminderDays: integer("last_reminder_days"), // last renewal reminder sent (30, 7, 0)
  notes: text("notes").notNull().default(""), // staff-only
  createdAt: createdAt(),
});

export const payments = sqliteTable("payments", {
  id: id(),
  userId: integer("user_id").references(() => users.id, { onDelete: "set null" }),
  memberId: integer("member_id").references(() => members.id, { onDelete: "set null" }),
  kind: text("kind", { enum: ["membership", "renewal", "event", "other"] }).notNull(),
  description: text("description").notNull(),
  amountCents: integer("amount_cents").notNull(),
  status: text("status", { enum: ["pending", "paid", "failed", "refunded"] }).notNull().default("pending"),
  method: text("method").notNull().default("card"), // card | check | cash | zelle ...
  provider: text("provider").notNull().default("mock"),
  providerRef: text("provider_ref"),
  // what to fulfil when paid: {tierId} or {registrationId}
  meta: text("meta", { mode: "json" }).$type<Record<string, unknown>>().notNull().default(sql`'{}'`),
  createdAt: createdAt(),
  paidAt: integer("paid_at", { mode: "timestamp" }),
});

// ---------- Member-only resources ----------
export const benefits = sqliteTable("benefits", {
  id: id(),
  title: text("title").notNull(),
  partner: text("partner").notNull().default(""),
  category: text("category").notNull().default("General"),
  description: text("description").notNull(),
  code: text("code").notNull().default(""), // discount code, members only
  url: text("url").notNull().default(""),
  minLevel: integer("min_level").notNull().default(1),
  active: integer("active", { mode: "boolean" }).notNull().default(true),
});

export const vendorApps = sqliteTable("vendor_apps", {
  id: id(),
  name: text("name").notNull(),
  vendor: text("vendor").notNull(),
  description: text("description").notNull(),
  url: text("url").notNull(),
  // how members are signed in: link (plain link), token (signed JWT handoff)
  accessType: text("access_type", { enum: ["link", "token"] }).notNull().default("link"),
  minLevel: integer("min_level").notNull().default(1),
  active: integer("active", { mode: "boolean" }).notNull().default(true),
});

export const appLaunches = sqliteTable("app_launches", {
  id: id(),
  appId: integer("app_id").notNull().references(() => vendorApps.id, { onDelete: "cascade" }),
  userId: integer("user_id").notNull().references(() => users.id, { onDelete: "cascade" }),
  createdAt: createdAt(),
});

export const boardPosts = sqliteTable("board_posts", {
  id: id(),
  memberId: integer("member_id").notNull().references(() => members.id, { onDelete: "cascade" }),
  type: text("type", { enum: ["need", "offer"] }).notNull(),
  title: text("title").notNull(),
  body: text("body").notNull(),
  category: text("category").notNull().default("General"),
  status: text("status", { enum: ["open", "closed", "hidden"] }).notNull().default("open"),
  createdAt: createdAt(),
});

// ---------- Events ----------
export const events = sqliteTable("events", {
  id: id(),
  slug: text("slug").notNull().unique(),
  title: text("title").notNull(),
  summary: text("summary").notNull().default(""),
  description: text("description").notNull().default(""),
  location: text("location").notNull().default(""),
  startsAt: integer("starts_at", { mode: "timestamp" }).notNull(),
  endsAt: integer("ends_at", { mode: "timestamp" }),
  capacity: integer("capacity"),
  memberPriceCents: integer("member_price_cents").notNull().default(0),
  publicPriceCents: integer("public_price_cents").notNull().default(0),
  membersOnly: integer("members_only", { mode: "boolean" }).notNull().default(false),
  published: integer("published", { mode: "boolean" }).notNull().default(true),
  createdAt: createdAt(),
});

export const registrations = sqliteTable("registrations", {
  id: id(),
  eventId: integer("event_id").notNull().references(() => events.id, { onDelete: "cascade" }),
  userId: integer("user_id").references(() => users.id, { onDelete: "set null" }),
  name: text("name").notNull(),
  email: text("email").notNull(),
  company: text("company").notNull().default(""),
  tickets: integer("tickets").notNull().default(1),
  amountCents: integer("amount_cents").notNull().default(0),
  status: text("status", { enum: ["pending", "confirmed", "cancelled"] }).notNull().default("pending"),
  checkedIn: integer("checked_in", { mode: "boolean" }).notNull().default(false),
  createdAt: createdAt(),
});

// ---------- Content ----------
export const news = sqliteTable("news", {
  id: id(),
  slug: text("slug").notNull().unique(),
  title: text("title").notNull(),
  excerpt: text("excerpt").notNull().default(""),
  body: text("body").notNull(),
  published: integer("published", { mode: "boolean" }).notNull().default(true),
  publishedAt: integer("published_at", { mode: "timestamp" }).notNull().default(sql`(unixepoch())`),
});

export const albums = sqliteTable("albums", {
  id: id(),
  title: text("title").notNull(),
  description: text("description").notNull().default(""),
  date: integer("date", { mode: "timestamp" }).notNull().default(sql`(unixepoch())`),
  coverColor: text("cover_color").notNull().default("#0b2a5b"),
});

export const photos = sqliteTable("photos", {
  id: id(),
  albumId: integer("album_id").notNull().references(() => albums.id, { onDelete: "cascade" }),
  url: text("url").notNull().default(""), // empty = styled placeholder tile
  caption: text("caption").notNull().default(""),
});

export const contactMessages = sqliteTable("contact_messages", {
  id: id(),
  name: text("name").notNull(),
  email: text("email").notNull(),
  subject: text("subject").notNull().default(""),
  message: text("message").notNull(),
  handled: integer("handled", { mode: "boolean" }).notNull().default(false),
  createdAt: createdAt(),
});

// ---------- Mailing CRM ----------
export const contacts = sqliteTable(
  "contacts",
  {
    id: id(),
    email: text("email").notNull(),
    firstName: text("first_name").notNull().default(""),
    lastName: text("last_name").notNull().default(""),
    company: text("company").notNull().default(""),
    phone: text("phone").notNull().default(""),
    tags: text("tags", { mode: "json" }).$type<string[]>().notNull().default(sql`'[]'`),
    source: text("source").notNull().default("manual"), // manual | import | signup | event | contact-form | newsletter
    subscribed: integer("subscribed", { mode: "boolean" }).notNull().default(true),
    userId: integer("user_id").references(() => users.id, { onDelete: "set null" }),
    unsubscribeToken: text("unsubscribe_token").notNull(),
    createdAt: createdAt(),
  },
  (t) => [uniqueIndex("contacts_email_idx").on(t.email)],
);

export type SegmentRules = {
  tags?: string[]; // contact has ANY of these tags
  memberStatus?: ("active" | "expired" | "pending" | "cancelled" | "non-member")[];
  tierIds?: number[];
  sources?: string[];
};

export const segments = sqliteTable("segments", {
  id: id(),
  name: text("name").notNull(),
  description: text("description").notNull().default(""),
  rules: text("rules", { mode: "json" }).$type<SegmentRules>().notNull().default(sql`'{}'`),
  createdAt: createdAt(),
});

export const campaigns = sqliteTable("campaigns", {
  id: id(),
  name: text("name").notNull(),
  subject: text("subject").notNull(),
  body: text("body").notNull(), // plain text / light markdown, rendered into the email template
  segmentId: integer("segment_id").references(() => segments.id, { onDelete: "set null" }), // null = all subscribed
  status: text("status", { enum: ["draft", "sent"] }).notNull().default("draft"),
  sentAt: integer("sent_at", { mode: "timestamp" }),
  recipientCount: integer("recipient_count").notNull().default(0),
  createdAt: createdAt(),
});

export const campaignSends = sqliteTable("campaign_sends", {
  id: id(),
  campaignId: integer("campaign_id").notNull().references(() => campaigns.id, { onDelete: "cascade" }),
  contactId: integer("contact_id").notNull().references(() => contacts.id, { onDelete: "cascade" }),
  status: text("status", { enum: ["sent", "failed"] }).notNull(),
  providerRef: text("provider_ref"),
  createdAt: createdAt(),
});

// Every email the app sends (transactional + campaigns) is logged here.
export const emailLog = sqliteTable("email_log", {
  id: id(),
  to: text("to").notNull(),
  subject: text("subject").notNull(),
  html: text("html").notNull(),
  provider: text("provider").notNull(),
  providerRef: text("provider_ref"),
  status: text("status").notNull().default("sent"),
  createdAt: createdAt(),
});

export type User = typeof users.$inferSelect;
export type Member = typeof members.$inferSelect;
export type Tier = typeof tiers.$inferSelect;
export type Event = typeof events.$inferSelect;
export type Contact = typeof contacts.$inferSelect;
