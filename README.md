# Ecuachamber web app

Website, member portal, events, mailing CRM and admin for the Ecuadorian American Chamber of Commerce.
Built with **ASP.NET Core Razor Pages on .NET 10**, EF Core 10 and ASP.NET Core Identity.

## Run it

Requires the .NET 10 SDK.

```bash
dotnet run --project src/Ecuachamber.Web
# open http://localhost:5000
```

On first start the app creates `src/Ecuachamber.Web/data/ecuachamber.db` (SQLite), applies migrations and seeds demo data.
Delete that file to start over.

### Demo logins

| Role   | Email                          | Password      |
|--------|--------------------------------|---------------|
| Admin  | admin@ecuachamber.example      | ChangeMe123!  |
| Staff  | staff@ecuachamber.example      | ChangeMe123!  |
| Member | maria@andescoffee.example      | Member123!    |

The membership tiers and the chamber's address are real; every member, event, post and photo in the seed is fictional.
Turn the seed off with `Database:SeedDemoData=false` and change the admin password before going live.

## What's inside

- **Public site**: home, about, membership tiers, online signup with payment, events with registration, news, gallery, benefits, public directory, contact form, newsletter signup.
- **Member portal** (`/Portal`): dashboard, billing and renewal (early renewal, auto-renew), member benefits by tier, vendor apps (link or single sign-on token), member directory, needs and offers board, my events, profile and password.
- **Admin** (`/Admin`, staff and admins): KPIs, members, payments (online and offline), renewals, tiers, events with check-in, news, gallery uploads, benefits, vendor apps, board moderation, contact messages, email log, staff accounts, CSV exports.
- **Mailing CRM** (`/Admin/Crm`): contacts with tags and CSV import, rule-based segments (tags, member status, tier, source), campaigns with `{{firstName}}` and `{{company}}` merge fields, one-click unsubscribe.
- **Renewals**: a daily background job expires lapsed members and sends 30-day and 7-day reminders. It can also run from Admin > Renewals or `GET /api/cron/renewals` with `Authorization: Bearer <CronSecret>`.

## Integration points

Payments and email are mocked by default so everything works locally.

| Setting | Values | Notes |
|---|---|---|
| `Payments:Provider` | `Mock`, `Stripe` | Stripe uses Checkout. Set `StripeSecretKey` and `StripeWebhookSecret`, and point a webhook at `/api/webhooks/stripe` (`checkout.session.completed`). |
| `Email:Provider` | `Mock`, `Resend` | Set `ResendApiKey` and `From`. Every email is also logged in Admin > Emails. |
| `Integrations:VendorSsoSecret` | string | HS256 key used to sign the `ec_token` passed to Token-type vendor apps. Share it with the vendor. |
| `Integrations:CronSecret` | string | Required to call the cron endpoint. |
| `Site:BaseUrl` | URL | Used in links inside emails and payment redirects. |
| `Site:TimeZone` | IANA zone | Dates are stored in UTC and shown in this zone. |

All payment fulfilment goes through `BillingService.MarkPaidAsync`, and all email goes through `EmailService`, so adding another provider means implementing `IPaymentProvider` or `IEmailProvider`.

Use environment variables or user secrets for keys in production (for example `Payments__StripeSecretKey`).

## Database

SQLite is the default. For SQL Server set:

```json
"Database": { "Provider": "SqlServer" },
"ConnectionStrings": { "Default": "Server=...;Database=Ecuachamber;..." }
```

The included migration targets SQLite. For SQL Server, generate a fresh migration set against it:

```bash
dotnet tool restore
dotnet ef migrations add Initial --project src/Ecuachamber.Web -o Data/Migrations/SqlServer
```

Uploaded gallery photos go to `wwwroot/uploads`. On cloud hosting, move them to blob storage.

## Tests

```bash
dotnet test
```

Integration tests run the real app against a temporary SQLite database.
