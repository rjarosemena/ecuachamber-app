using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;

namespace Ecuachamber.Web.Pages;

public class NewsletterModel(CrmService crm) : PageModel
{
    public IActionResult OnGet() => Redirect("/");

    public async Task<IActionResult> OnPostAsync([FromForm] string? email)
    {
        if (!string.IsNullOrWhiteSpace(email) && new EmailAddressAttribute().IsValid(email))
            await crm.UpsertContactAsync(email, tags: ["newsletter"], source: "newsletter", subscribed: true);
        return Redirect("/?subscribed=1");
    }
}
