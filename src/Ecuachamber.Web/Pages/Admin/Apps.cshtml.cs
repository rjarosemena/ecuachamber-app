using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class AppsModel(AppDbContext db) : AppPageModel
{
    public List<(VendorApp App, int Launches)> Apps { get; set; } = [];

    public async Task OnGetAsync() =>
        Apps = (await db.VendorApps.Select(a => new { a, n = a.Launches.Count }).ToListAsync()).Select(x => (x.a, x.n)).ToList();

    public async Task<IActionResult> OnPostAsync(int id, string name, string? vendor, string? description, string url, AppAccessType accessType, int minLevel, bool active)
    {
        if (string.IsNullOrWhiteSpace(name) || !Uri.TryCreate(url, UriKind.Absolute, out var u) || (u.Scheme != "https" && u.Scheme != "http"))
        {
            FlashError("Name and a full https:// URL are required.");
            return RedirectToPage();
        }
        var a = id == 0 ? new VendorApp() : await db.VendorApps.FindAsync(id);
        if (a is null) return NotFound();
        if (id == 0) db.VendorApps.Add(a);
        a.Name = name.Trim(); a.Vendor = vendor ?? ""; a.Description = description ?? ""; a.Url = url.Trim(); a.AccessType = accessType; a.MinLevel = Math.Max(1, minLevel); a.Active = active;
        await db.SaveChangesAsync();
        Flash("App saved.");
        return RedirectToPage();
    }
}
