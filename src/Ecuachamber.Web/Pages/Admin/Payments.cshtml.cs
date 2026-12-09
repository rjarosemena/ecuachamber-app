using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin;

public class PaymentsModel(AppDbContext db, BillingService billing) : AppPageModel
{
    [BindProperty(SupportsGet = true)] public PaymentStatus? Status { get; set; }
    [BindProperty(SupportsGet = true)] public PaymentKind? Kind { get; set; }
    public List<Payment> Payments { get; set; } = [];

    public async Task OnGetAsync()
    {
        var q = db.Payments.Include(p => p.User).AsQueryable();
        if (Status is not null) q = q.Where(p => p.Status == Status);
        if (Kind is not null) q = q.Where(p => p.Kind == Kind);
        Payments = await q.OrderByDescending(p => p.CreatedAt).ToListAsync();
    }

    public async Task<IActionResult> OnPostSetAsync(int id, PaymentStatus newStatus)
    {
        if (newStatus == PaymentStatus.Paid) await billing.MarkPaidAsync(id, "manual");
        else if (await db.Payments.FindAsync(id) is { } p) { p.Status = newStatus; await db.SaveChangesAsync(); }
        Flash($"Payment #{id} marked {newStatus.ToString().ToLowerInvariant()}.");
        return RedirectToPage(new { Status, Kind });
    }
}
