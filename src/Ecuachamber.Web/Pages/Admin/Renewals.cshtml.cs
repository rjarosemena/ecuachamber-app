using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class RenewalsModel(AppDbContext db, BillingService billing) : AppPageModel
{
    public List<Member> Upcoming { get; set; } = [];
    public List<Member> Lapsed { get; set; } = [];

    public async Task OnGetAsync()
    {
        var in60 = DateTime.UtcNow.AddDays(60);
        var q = db.Members.Include(m => m.User).Include(m => m.Tier);
        Upcoming = await q.Where(m => m.Status == MemberStatus.Active && m.ExpiresAt <= in60).OrderBy(m => m.ExpiresAt).ToListAsync();
        Lapsed = await q.Where(m => m.Status == MemberStatus.Expired || m.Status == MemberStatus.Pending).OrderBy(m => m.ExpiresAt).ToListAsync();
    }

    public async Task<IActionResult> OnPostRunAsync()
    {
        var r = await billing.RunRenewalJobAsync();
        Flash($"Renewal run complete: {r.Reminded} reminder(s) sent, {r.Expired} membership(s) marked expired.");
        return RedirectToPage();
    }
}
