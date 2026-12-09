using Ecuachamber.Web.Data;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.Options;

namespace Ecuachamber.Web.Services;

public class BillingService(AppDbContext db, IPaymentProvider payments, EmailService email, CrmService crm, IOptions<SiteOptions> site)
{
    private string BaseUrl => site.Value.BaseUrl.TrimEnd('/');

    /// <summary>Creates a pending payment and returns where to send the payer.</summary>
    public async Task<string> StartCheckoutAsync(Payment payment, string customerEmail)
    {
        payment.Provider = payments.Name;
        db.Payments.Add(payment);
        await db.SaveChangesAsync();
        var sep = payment.ReturnPath.Contains('?') ? '&' : '?';
        var result = await payments.CreateCheckoutAsync(new CheckoutRequest(payment.Id, payment.Amount, payment.Description, customerEmail,
            $"{BaseUrl}{payment.ReturnPath}{sep}paid={payment.Id}", $"{BaseUrl}{payment.ReturnPath}"));
        payment.ProviderRef = result.ProviderRef;
        await db.SaveChangesAsync();
        return result.RedirectUrl;
    }

    /// <summary>
    /// Single fulfilment path for every payment (test checkout, Stripe webhook, or staff recording a check):
    /// activates/extends memberships, confirms event registrations and emails a receipt.
    /// </summary>
    public async Task<Payment?> MarkPaidAsync(int paymentId, string? method = null)
    {
        var p = await db.Payments.Include(x => x.User).FirstOrDefaultAsync(x => x.Id == paymentId);
        if (p is null || p.Status == PaymentStatus.Paid) return p;
        p.Status = PaymentStatus.Paid;
        p.PaidAt = DateTime.UtcNow;
        if (method is not null) p.Method = method;
        await db.SaveChangesAsync();

        if (p.Kind is PaymentKind.Membership or PaymentKind.Renewal && p.MemberId is int memberId)
            await ExtendMembershipAsync(memberId, p.TierId);
        if (p.Kind == PaymentKind.Event && p.RegistrationId is int regId)
            await ConfirmRegistrationAsync(regId);
        if (p.User is not null)
            await email.SendAsync(p.User.Email!, $"Receipt: {p.Description}", email.Render(
                $"Hi {p.User.FullName},\n\nThank you! We received your payment of **{Fmt.Money(p.Amount)}** for {p.Description}.\n\nReceipt #{p.Id} · {Fmt.Date(DateTime.UtcNow)}"));
        return p;
    }

    /// <summary>Activates or extends a membership one year from the later of today or the current expiry.</summary>
    public async Task ExtendMembershipAsync(int memberId, int? tierId = null)
    {
        var m = await db.Members.Include(x => x.User).FirstAsync(x => x.Id == memberId);
        var now = DateTime.UtcNow;
        var start = m.Status == MemberStatus.Active && m.ExpiresAt > now ? m.ExpiresAt.Value : now;
        m.Status = MemberStatus.Active;
        if (tierId is int t) m.TierId = t;
        m.JoinedAt ??= now;
        m.ExpiresAt = start.AddYears(1);
        m.LastReminderDays = null;
        await db.SaveChangesAsync();
        await crm.UpsertContactAsync(m.User.Email!, userId: m.UserId, tags: ["member"], source: "signup");
    }

    public async Task ConfirmRegistrationAsync(int registrationId)
    {
        var r = await db.Registrations.Include(x => x.Event).FirstOrDefaultAsync(x => x.Id == registrationId);
        if (r is null) return;
        r.Status = RegistrationStatus.Confirmed;
        await db.SaveChangesAsync();
        await email.SendAsync(r.Email, $"You're registered: {r.Event.Title}", email.Render(
            $"Hi {r.Name},\n\nYou're confirmed for **{r.Event.Title}** ({r.Tickets} ticket{(r.Tickets > 1 ? "s" : "")}).\n\nWhen: {Fmt.When(r.Event.StartsAt)}\nWhere: {r.Event.Location}\n\nSee you there!"));
    }

    public record RenewalResult(int Reminded, int Expired);

    /// <summary>
    /// Sends renewal reminders 30 and 7 days before expiry and marks lapsed memberships expired.
    /// Runs daily (RenewalBackgroundService), from GET /api/cron/renewals, or from Admin > Renewals.
    /// </summary>
    public async Task<RenewalResult> RunRenewalJobAsync()
    {
        var now = DateTime.UtcNow;
        int reminded = 0, expired = 0;
        var renewUrl = $"{BaseUrl}/Portal/Billing";

        var lapsed = await db.Members.Include(m => m.User).Where(m => m.Status == MemberStatus.Active && m.ExpiresAt <= now).ToListAsync();
        foreach (var m in lapsed)
        {
            m.Status = MemberStatus.Expired;
            m.LastReminderDays = 0;
            await db.SaveChangesAsync();
            await email.SendAsync(m.User.Email!, "Your chamber membership has expired", email.Render(
                $"Hi {m.User.FullName},\n\nYour membership expired on {Fmt.Date(m.ExpiresAt)}. Renew any time to restore access to member benefits, the directory and vendor apps:\n\n{renewUrl}"));
            expired++;
        }

        foreach (var days in new[] { 30, 7 })
        {
            var horizon = now.AddDays(days);
            var due = await db.Members.Include(m => m.User)
                .Where(m => m.Status == MemberStatus.Active && m.ExpiresAt > now && m.ExpiresAt <= horizon && (m.LastReminderDays == null || m.LastReminderDays > days))
                .ToListAsync();
            foreach (var m in due)
            {
                m.LastReminderDays = days;
                await db.SaveChangesAsync();
                await email.SendAsync(m.User.Email!, $"Your membership renews on {Fmt.Date(m.ExpiresAt)}", email.Render(
                    $"Hi {m.User.FullName},\n\nYour chamber membership expires on **{Fmt.Date(m.ExpiresAt)}**. Renew now to keep your benefits without interruption:\n\n{renewUrl}"));
                reminded++;
            }
        }
        return new RenewalResult(reminded, expired);
    }
}

/// <summary>Runs the renewal job once a day inside the app.</summary>
public class RenewalBackgroundService(IServiceScopeFactory scopes, IOptions<IntegrationOptions> opts, ILogger<RenewalBackgroundService> log) : BackgroundService
{
    protected override async Task ExecuteAsync(CancellationToken stoppingToken)
    {
        if (!opts.Value.RunRenewalsInBackground) return;
        using var timer = new PeriodicTimer(TimeSpan.FromHours(24));
        do
        {
            try
            {
                using var scope = scopes.CreateScope();
                var r = await scope.ServiceProvider.GetRequiredService<BillingService>().RunRenewalJobAsync();
                log.LogInformation("Renewal job: {Reminded} reminders, {Expired} expired", r.Reminded, r.Expired);
            }
            catch (Exception e) { log.LogError(e, "Renewal job failed"); }
        } while (await timer.WaitForNextTickAsync(stoppingToken));
    }
}
