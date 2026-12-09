using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Portal;

public class BillingModel(AppDbContext db, CurrentUser current, BillingService billing) : AppPageModel
{
    public AppUser Me { get; set; } = null!;
    public List<Tier> Tiers { get; set; } = [];
    public List<Payment> Payments { get; set; } = [];

    public async Task OnGetAsync()
    {
        Me = (await current.GetAsync())!;
        Tiers = (await db.Tiers.Where(t => t.Active).ToListAsync()).OrderByDescending(t => t.Price).ToList();
        Payments = await db.Payments.Where(p => p.UserId == Me.Id).OrderByDescending(p => p.CreatedAt).ToListAsync();
    }

    /// <summary>Renew, complete a pending signup, or change tier on renewal.</summary>
    public async Task<IActionResult> OnPostRenewAsync(int tierId)
    {
        var me = (await current.GetAsync())!;
        if (me.Member is null) return Redirect("/Membership");
        var tier = await db.Tiers.FirstOrDefaultAsync(t => t.Id == tierId && t.Active) ?? me.Member.Tier;
        var renewal = me.Member.JoinedAt is not null;
        var url = await billing.StartCheckoutAsync(new Payment
        {
            UserId = me.Id, MemberId = me.Member.Id, Kind = renewal ? PaymentKind.Renewal : PaymentKind.Membership, Amount = tier.Price, TierId = tier.Id,
            Description = $"{tier.Name} membership {(renewal ? "renewal " : "")}(1 year)", ReturnPath = "/Portal/Billing",
        }, me.Email!);
        return Redirect(url);
    }

    public async Task<IActionResult> OnPostAutoRenewAsync(bool autoRenew)
    {
        var me = (await current.GetAsync())!;
        if (me.Member is not null) { me.Member.AutoRenew = autoRenew; await db.SaveChangesAsync(); }
        Flash("Renewal preference saved.");
        return RedirectToPage();
    }
}
