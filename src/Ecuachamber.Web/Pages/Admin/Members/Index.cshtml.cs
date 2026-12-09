using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Members;

public class IndexModel(AppDbContext db, UserManager<AppUser> users, BillingService billing, CrmService crm) : AppPageModel
{
    [BindProperty(SupportsGet = true)] public string? Q { get; set; }
    [BindProperty(SupportsGet = true)] public MemberStatus? Status { get; set; }
    [BindProperty(SupportsGet = true)] public int? TierId { get; set; }
    public List<Member> Members { get; set; } = [];
    public List<Tier> Tiers { get; set; } = [];

    [BindProperty] public NewMemberInput New { get; set; } = new();
    public class NewMemberInput
    {
        [Required] public string Name { get; set; } = "";
        [Required, EmailAddress] public string Email { get; set; } = "";
        public string? CompanyName { get; set; }
        public string? Phone { get; set; }
        public string? Industry { get; set; }
        public string? City { get; set; }
        public int TierId { get; set; }
        public string? Password { get; set; }
        public bool Activate { get; set; } = true;
    }

    public async Task OnGetAsync()
    {
        Tiers = (await db.Tiers.ToListAsync()).OrderByDescending(t => t.Price).ToList();
        var q = db.Members.Include(m => m.User).Include(m => m.Tier).AsQueryable();
        if (Status is not null) q = q.Where(m => m.Status == Status);
        if (TierId is not null) q = q.Where(m => m.TierId == TierId);
        Members = (await q.OrderByDescending(m => m.CreatedAt).ToListAsync())
            .Where(m => string.IsNullOrEmpty(Q) || $"{m.CompanyName} {m.ContactName} {m.User.Email} {m.Industry}".Contains(Q, StringComparison.OrdinalIgnoreCase)).ToList();
    }

    /// <summary>Add a member by hand (paid by check, or migrated from another system).</summary>
    public async Task<IActionResult> OnPostCreateAsync()
    {
        if (!ModelState.IsValid) { FlashError("Name and a valid email are required."); return RedirectToPage(); }
        if (await users.FindByEmailAsync(New.Email) is not null) { FlashError("A user with that email already exists."); return RedirectToPage(); }
        var password = string.IsNullOrWhiteSpace(New.Password) ? $"Ec{Guid.NewGuid():N}"[..12] : New.Password;
        var user = new AppUser { UserName = New.Email.Trim(), Email = New.Email.Trim(), FullName = New.Name.Trim(), EmailConfirmed = true };
        var res = await users.CreateAsync(user, password);
        if (!res.Succeeded) { FlashError(string.Join(" ", res.Errors.Select(e => e.Description))); return RedirectToPage(); }
        var member = new Member
        {
            UserId = user.Id, TierId = New.TierId, ContactName = user.FullName, CompanyName = New.CompanyName ?? "", Phone = New.Phone ?? "",
            Industry = New.Industry ?? "", City = New.City ?? "",
        };
        db.Members.Add(member);
        await db.SaveChangesAsync();
        if (New.Activate) await billing.ExtendMembershipAsync(member.Id);
        await crm.UpsertContactAsync(user.Email, Fmt.FirstName(user.FullName), Fmt.LastName(user.FullName), member.CompanyName, member.Phone, ["member"], "manual", user.Id);
        Flash($"Created {user.FullName}. Temporary password: {password}");
        return RedirectToPage("Detail", new { id = member.Id });
    }
}
