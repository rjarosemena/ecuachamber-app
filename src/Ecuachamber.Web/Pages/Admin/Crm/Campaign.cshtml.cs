using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Crm;

public class CampaignModel(AppDbContext db, CrmService crm, EmailService email) : AppPageModel
{
    public Campaign Campaign { get; set; } = null!;
    public List<Segment> Segments { get; set; } = [];
    public List<Contact> Recipients { get; set; } = [];
    public string PreviewHtml { get; set; } = "";
    public int Failed { get; set; }

    public async Task<IActionResult> OnGetAsync(int id)
    {
        var c = await db.Campaigns.Include(x => x.Segment).FirstOrDefaultAsync(x => x.Id == id);
        if (c is null) return NotFound();
        Campaign = c;
        Segments = await db.Segments.ToListAsync();
        Recipients = await crm.ResolveSegmentAsync(c.Segment?.Rules);
        PreviewHtml = email.Render(CrmService.Personalize(c.Body, new Contact { FirstName = "Ana", Company = "Andes Imports" }), "#");
        Failed = await db.CampaignSends.CountAsync(s => s.CampaignId == id && !s.Success);
        return Page();
    }

    public async Task<IActionResult> OnPostSaveAsync(int id, string name, string subject, string body, int? segmentId)
    {
        var c = await db.Campaigns.FindAsync(id);
        if (c is null) return NotFound();
        if (c.Status == CampaignStatus.Sent) { FlashError("A sent campaign can't be edited."); return RedirectToPage(new { id }); }
        c.Name = name; c.Subject = subject; c.Body = body; c.SegmentId = segmentId;
        await db.SaveChangesAsync();
        Flash("Draft saved.");
        return RedirectToPage(new { id });
    }

    public async Task<IActionResult> OnPostSendAsync(int id)
    {
        try { Flash($"Campaign sent to {await crm.SendCampaignAsync(id)} recipient(s)."); }
        catch (InvalidOperationException e) { FlashError(e.Message); }
        return RedirectToPage(new { id });
    }
}
