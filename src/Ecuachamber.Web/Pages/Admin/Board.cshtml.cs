using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class BoardModel(AppDbContext db) : AppPageModel
{
    public List<BoardPost> Posts { get; set; } = [];
    public async Task OnGetAsync() => Posts = await db.BoardPosts.Include(p => p.Member).OrderByDescending(p => p.CreatedAt).ToListAsync();

    public async Task<IActionResult> OnPostAsync(int id, PostStatus status)
    {
        if (await db.BoardPosts.FindAsync(id) is { } p) { p.Status = status; await db.SaveChangesAsync(); }
        return RedirectToPage();
    }
}
