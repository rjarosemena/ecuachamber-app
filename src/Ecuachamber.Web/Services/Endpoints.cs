using System.Text;
using System.Text.Json;
using Ecuachamber.Web.Data;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.Options;

namespace Ecuachamber.Web.Services;

public static class Endpoints
{
    public static void MapIntegrationEndpoints(this WebApplication app)
    {
        // Stripe webhook: on checkout.session.completed, fulfil the matching payment.
        app.MapPost("/api/webhooks/stripe", async (HttpRequest req, IOptions<PaymentOptions> opts, BillingService billing) =>
        {
            var payload = await new StreamReader(req.Body).ReadToEndAsync();
            if (!StripePaymentProvider.VerifySignature(payload, req.Headers["Stripe-Signature"], opts.Value.StripeWebhookSecret))
                return Results.BadRequest("Invalid signature");
            using var doc = JsonDocument.Parse(payload);
            var root = doc.RootElement;
            if (root.GetProperty("type").GetString() == "checkout.session.completed")
            {
                var obj = root.GetProperty("data").GetProperty("object");
                if (obj.GetProperty("payment_status").GetString() == "paid" && int.TryParse(obj.GetProperty("client_reference_id").GetString(), out var id))
                    await billing.MarkPaidAsync(id, "card");
            }
            return Results.Ok(new { received = true });
        }).DisableAntiforgery();

        // External scheduler entry point (the app also runs this daily by itself).
        app.MapGet("/api/cron/renewals", async (HttpRequest req, IOptions<IntegrationOptions> opts, BillingService billing) =>
        {
            var secret = opts.Value.CronSecret;
            if (string.IsNullOrEmpty(secret) || req.Headers.Authorization != $"Bearer {secret}") return Results.Unauthorized();
            return Results.Ok(await billing.RunRenewalJobAsync());
        });

        // Member-only handoff to a vendor app.
        app.MapGet("/Portal/Apps/Launch/{id:int}", async (int id, CurrentUser current, AppDbContext db, IOptions<IntegrationOptions> opts) =>
        {
            var user = await current.GetAsync();
            if (user is null) return Results.Redirect("/Account/Login?ReturnUrl=/Portal/Apps");
            var vendorApp = await db.VendorApps.FindAsync(id);
            if (vendorApp is null || !vendorApp.Active || await current.AccessLevelAsync() < vendorApp.MinLevel) return Results.Redirect("/Portal/Apps");
            db.AppLaunches.Add(new AppLaunch { VendorAppId = vendorApp.Id, UserId = user.Id });
            await db.SaveChangesAsync();
            var url = vendorApp.Url;
            if (vendorApp.AccessType == AppAccessType.Token)
                url += (url.Contains('?') ? "&" : "?") + "ec_token=" + Uri.EscapeDataString(VendorSso.CreateToken(user, vendorApp, opts.Value.VendorSsoSecret));
            return Results.Redirect(url);
        }).RequireAuthorization();

        // CSV exports for staff: ?type=members | contacts[&tag=] | attendees&eventId=
        app.MapGet("/Admin/Export", async (string type, string? tag, int? eventId, AppDbContext db) =>
        {
            string csv;
            if (type == "members")
            {
                var rows = await db.Members.Include(m => m.User).Include(m => m.Tier).ToListAsync();
                csv = Csv(["company", "contact", "email", "phone", "tier", "status", "joined", "expires", "industry", "city"],
                    rows.Select(m => new object?[] { m.CompanyName, m.ContactName, m.User.Email, m.Phone, m.Tier.Name, m.Status, m.JoinedAt?.ToString("yyyy-MM-dd"), m.ExpiresAt?.ToString("yyyy-MM-dd"), m.Industry, m.City }));
            }
            else if (type == "attendees" && eventId is int ev)
            {
                var rows = await db.Registrations.Where(r => r.EventId == ev).ToListAsync();
                csv = Csv(["name", "email", "company", "tickets", "amount", "status", "checked_in"],
                    rows.Select(r => new object?[] { r.Name, r.Email, r.Company, r.Tickets, r.Amount, r.Status, r.CheckedIn }));
            }
            else
            {
                var rows = (await db.Contacts.ToListAsync()).Where(c => string.IsNullOrEmpty(tag) || c.Tags.Contains(tag));
                csv = Csv(["email", "first_name", "last_name", "company", "phone", "tags", "source", "subscribed"],
                    rows.Select(c => new object?[] { c.Email, c.FirstName, c.LastName, c.Company, c.Phone, string.Join(';', c.Tags), c.Source, c.Subscribed }));
            }
            return Results.File(Encoding.UTF8.GetBytes(csv), "text/csv", $"{type}.csv");
        }).RequireAuthorization("Staff");
    }

    private static string Csv(string[] header, IEnumerable<object?[]> rows) =>
        string.Join("\n", new[] { header.Cast<object?>().ToArray() }.Concat(rows)
            .Select(r => string.Join(",", r.Select(v => "\"" + (v?.ToString() ?? "").Replace("\"", "\"\"") + "\""))));
}
