using System.Security.Cryptography;
using System.Text;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.DependencyInjection;

namespace Ecuachamber.Tests;

public class ServiceTests(AppFactory factory) : IClassFixture<AppFactory>
{
    private (IServiceScope Scope, AppDbContext Db) Scope()
    {
        _ = factory.Server; // ensure app (and seed) has started
        var scope = factory.Services.CreateScope();
        return (scope, scope.ServiceProvider.GetRequiredService<AppDbContext>());
    }

    private static async Task<Member> NewMember(AppDbContext db, MemberStatus status, DateTime? expires)
    {
        var user = new AppUser { UserName = $"{Guid.NewGuid():N}@test.example", Email = $"{Guid.NewGuid():N}@test.example", FullName = "Test User" };
        db.Users.Add(user);
        var tier = await db.Tiers.FirstAsync(t => t.Slug == "empresarial");
        var m = new Member { UserId = user.Id, TierId = tier.Id, ContactName = "Test User", Status = status, ExpiresAt = expires, JoinedAt = expires?.AddYears(-1) };
        db.Members.Add(m);
        await db.SaveChangesAsync();
        return m;
    }

    [Fact]
    public async Task Paying_a_pending_membership_activates_it_for_one_year_and_sends_receipt()
    {
        var (scope, db) = Scope();
        using var _ = scope;
        var billing = scope.ServiceProvider.GetRequiredService<BillingService>();
        var m = await NewMember(db, MemberStatus.Pending, null);
        var url = await billing.StartCheckoutAsync(new Payment { UserId = m.UserId, MemberId = m.Id, Kind = PaymentKind.Membership, Amount = 450, TierId = m.TierId, Description = "test" }, "x@test.example");
        Assert.StartsWith("/Pay/", url);
        var paymentId = int.Parse(url.Split('/')[2]);

        await billing.MarkPaidAsync(paymentId);

        await db.Entry(m).ReloadAsync();
        Assert.Equal(MemberStatus.Active, m.Status);
        Assert.InRange((m.ExpiresAt!.Value - DateTime.UtcNow).TotalDays, 364, 367);
        var user = await db.Users.FindAsync(m.UserId);
        Assert.True(await db.EmailLog.AnyAsync(e => e.To == user!.Email && e.Subject.StartsWith("Receipt")));
        // Paying twice does nothing more
        var expires = m.ExpiresAt;
        await billing.MarkPaidAsync(paymentId);
        await db.Entry(m).ReloadAsync();
        Assert.Equal(expires, m.ExpiresAt);
    }

    [Fact]
    public async Task Early_renewal_extends_from_current_expiry()
    {
        var (scope, db) = Scope();
        using var _ = scope;
        var billing = scope.ServiceProvider.GetRequiredService<BillingService>();
        var expiry = DateTime.UtcNow.AddDays(20);
        var m = await NewMember(db, MemberStatus.Active, expiry);
        await billing.ExtendMembershipAsync(m.Id);
        await db.Entry(m).ReloadAsync();
        Assert.Equal(expiry.AddYears(1), m.ExpiresAt!.Value, TimeSpan.FromSeconds(1));
    }

    [Fact]
    public async Task Renewal_job_reminds_once_and_expires_lapsed_members()
    {
        var (scope, db) = Scope();
        using var _ = scope;
        var billing = scope.ServiceProvider.GetRequiredService<BillingService>();
        var soon = await NewMember(db, MemberStatus.Active, DateTime.UtcNow.AddDays(5));
        var lapsed = await NewMember(db, MemberStatus.Active, DateTime.UtcNow.AddDays(-1));

        await billing.RunRenewalJobAsync();
        await db.Entry(soon).ReloadAsync();
        await db.Entry(lapsed).ReloadAsync();
        Assert.Equal(7, soon.LastReminderDays);
        Assert.Equal(MemberStatus.Expired, lapsed.Status);

        var second = await billing.RunRenewalJobAsync();
        Assert.Equal(0, second.Reminded);
        Assert.Equal(0, second.Expired);
    }

    [Fact]
    public async Task Segments_filter_by_member_status()
    {
        var (scope, db) = Scope();
        using var _ = scope;
        var crm = scope.ServiceProvider.GetRequiredService<CrmService>();
        var nonMembers = await crm.ResolveSegmentAsync(new SegmentRules { MemberStatuses = ["non-member"] });
        Assert.Contains(nonMembers, c => c.Email == "ana.lopez@example.com");
        Assert.DoesNotContain(nonMembers, c => c.Email == "maria@andescoffee.example");
        var expired = await crm.ResolveSegmentAsync(new SegmentRules { MemberStatuses = ["expired"] });
        Assert.Contains(expired, c => c.Email == "sofia@rosasec.example");
    }

    [Fact]
    public void Stripe_signature_is_verified()
    {
        const string secret = "whsec_test";
        const string payload = "{\"type\":\"checkout.session.completed\"}";
        var t = DateTimeOffset.UtcNow.ToUnixTimeSeconds();
        var sig = Convert.ToHexStringLower(HMACSHA256.HashData(Encoding.UTF8.GetBytes(secret), Encoding.UTF8.GetBytes($"{t}.{payload}")));
        Assert.True(StripePaymentProvider.VerifySignature(payload, $"t={t},v1={sig}", secret));
        Assert.False(StripePaymentProvider.VerifySignature(payload + " ", $"t={t},v1={sig}", secret));
        Assert.False(StripePaymentProvider.VerifySignature(payload, $"t={t - 3600},v1={sig}", secret));
    }
}
