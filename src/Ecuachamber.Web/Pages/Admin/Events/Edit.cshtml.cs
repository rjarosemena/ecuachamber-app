using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Events;

public class EditModel(AppDbContext db) : AppPageModel
{
    public ChamberEvent? Event { get; set; }
    public List<Registration> Registrations { get; set; } = [];

    [BindProperty] public ChamberEvent Input { get; set; } = new();
    [BindProperty] public DateTime? StartsLocal { get; set; }
    [BindProperty] public DateTime? EndsLocal { get; set; }

    public async Task<IActionResult> OnGetAsync(int? id)
    {
        if (id is null) return Page();
        Event = await db.Events.FindAsync(id);
        if (Event is null) return NotFound();
        Registrations = await db.Registrations.Where(r => r.EventId == id).OrderBy(r => r.Name).ToListAsync();
        return Page();
    }

    public async Task<IActionResult> OnPostSaveAsync(int? id)
    {
        if (string.IsNullOrWhiteSpace(Input.Title) || StartsLocal is null) { FlashError("Title and start date/time are required."); return RedirectToPage(new { id }); }
        var e = id is null ? new ChamberEvent() : await db.Events.FindAsync(id);
        if (e is null) return NotFound();
        e.Title = Input.Title.Trim();
        e.Slug = Fmt.Slugify(string.IsNullOrWhiteSpace(Input.Slug) ? Input.Title : Input.Slug);
        e.Summary = Input.Summary ?? ""; e.Description = Input.Description ?? ""; e.Location = Input.Location ?? "";
        e.StartsAt = Fmt.ToUtc(StartsLocal.Value); e.EndsAt = EndsLocal is { } end ? Fmt.ToUtc(end) : null;
        e.Capacity = Input.Capacity > 0 ? Input.Capacity : null;
        e.MemberPrice = Input.MemberPrice; e.PublicPrice = Input.PublicPrice; e.MembersOnly = Input.MembersOnly; e.Published = Input.Published;
        if (id is null) db.Events.Add(e);
        if (await db.Events.AnyAsync(x => x.Slug == e.Slug && x.Id != e.Id)) { FlashError("Another event already uses that URL slug."); return RedirectToPage(new { id }); }
        await db.SaveChangesAsync();
        Flash("Event saved.");
        return RedirectToPage(new { id = e.Id });
    }

    public async Task<IActionResult> OnPostCheckInAsync(int id, int regId)
    {
        if (await db.Registrations.FindAsync(regId) is { } r) { r.CheckedIn = !r.CheckedIn; await db.SaveChangesAsync(); }
        return RedirectToPage(new { id });
    }

    public async Task<IActionResult> OnPostStatusAsync(int id, int regId, RegistrationStatus status)
    {
        if (await db.Registrations.FindAsync(regId) is { } r) { r.Status = status; await db.SaveChangesAsync(); }
        return RedirectToPage(new { id });
    }
}
