using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class GalleryModel(AppDbContext db, IWebHostEnvironment env) : AppPageModel
{
    private static readonly string[] AllowedExt = [".jpg", ".jpeg", ".png", ".webp", ".gif"];
    public List<Album> Albums { get; set; } = [];

    public async Task OnGetAsync() => Albums = await db.Albums.Include(a => a.Photos).OrderByDescending(a => a.Date).ToListAsync();

    public async Task<IActionResult> OnPostAlbumAsync(string title, string? description, DateTime? date, string? coverColor)
    {
        if (string.IsNullOrWhiteSpace(title)) { FlashError("Title is required."); return RedirectToPage(); }
        db.Albums.Add(new Album { Title = title.Trim(), Description = description ?? "", Date = date is { } d ? Fmt.ToUtc(d.AddHours(12)) : DateTime.UtcNow, CoverColor = coverColor ?? "#0b2a5b" });
        await db.SaveChangesAsync();
        Flash("Album created.");
        return RedirectToPage();
    }

    /// <summary>
    /// Uploads go to wwwroot/uploads (fine for a single server). On cloud hosting, swap this for
    /// Azure Blob Storage / S3 so files survive redeploys.
    /// </summary>
    public async Task<IActionResult> OnPostPhotosAsync(int albumId, List<IFormFile> files, string? urls)
    {
        var added = 0;
        var dir = Path.Combine(env.WebRootPath, "uploads", albumId.ToString());
        foreach (var f in files.Where(f => f.Length > 0))
        {
            var ext = Path.GetExtension(f.FileName).ToLowerInvariant();
            if (!AllowedExt.Contains(ext) || f.Length > 10_000_000) continue;
            Directory.CreateDirectory(dir);
            var name = $"{Guid.NewGuid():N}{ext}";
            await using (var s = System.IO.File.Create(Path.Combine(dir, name))) await f.CopyToAsync(s);
            db.Photos.Add(new Photo { AlbumId = albumId, Url = $"/uploads/{albumId}/{name}", Caption = Path.GetFileNameWithoutExtension(f.FileName) });
            added++;
        }
        foreach (var line in Fmt.Lines(urls))
        {
            var parts = line.Split('|', 2);
            if (!Uri.TryCreate(parts[0].Trim(), UriKind.Absolute, out var u) || u.Scheme != "https") continue;
            db.Photos.Add(new Photo { AlbumId = albumId, Url = u.ToString(), Caption = parts.Length > 1 ? parts[1].Trim() : "" });
            added++;
        }
        await db.SaveChangesAsync();
        if (added == 0) FlashError("No photos added. Use JPG, PNG, WebP or GIF files under 10 MB, or https:// image links.");
        else Flash($"Added {added} photo(s).");
        return RedirectToPage();
    }

    public async Task<IActionResult> OnPostDeletePhotoAsync(int id)
    {
        if (await db.Photos.FindAsync(id) is { } p) { db.Photos.Remove(p); await db.SaveChangesAsync(); }
        return RedirectToPage();
    }

    public async Task<IActionResult> OnPostDeleteAlbumAsync(int id)
    {
        if (await db.Albums.FindAsync(id) is { } a) { db.Albums.Remove(a); await db.SaveChangesAsync(); }
        Flash("Album deleted.");
        return RedirectToPage();
    }
}
