using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;

namespace Ecuachamber.Web.Pages.Pay;

/// <summary>Built-in TEST checkout used while Payments:Provider = Mock. With Stripe, payers go to Stripe Checkout instead.</summary>
public class MockModel(AppDbContext db, BillingService billing, IPaymentProvider provider) : AppPageModel
{
    public Payment Payment { get; set; } = null!;

    public async Task<IActionResult> OnGetAsync(int id)
    {
        var p = await db.Payments.FindAsync(id);
        if (p is null || p.Provider != "mock") return NotFound();
        Payment = p;
        return Page();
    }

    public async Task<IActionResult> OnPostAsync(int id, string outcome)
    {
        if (provider.Name != "mock") return NotFound();
        var p = await db.Payments.FindAsync(id);
        if (p is null || p.Provider != "mock" || p.Status != PaymentStatus.Pending) return Redirect("/");
        var sep = p.ReturnPath.Contains('?') ? '&' : '?';
        if (outcome == "fail")
        {
            p.Status = PaymentStatus.Failed;
            await db.SaveChangesAsync();
            return Redirect($"{p.ReturnPath}{sep}failed=1");
        }
        await billing.MarkPaidAsync(p.Id);
        return Redirect($"{p.ReturnPath}{sep}paid={p.Id}");
    }
}
