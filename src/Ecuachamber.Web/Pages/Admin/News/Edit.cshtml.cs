using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.News;

public class EditModel(AppDbContext db) : AppPageModel
{
    public NewsPost? Post { get; set; }

    public async Task<IActionResult> OnGetAsync(int? id)
    {
        if (id is null) return Page();
        Post = await db.News.FindAsync(id);
        return Post is null ? NotFound() : Page();
    }

    public async Task<IActionResult> OnPostSaveAsync(int? id, string title, string? slug, string? excerpt, string body, DateTime? date, bool published)
    {
        if (string.IsNullOrWhiteSpace(title) || string.IsNullOrWhiteSpace(body)) { FlashError("Title and body are required."); return RedirectToPage(new { id }); }
        var n = id is null ? new NewsPost() : await db.News.FindAsync(id);
        if (n is null) return NotFound();
        n.Title = title.Trim(); n.Slug = Fmt.Slugify(string.IsNullOrWhiteSpace(slug) ? title : slug); n.Excerpt = excerpt ?? ""; n.Body = body;
        n.PublishedAt = date is { } d ? Fmt.ToUtc(d.AddHours(9)) : n.PublishedAt; n.Published = published;
        if (id is null) db.News.Add(n);
        if (await db.News.AnyAsync(x => x.Slug == n.Slug && x.Id != n.Id)) { FlashError("Another article already uses that URL slug."); return RedirectToPage(new { id }); }
        await db.SaveChangesAsync();
        Flash("Article saved.");
        return RedirectToPage(new { id = n.Id });
    }

    public async Task<IActionResult> OnPostDeleteAsync(int id)
    {
        if (await db.News.FindAsync(id) is { } n) { db.News.Remove(n); await db.SaveChangesAsync(); }
        Flash("Article deleted.");
        return Redirect("/Admin/News");
    }
}
