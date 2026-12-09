using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class IndexModel(AppDbContext db) : AppPageModel
{
    public int Active, Pending, Expiring, Contacts, Unread;
    public decimal RevenueYtd;
    public List<(string Name, int Count)> ByTier = [];
    public List<Payment> RecentPayments = [];
    public List<(ChamberEvent Event, int Tickets)> Events = [];

    public async Task OnGetAsync()
    {
        var now = DateTime.UtcNow;
        var in30 = now.AddDays(30);
        var yearStart = Fmt.ToUtc(new DateTime(Fmt.ToLocal(now).Year, 1, 1));
        Active = await db.Members.CountAsync(m => m.Status == MemberStatus.Active);
        Pending = await db.Members.CountAsync(m => m.Status == MemberStatus.Pending);
        Expiring = await db.Members.CountAsync(m => m.Status == MemberStatus.Active && m.ExpiresAt <= in30);
        Contacts = await db.Contacts.CountAsync(c => c.Subscribed);
        Unread = await db.ContactMessages.CountAsync(m => !m.Handled);
        // SQLite can't SUM decimals server-side, so sum in memory (small table).
        RevenueYtd = (await db.Payments.Where(p => p.Status == PaymentStatus.Paid && p.PaidAt >= yearStart).Select(p => p.Amount).ToListAsync()).Sum();
        var tiers = await db.Tiers.Select(t => new { t.Name, t.Price, Count = db.Members.Count(m => m.TierId == t.Id && m.Status == MemberStatus.Active) }).ToListAsync();
        ByTier = tiers.OrderByDescending(t => t.Price).Select(t => (t.Name, t.Count)).ToList();
        RecentPayments = await db.Payments.OrderByDescending(p => p.CreatedAt).Take(6).ToListAsync();
        Events = (await db.Events.Where(e => e.StartsAt >= now).OrderBy(e => e.StartsAt).Take(5)
                .Select(e => new { e, Tickets = e.Registrations.Where(r => r.Status != RegistrationStatus.Cancelled).Sum(r => (int?)r.Tickets) ?? 0 }).ToListAsync())
            .Select(x => (x.e, x.Tickets)).ToList();
    }
}
