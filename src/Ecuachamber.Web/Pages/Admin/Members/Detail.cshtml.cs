using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Members;

public class DetailModel(AppDbContext db, BillingService billing) : AppPageModel
{
    public Member Member { get; set; } = null!;
    public List<Tier> Tiers { get; set; } = [];
    public List<Payment> Payments { get; set; } = [];
    public int PostCount { get; set; }

    [BindProperty] public Member Edit { get; set; } = new();
    [BindProperty] public DateTime? JoinedLocal { get; set; }
    [BindProperty] public DateTime? ExpiresLocal { get; set; }

    private async Task<bool> LoadAsync(int id)
    {
        var m = await db.Members.Include(x => x.User).Include(x => x.Tier).FirstOrDefaultAsync(x => x.Id == id);
        if (m is null) return false;
        Member = m;
        Tiers = (await db.Tiers.ToListAsync()).OrderByDescending(t => t.Price).ToList();
        Payments = await db.Payments.Where(p => p.MemberId == id).OrderByDescending(p => p.CreatedAt).ToListAsync();
        PostCount = await db.BoardPosts.CountAsync(p => p.MemberId == id);
        return true;
    }

    public async Task<IActionResult> OnGetAsync(int id) => await LoadAsync(id) ? Page() : NotFound();

    public async Task<IActionResult> OnPostSaveAsync(int id)
    {
        var m = await db.Members.FindAsync(id);
        if (m is null) return NotFound();
        m.TierId = Edit.TierId; m.Status = Edit.Status;
        m.CompanyName = Edit.CompanyName ?? ""; m.ContactName = Edit.ContactName ?? ""; m.Phone = Edit.Phone ?? ""; m.Website = Edit.Website ?? "";
        m.Industry = Edit.Industry ?? ""; m.City = Edit.City ?? ""; m.Bio = Edit.Bio ?? ""; m.Notes = Edit.Notes ?? "";
        m.ShowInDirectory = Edit.ShowInDirectory; m.AutoRenew = Edit.AutoRenew;
        m.JoinedAt = JoinedLocal is { } j ? Fmt.ToUtc(j) : null;
        m.ExpiresAt = ExpiresLocal is { } e ? Fmt.ToUtc(e.AddHours(23).AddMinutes(59)) : null;
        await db.SaveChangesAsync();
        Flash("Member saved.");
        return RedirectToPage(new { id });
    }

    /// <summary>Record an offline payment (check, cash, Zelle, wire) and fulfil it like an online one.</summary>
    public async Task<IActionResult> OnPostPaymentAsync(int id, string kind, int tierId, decimal? amount, string method, string? description)
    {
        var m = await db.Members.FindAsync(id);
        if (m is null) return NotFound();
        var tier = await db.Tiers.FindAsync(tierId) ?? await db.Tiers.FindAsync(m.TierId);
        var other = kind == "other";
        var payKind = other ? PaymentKind.Other : m.JoinedAt is null ? PaymentKind.Membership : PaymentKind.Renewal;
        var p = new Payment
        {
            UserId = m.UserId, MemberId = m.Id, Kind = payKind, Amount = amount ?? tier!.Price, Provider = "manual", Method = method,
            TierId = other ? null : tier!.Id,
            Description = string.IsNullOrWhiteSpace(description) ? $"{tier!.Name} membership {(payKind == PaymentKind.Renewal ? "renewal " : "")}(1 year)" : description,
        };
        db.Payments.Add(p);
        await db.SaveChangesAsync();
        await billing.MarkPaidAsync(p.Id, method);
        Flash($"Recorded {Fmt.Money(p.Amount)} payment.{(other ? "" : " Membership extended one year.")}");
        return RedirectToPage(new { id });
    }
}
