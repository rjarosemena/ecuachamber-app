using Ecuachamber.Web.Data;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages;

public class IndexModel(AppDbContext db) : PageModel
{
    public List<ChamberEvent> Upcoming { get; set; } = [];
    public List<NewsPost> Latest { get; set; } = [];
    public List<Tier> Tiers { get; set; } = [];
    public int ActiveMembers { get; set; }

    public async Task OnGetAsync()
    {
        var now = DateTime.UtcNow;
        Upcoming = await db.Events.Where(e => e.Published && e.StartsAt >= now).OrderBy(e => e.StartsAt).Take(3).ToListAsync();
        Latest = await db.News.Where(n => n.Published).OrderByDescending(n => n.PublishedAt).Take(3).ToListAsync();
        Tiers = (await db.Tiers.Where(t => t.Active).ToListAsync()).OrderByDescending(t => t.Price).ToList();
        ActiveMembers = await db.Members.CountAsync(m => m.Status == MemberStatus.Active);
    }
}
