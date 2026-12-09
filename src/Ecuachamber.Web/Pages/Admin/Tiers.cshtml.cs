using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class TiersModel(AppDbContext db) : AppPageModel
{
    public List<Tier> Tiers { get; set; } = [];
    public async Task OnGetAsync() => Tiers = (await db.Tiers.ToListAsync()).OrderByDescending(t => t.Price).ToList();

    public async Task<IActionResult> OnPostAsync(int id, string name, string? tagline, string? description, decimal price, string? features, int level, bool featured, bool active)
    {
        if (string.IsNullOrWhiteSpace(name)) { FlashError("Name is required."); return RedirectToPage(); }
        var t = id == 0 ? new Tier() : await db.Tiers.FindAsync(id);
        if (t is null) return NotFound();
        if (id == 0) { t.Slug = Fmt.Slugify(name); db.Tiers.Add(t); }
        t.Name = name.Trim(); t.Tagline = tagline ?? ""; t.Description = description ?? ""; t.Price = price;
        t.Features = Fmt.Lines(features); t.Level = Math.Max(1, level); t.Featured = featured; t.Active = active;
        await db.SaveChangesAsync();
        Flash($"Saved {t.Name}.");
        return RedirectToPage();
    }
}
