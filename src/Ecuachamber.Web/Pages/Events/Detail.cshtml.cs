using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Events;

public class DetailModel(AppDbContext db, CurrentUser current, CrmService crm, BillingService billing) : AppPageModel
{
    public ChamberEvent Event { get; set; } = null!;
    public AppUser? Me { get; set; }
    public bool IsMember { get; set; }
    public int? Remaining { get; set; }
    public Registration? Registered { get; set; }
    public bool Closed => Event.StartsAt < DateTime.UtcNow;
    public decimal Price => IsMember ? Event.MemberPrice : Event.PublicPrice;

    [BindProperty, Required] public string Name { get; set; } = "";
    [BindProperty, Required, EmailAddress] public string Email { get; set; } = "";
    [BindProperty] public string? Company { get; set; }
    [BindProperty, Range(1, 10)] public int Tickets { get; set; } = 1;

    private async Task<bool> LoadAsync(string slug)
    {
        var ev = await db.Events.FirstOrDefaultAsync(e => e.Slug == slug && e.Published);
        if (ev is null) return false;
        Event = ev;
        Me = await current.GetAsync();
        IsMember = Me?.Member?.Status == MemberStatus.Active;
        if (ev.Capacity is int cap)
            Remaining = Math.Max(0, cap - await db.Registrations.Where(r => r.EventId == ev.Id && r.Status != RegistrationStatus.Cancelled).SumAsync(r => r.Tickets));
        return true;
    }

    public async Task<IActionResult> OnGetAsync(string slug, int? registered)
    {
        if (!await LoadAsync(slug)) return NotFound();
        if (registered is int id) Registered = await db.Registrations.FirstOrDefaultAsync(r => r.Id == id && r.EventId == Event.Id);
        Name = Me?.FullName ?? "";
        Email = Me?.Email ?? "";
        Company = Me?.Member?.CompanyName;
        return Page();
    }

    public async Task<IActionResult> OnPostAsync(string slug)
    {
        if (!await LoadAsync(slug)) return NotFound();
        if (Closed) ModelState.AddModelError("", "Registration for this event has closed.");
        if (Event.MembersOnly && !IsMember) ModelState.AddModelError("", "This event is for active members. Please log in or join the chamber.");
        if (Remaining is int left && Tickets > left) ModelState.AddModelError("", $"Sorry, only {left} seats remain.");
        if (!ModelState.IsValid) return Page();

        var reg = new Registration
        {
            EventId = Event.Id, UserId = Me?.Id, Name = Name.Trim(), Email = Email.Trim().ToLowerInvariant(), Company = Company?.Trim() ?? "",
            Tickets = Tickets, Amount = Price * Tickets,
        };
        db.Registrations.Add(reg);
        await db.SaveChangesAsync();
        await crm.UpsertContactAsync(reg.Email, Fmt.FirstName(reg.Name), Fmt.LastName(reg.Name), reg.Company, tags: [$"event:{Event.Slug}"], source: "event", userId: Me?.Id);

        var back = $"/Events/{Event.Slug}?registered={reg.Id}";
        if (reg.Amount == 0)
        {
            await billing.ConfirmRegistrationAsync(reg.Id);
            return Redirect(back);
        }
        var url = await billing.StartCheckoutAsync(new Payment
        {
            UserId = Me?.Id, MemberId = Me?.Member?.Id, Kind = PaymentKind.Event, Amount = reg.Amount, RegistrationId = reg.Id,
            Description = $"{Event.Title} ({Tickets} ticket{(Tickets > 1 ? "s" : "")})", ReturnPath = back,
        }, reg.Email);
        return Redirect(url);
    }
}
