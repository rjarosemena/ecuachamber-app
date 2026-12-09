using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;

namespace Ecuachamber.Web.Pages;

public class ContactModel(AppDbContext db, CrmService crm) : AppPageModel
{
    [BindProperty, Required] public string Name { get; set; } = "";
    [BindProperty, Required, EmailAddress] public string Email { get; set; } = "";
    [BindProperty] public string? Subject { get; set; }
    [BindProperty, Required, MinLength(5)] public string Message { get; set; } = "";

    public void OnGet() { }

    public async Task<IActionResult> OnPostAsync()
    {
        if (!ModelState.IsValid) return Page();
        db.ContactMessages.Add(new ContactMessage { Name = Name.Trim(), Email = Email.Trim(), Subject = Subject?.Trim() ?? "", Message = Message.Trim() });
        await db.SaveChangesAsync();
        await crm.UpsertContactAsync(Email, Fmt.FirstName(Name), Fmt.LastName(Name), tags: ["inquiry"], source: "contact-form", subscribed: false);
        Flash("Thank you! Our team will get back to you within one business day.");
        return RedirectToPage();
    }
}
