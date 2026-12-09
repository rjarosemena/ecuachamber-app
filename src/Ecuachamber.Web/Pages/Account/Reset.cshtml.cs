using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;

namespace Ecuachamber.Web.Pages.Account;

public class ResetModel(UserManager<AppUser> users) : AppPageModel
{
    [BindProperty(SupportsGet = true)] public string Email { get; set; } = "";
    [BindProperty(SupportsGet = true)] public string Token { get; set; } = "";
    [BindProperty] public string Password { get; set; } = "";
    public void OnGet() { }

    public async Task<IActionResult> OnPostAsync()
    {
        var user = await users.FindByEmailAsync(Email);
        var result = user is null ? IdentityResult.Failed(new IdentityError { Description = "This reset link is not valid." })
            : await users.ResetPasswordAsync(user, Token, Password);
        if (result.Succeeded)
        {
            Flash("Password updated. You can log in now.");
            return Redirect("/Account/Login");
        }
        foreach (var e in result.Errors) ModelState.AddModelError("", e.Description == "Invalid token." ? "This reset link has expired or was already used." : e.Description);
        return Page();
    }
}
