using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Portal;

[RequireActiveMember]
public class AppsModel(AppDbContext db, CurrentUser current) : AppPageModel
{
    public List<VendorApp> Apps { get; set; } = [];
    public int Level { get; set; }

    public async Task OnGetAsync()
    {
        Level = await current.AccessLevelAsync();
        Apps = await db.VendorApps.Where(a => a.Active).ToListAsync();
    }
}
