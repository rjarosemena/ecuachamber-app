using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Crm;

public class CampaignsModel(AppDbContext db) : AppPageModel
{
    public List<Campaign> Campaigns { get; set; } = [];
    public List<Segment> Segments { get; set; } = [];

    public async Task OnGetAsync()
    {
        Campaigns = await db.Campaigns.Include(c => c.Segment).OrderByDescending(c => c.CreatedAt).ToListAsync();
        Segments = await db.Segments.ToListAsync();
    }

    public async Task<IActionResult> OnPostAsync(string name, string subject, string body, int? segmentId)
    {
        if (string.IsNullOrWhiteSpace(name) || string.IsNullOrWhiteSpace(subject) || string.IsNullOrWhiteSpace(body))
        {
            FlashError("Name, subject and body are required.");
            return RedirectToPage();
        }
        var c = new Campaign { Name = name.Trim(), Subject = subject.Trim(), Body = body, SegmentId = segmentId };
        db.Campaigns.Add(c);
        await db.SaveChangesAsync();
        return RedirectToPage("Campaign", new { id = c.Id });
    }
}
