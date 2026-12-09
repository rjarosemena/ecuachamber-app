using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class MessagesModel(AppDbContext db) : AppPageModel
{
    public List<ContactMessage> Messages { get; set; } = [];
    public async Task OnGetAsync() => Messages = await db.ContactMessages.OrderByDescending(m => m.CreatedAt).ToListAsync();

    public async Task<IActionResult> OnPostAsync(int id, bool handled)
    {
        if (await db.ContactMessages.FindAsync(id) is { } m) { m.Handled = handled; await db.SaveChangesAsync(); }
        return RedirectToPage();
    }
}
