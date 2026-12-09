using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

/// <summary>Admin only (see Program.cs). Staff manage members, events, content and the CRM; admins also edit tiers and roles.</summary>
public class StaffModel(AppDbContext db, UserManager<AppUser> users, CurrentUser current) : AppPageModel
{
    [BindProperty(SupportsGet = true)] public string? Q { get; set; }
    public List<(AppUser User, string Role)> Users { get; set; } = [];
    public string? MyId { get; set; }

    public async Task OnGetAsync()
    {
        MyId = (await current.GetAsync())?.Id;
        var roles = await (from ur in db.UserRoles join r in db.Roles on ur.RoleId equals r.Id select new { ur.UserId, r.Name }).ToListAsync();
        var all = await db.Users.OrderBy(u => u.FullName).ToListAsync();
        Users = all.Select(u => (u, roles.FirstOrDefault(r => r.UserId == u.Id)?.Name ?? "Member"))
            .Where(x => string.IsNullOrEmpty(Q) ? x.Item2 != "Member" : $"{x.u.FullName} {x.u.Email}".Contains(Q, StringComparison.OrdinalIgnoreCase))
            .ToList();
    }

    public async Task<IActionResult> OnPostAsync(string userId, string role)
    {
        var me = await current.GetAsync();
        var user = await users.FindByIdAsync(userId);
        if (user is null || user.Id == me?.Id) return RedirectToPage();
        await users.RemoveFromRolesAsync(user, [Roles.Admin, Roles.Staff]);
        if (role is Roles.Admin or Roles.Staff) await users.AddToRoleAsync(user, role);
        Flash($"{user.FullName} is now {role.ToLowerInvariant()}.");
        return RedirectToPage(new { Q });
    }
}
