using Ecuachamber.Web.Data;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Events;

public class IndexModel(AppDbContext db) : PageModel
{
    public List<ChamberEvent> Upcoming { get; set; } = [];
    public List<ChamberEvent> Past { get; set; } = [];

    public async Task OnGetAsync()
    {
        var now = DateTime.UtcNow;
        Upcoming = await db.Events.Where(e => e.Published && e.StartsAt >= now).OrderBy(e => e.StartsAt).ToListAsync();
        Past = await db.Events.Where(e => e.Published && e.StartsAt < now).OrderByDescending(e => e.StartsAt).Take(6).ToListAsync();
    }
}
