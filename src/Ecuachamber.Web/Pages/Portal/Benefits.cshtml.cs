using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Portal;

[RequireActiveMember]
public class BenefitsModel(AppDbContext db, CurrentUser current) : AppPageModel
{
    public List<Benefit> Benefits { get; set; } = [];
    public int Level { get; set; }

    public async Task OnGetAsync()
    {
        Level = await current.AccessLevelAsync();
        Benefits = await db.Benefits.Where(b => b.Active).OrderBy(b => b.MinLevel).ToListAsync();
    }
}
