using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Crm;

public class SegmentsModel(AppDbContext db, CrmService crm) : AppPageModel
{
    public static readonly string[] Statuses = ["active", "expired", "pending", "cancelled", "non-member"];
    public static readonly string[] Sources = ["signup", "event", "newsletter", "contact-form", "import", "manual"];
    public List<(Segment Segment, int Count)> Segments { get; set; } = [];
    public List<Tier> Tiers { get; set; } = [];
    public List<string> Tags { get; set; } = [];

    public async Task OnGetAsync()
    {
        Tiers = (await db.Tiers.ToListAsync()).OrderByDescending(t => t.Price).ToList();
        Tags = await crm.AllTagsAsync();
        foreach (var s in await db.Segments.OrderByDescending(s => s.CreatedAt).ToListAsync())
            Segments.Add((s, (await crm.ResolveSegmentAsync(s.Rules)).Count));
    }

    public async Task<IActionResult> OnPostAsync(int id, string name, string? description, string? tags, List<string> statuses, List<int> tierIds, List<string> sources)
    {
        if (string.IsNullOrWhiteSpace(name)) { FlashError("Name is required."); return RedirectToPage(); }
        var s = id == 0 ? new Segment() : await db.Segments.FindAsync(id);
        if (s is null) return NotFound();
        if (id == 0) db.Segments.Add(s);
        s.Name = name.Trim(); s.Description = description ?? "";
        s.Rules = new SegmentRules { Tags = Fmt.Tags(tags), MemberStatuses = statuses, TierIds = tierIds, Sources = sources };
        await db.SaveChangesAsync();
        Flash("Segment saved.");
        return RedirectToPage();
    }
}
