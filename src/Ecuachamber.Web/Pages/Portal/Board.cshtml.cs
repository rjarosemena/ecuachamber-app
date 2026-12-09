using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Portal;

[RequireActiveMember]
public class BoardModel(AppDbContext db, CurrentUser current) : AppPageModel
{
    public static readonly string[] Categories = ["General", "Suppliers", "Services", "Hiring", "Partnerships", "Import/Export", "Real estate", "Financing"];

    [BindProperty(SupportsGet = true)] public string? Type { get; set; }
    public List<BoardPost> Posts { get; set; } = [];
    public int? MyMemberId { get; set; }

    [BindProperty] public PostType NewType { get; set; }
    [BindProperty] public string NewCategory { get; set; } = "General";
    [BindProperty, Required, StringLength(120, MinimumLength = 4)] public string NewTitle { get; set; } = "";
    [BindProperty, Required, StringLength(2000, MinimumLength = 10)] public string NewBody { get; set; } = "";

    private async Task LoadAsync()
    {
        MyMemberId = (await current.GetAsync())?.Member?.Id;
        var q = db.BoardPosts.Include(p => p.Member).ThenInclude(m => m.User).Where(p => p.Status != PostStatus.Hidden);
        if (Enum.TryParse<PostType>(Type, true, out var t)) q = q.Where(p => p.Type == t);
        Posts = await q.OrderByDescending(p => p.CreatedAt).ToListAsync();
    }

    public async Task OnGetAsync() => await LoadAsync();

    public async Task<IActionResult> OnPostCreateAsync()
    {
        var me = await current.GetAsync();
        if (me?.Member is null) { FlashError("Only members can post."); return RedirectToPage(); }
        if (!ModelState.IsValid)
        {
            await LoadAsync();
            return Page();
        }
        db.BoardPosts.Add(new BoardPost { MemberId = me.Member.Id, Type = NewType, Category = NewCategory, Title = NewTitle.Trim(), Body = NewBody.Trim() });
        await db.SaveChangesAsync();
        Flash("Posted! Other members can now see it.");
        return RedirectToPage();
    }

    public async Task<IActionResult> OnPostCloseAsync(int id)
    {
        var me = await current.GetAsync();
        var post = await db.BoardPosts.FirstOrDefaultAsync(p => p.Id == id && p.MemberId == me!.Member!.Id);
        if (post is not null) { post.Status = PostStatus.Closed; await db.SaveChangesAsync(); }
        return RedirectToPage();
    }
}
