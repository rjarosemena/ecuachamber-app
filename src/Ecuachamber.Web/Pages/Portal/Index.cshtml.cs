using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Portal;

public class IndexModel(AppDbContext db, CurrentUser current) : AppPageModel
{
    public AppUser Me { get; set; } = null!;
    public List<ChamberEvent> Events { get; set; } = [];
    public List<BoardPost> Posts { get; set; } = [];

    public async Task OnGetAsync()
    {
        Me = (await current.GetAsync())!;
        var now = DateTime.UtcNow;
        Events = await db.Events.Where(e => e.Published && e.StartsAt >= now).OrderBy(e => e.StartsAt).Take(3).ToListAsync();
        Posts = await db.BoardPosts.Include(p => p.Member).Where(p => p.Status == PostStatus.Open).OrderByDescending(p => p.CreatedAt).Take(4).ToListAsync();
    }
}
