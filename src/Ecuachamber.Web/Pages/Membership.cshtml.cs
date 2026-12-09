using Ecuachamber.Web.Data;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages;

public class MembershipModel(AppDbContext db) : PageModel
{
    public List<Tier> Tiers { get; set; } = [];
    public async Task OnGetAsync() => Tiers = (await db.Tiers.Where(t => t.Active).ToListAsync()).OrderByDescending(t => t.Price).ToList();
}
