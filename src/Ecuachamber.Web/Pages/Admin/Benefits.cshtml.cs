using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class BenefitsModel(AppDbContext db) : AppPageModel
{
    public List<Benefit> Benefits { get; set; } = [];
    public async Task OnGetAsync() => Benefits = await db.Benefits.OrderBy(b => b.Category).ToListAsync();

    public async Task<IActionResult> OnPostAsync(int id, string title, string? partner, string? category, string? description, string? code, string? url, int minLevel, bool active)
    {
        if (string.IsNullOrWhiteSpace(title)) { FlashError("Title is required."); return RedirectToPage(); }
        var b = id == 0 ? new Benefit() : await db.Benefits.FindAsync(id);
        if (b is null) return NotFound();
        if (id == 0) db.Benefits.Add(b);
        b.Title = title.Trim(); b.Partner = partner ?? ""; b.Category = string.IsNullOrWhiteSpace(category) ? "General" : category; b.Description = description ?? "";
        b.Code = code ?? ""; b.Url = url ?? ""; b.MinLevel = Math.Max(1, minLevel); b.Active = active;
        await db.SaveChangesAsync();
        Flash("Benefit saved.");
        return RedirectToPage();
    }
}
