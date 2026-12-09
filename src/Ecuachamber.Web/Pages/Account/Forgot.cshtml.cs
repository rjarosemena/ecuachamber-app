using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;
using Microsoft.Extensions.Options;

namespace Ecuachamber.Web.Pages.Account;

public class ForgotModel(UserManager<AppUser> users, EmailService email, IOptions<SiteOptions> site) : AppPageModel
{
    [BindProperty] public string Email { get; set; } = "";
    public void OnGet() { }

    public async Task<IActionResult> OnPostAsync()
    {
        var user = await users.FindByEmailAsync(Email.Trim());
        if (user is not null)
        {
            var token = await users.GeneratePasswordResetTokenAsync(user);
            var link = $"{site.Value.BaseUrl}/Account/Reset?email={Uri.EscapeDataString(user.Email!)}&token={Uri.EscapeDataString(token)}";
            await email.SendAsync(user.Email!, "Reset your password", email.Render(
                $"Hi {user.FullName},\n\nWe received a request to reset your password. Use this link within 24 hours:\n\n{link}\n\nIf you didn't ask for this, you can ignore this email."));
        }
        Flash("If that email has an account, we've sent a reset link.");
        return RedirectToPage();
    }
}
