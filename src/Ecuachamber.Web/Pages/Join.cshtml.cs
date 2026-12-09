using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages;

/// <summary>Membership signup: creates the account and a pending membership, then sends the person to checkout.</summary>
public class JoinModel(AppDbContext db, CurrentUser current, UserManager<AppUser> users, SignInManager<AppUser> signIn,
    CrmService crm, BillingService billing) : AppPageModel
{
    public List<Tier> Tiers { get; set; } = [];
    public AppUser? Me { get; set; }

    [BindProperty(SupportsGet = true)] public string? Tier { get; set; }
    [BindProperty] public JoinInput Input { get; set; } = new();

    public class JoinInput
    {
        [Display(Name = "Full name")] public string? Name { get; set; }
        [EmailAddress] public string? Email { get; set; }
        [DataType(DataType.Password)] public string? Password { get; set; }
        [Display(Name = "Company / organization")] public string? CompanyName { get; set; }
        public string? Industry { get; set; }
        public string? Phone { get; set; }
        public string? City { get; set; }
        public string? Website { get; set; }
    }

    private async Task LoadAsync()
    {
        Tiers = (await db.Tiers.Where(t => t.Active).ToListAsync()).OrderByDescending(t => t.Price).ToList();
        Me = await current.GetAsync();
        Tier ??= Tiers.FirstOrDefault(t => t.Featured)?.Slug;
    }

    public async Task OnGetAsync()
    {
        await LoadAsync();
        if (Me?.Member is { } m)
            Input = new JoinInput { CompanyName = m.CompanyName, Industry = m.Industry, Phone = m.Phone, City = m.City, Website = m.Website };
    }

    public async Task<IActionResult> OnPostAsync()
    {
        await LoadAsync();
        var tier = Tiers.FirstOrDefault(t => t.Slug == Tier);
        if (tier is null) ModelState.AddModelError("", "Please choose a membership tier.");

        var user = Me;
        if (user is null)
        {
            if (string.IsNullOrWhiteSpace(Input.Name) || Input.Name.Trim().Length < 2) ModelState.AddModelError("", "Please enter your full name.");
            if (string.IsNullOrWhiteSpace(Input.Email)) ModelState.AddModelError("", "Please enter your email.");
            if ((Input.Password ?? "").Length < 8) ModelState.AddModelError("", "Password must be at least 8 characters.");
            if (!ModelState.IsValid) return Page();
            if (await users.FindByEmailAsync(Input.Email!) is not null)
            {
                ModelState.AddModelError("", "An account with this email already exists. Please log in first, then choose your tier.");
                return Page();
            }
            user = new AppUser { UserName = Input.Email!.Trim(), Email = Input.Email.Trim(), FullName = Input.Name!.Trim() };
            var created = await users.CreateAsync(user, Input.Password!);
            if (!created.Succeeded)
            {
                foreach (var e in created.Errors) ModelState.AddModelError("", e.Description);
                return Page();
            }
            await signIn.SignInAsync(user, isPersistent: true);
        }
        if (!ModelState.IsValid) return Page();

        var member = await db.Members.FirstOrDefaultAsync(m => m.UserId == user.Id);
        if (member?.Status == MemberStatus.Active)
        {
            FlashError("You already have an active membership. Manage or upgrade it here.");
            return Redirect("/Portal/Billing");
        }
        if (member is null)
        {
            member = new Member { UserId = user.Id, ContactName = user.FullName };
            db.Members.Add(member);
        }
        member.TierId = tier!.Id;
        member.CompanyName = Input.CompanyName?.Trim() ?? member.CompanyName;
        member.Industry = Input.Industry?.Trim() ?? member.Industry;
        member.Phone = Input.Phone?.Trim() ?? member.Phone;
        member.City = Input.City?.Trim() ?? member.City;
        member.Website = Input.Website?.Trim() ?? member.Website;
        await db.SaveChangesAsync();

        await crm.UpsertContactAsync(user.Email!, Fmt.FirstName(user.FullName), Fmt.LastName(user.FullName), member.CompanyName, member.Phone,
            ["applicant"], "signup", user.Id);

        var url = await billing.StartCheckoutAsync(new Payment
        {
            UserId = user.Id, MemberId = member.Id, Kind = PaymentKind.Membership, Amount = tier.Price, TierId = tier.Id,
            Description = $"{tier.Name} membership (1 year)", ReturnPath = "/Portal?welcome=1",
        }, user.Email!);
        return Redirect(url);
    }
}
