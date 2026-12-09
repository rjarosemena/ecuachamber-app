using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Portal;

[RequireActiveMember]
public class DirectoryModel(AppDbContext db) : AppPageModel
{
    [BindProperty(SupportsGet = true)] public string? Q { get; set; }
    [BindProperty(SupportsGet = true)] public string? Industry { get; set; }
    public List<Member> Members { get; set; } = [];
    public List<string> Industries { get; set; } = [];

    public async Task OnGetAsync()
    {
        var all = await db.Members.Include(m => m.Tier).Include(m => m.User).Where(m => m.Status == MemberStatus.Active && m.ShowInDirectory).ToListAsync();
        Industries = all.Select(m => m.Industry).Where(i => i != "").Distinct().Order().ToList();
        Members = all.Where(m => (string.IsNullOrEmpty(Industry) || m.Industry == Industry) &&
                                 (string.IsNullOrEmpty(Q) || $"{m.CompanyName} {m.ContactName} {m.Industry} {m.City} {m.Bio}".Contains(Q, StringComparison.OrdinalIgnoreCase)))
            .OrderBy(m => m.DisplayName).ToList();
    }
}
