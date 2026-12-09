using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;

namespace Ecuachamber.Web.Pages.Portal;

public class ProfileModel(AppDbContext db, CurrentUser currentUser, UserManager<AppUser> users, SignInManager<AppUser> signIn) : AppPageModel
{
    public AppUser Me { get; set; } = null!;
    [BindProperty] public ProfileInput Input { get; set; } = new();

    public class ProfileInput
    {
        public string FullName { get; set; } = "";
        public string? CompanyName { get; set; }
        public string? Industry { get; set; }
        public string? Phone { get; set; }
        public string? City { get; set; }
        public string? Website { get; set; }
        public string? Bio { get; set; }
        public bool ShowInDirectory { get; set; }
    }

    public async Task OnGetAsync()
    {
        Me = (await currentUser.GetAsync())!;
        var m = Me.Member;
        Input = new ProfileInput
        {
            FullName = Me.FullName, CompanyName = m?.CompanyName, Industry = m?.Industry, Phone = m?.Phone, City = m?.City,
            Website = m?.Website, Bio = m?.Bio, ShowInDirectory = m?.ShowInDirectory ?? true,
        };
    }

    public async Task<IActionResult> OnPostAsync()
    {
        Me = (await currentUser.GetAsync())!;
        if (Input.FullName.Trim().Length < 2) { FlashError("Please enter your name."); return RedirectToPage(); }
        Me.FullName = Input.FullName.Trim();
        if (Me.Member is { } m)
        {
            m.ContactName = Me.FullName;
            m.CompanyName = Input.CompanyName?.Trim() ?? "";
            m.Industry = Input.Industry?.Trim() ?? "";
            m.Phone = Input.Phone?.Trim() ?? "";
            m.City = Input.City?.Trim() ?? "";
            m.Website = Input.Website?.Trim() ?? "";
            m.Bio = (Input.Bio ?? "").Trim()[..Math.Min(1000, (Input.Bio ?? "").Trim().Length)];
            m.ShowInDirectory = Input.ShowInDirectory;
        }
        await db.SaveChangesAsync();
        Flash("Profile saved.");
        return RedirectToPage();
    }

    public async Task<IActionResult> OnPostPasswordAsync(string current, string password)
    {
        var me = (await currentUser.GetAsync())!;
        var result = await users.ChangePasswordAsync(me, current ?? "", password ?? "");
        if (result.Succeeded) { await signIn.RefreshSignInAsync(me); Flash("Password updated."); }
        else FlashError(string.Join(" ", result.Errors.Select(e => e.Code == "PasswordMismatch" ? "Current password is incorrect." : e.Description)));
        return RedirectToPage();
    }
}
