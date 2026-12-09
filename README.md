# Ecuachamber — Ecuadorian American Chamber of Commerce web app

Public website, membership signup and renewals, member portal, events, gallery, mailing CRM and admin dashboard in one Next.js app.

## Quick start

```bash
npm install
cp .env.example .env        # defaults work as-is for local testing
npm run db:seed             # creates data/ecuachamber.db with demo content
npm run dev                 # http://localhost:3000
```

Demo logins (change or remove before going live):

| Role   | Email                          | Password      |
|--------|--------------------------------|---------------|
| Admin  | admin@ecuachamber.example      | ChangeMe123!  |
| Staff  | staff@ecuachamber.example      | ChangeMe123!  |
| Member | maria@andescoffee.example      | Member123!    |

`npm run db:reset` wipes and re-seeds the database.

## What's included

**Public site**: home, about, membership tiers, online signup (`/join`), events with registration, news, gallery, member benefits overview, public directory, contact form, newsletter signup, unsubscribe page.

**Member portal** (`/portal`): membership status and renewal reminders, renew or change tier, payment history and receipts, exclusive benefits (unlocked by tier level), vendor apps with signed sign-in handoff, full member directory with contact details, needs & offers board, my event registrations, profile/directory listing, password change.

**Admin** (`/admin`, staff and admin roles): dashboard KPIs, members (search, edit, manual add, record check/cash/Zelle payments, staff notes), renewals (expiring list + run reminder job), payments, tiers editor, events (create/edit, registrations, check-in, CSV export), needs & offers moderation, benefits, vendor apps, mailing CRM (contacts with tags, CSV import/export, dynamic segments, campaigns with preview and send), email log, news, gallery, contact inbox, staff roles.

## Architecture

- Next.js 16 (App Router, server components + server actions), TypeScript, Tailwind CSS 4
- Drizzle ORM. SQLite for development (`src/lib/db`); migrations in `drizzle/` run automatically on startup
- Auth: email/password (bcrypt), server-side sessions in the DB, httpOnly cookie. Roles: member, staff, admin
- `src/proxy.ts` redirects signed-out visitors away from `/portal` and `/admin`; layouts enforce roles and active membership

### Integration points

| Concern  | File | Today | Production |
|----------|------|-------|------------|
| Payments | `src/lib/integrations/payments.ts` | `mock`: built-in test checkout at `/pay/[id]` | `stripe`: Stripe Checkout + webhook at `/api/webhooks/stripe` |
| Email    | `src/lib/integrations/email.ts` | `mock`: stored in Admin > Email log | `resend` (or add SendGrid/SES/Postmark with the same interface) |
| Renewals | `src/lib/billing.ts` `runRenewalJob()` | Admin > Renewals button | Daily cron hitting `/api/cron/renewals` with `CRON_SECRET` |
| Vendor SSO | `src/app/portal/apps/[id]/launch/route.ts` | HS256 token in `?ec_token=` | Same, or OIDC/SAML per vendor |
| Photos   | Admin > Gallery (image URLs) | URLs | Add uploads via Vercel Blob / S3 |

All payments, whatever the source (test checkout, Stripe webhook, staff recording a check), are fulfilled by `markPaymentPaid()` in `src/lib/billing.ts`, which activates/extends memberships one year, confirms event registrations and emails a receipt.

### Database in production

The app awaits every query, so the driver can be swapped in `src/lib/db/index.ts`. Easiest path: Turso/libSQL (keeps this SQLite schema). For Postgres (e.g. Neon), port `schema.ts` to `drizzle-orm/pg-core` and regenerate migrations.

## Scripts

`dev`, `build`, `start`, `lint`, `typecheck`, `db:generate` (after schema changes), `db:seed`, `db:reset`.
