using Ecuachamber.Web.Data;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages;

public class UnsubscribeModel(AppDbContext db) : PageModel
{
    public Contact? Contact { get; set; }
    public bool Done { get; set; }

    public async Task OnGetAsync(string token) => Contact = await db.Contacts.FirstOrDefaultAsync(c => c.UnsubscribeToken == token);

    public async Task<IActionResult> OnPostAsync(string token)
    {
        Contact = await db.Contacts.FirstOrDefaultAsync(c => c.UnsubscribeToken == token);
        if (Contact is not null) { Contact.Subscribed = false; await db.SaveChangesAsync(); }
        Done = true;
        return Page();
    }
}
