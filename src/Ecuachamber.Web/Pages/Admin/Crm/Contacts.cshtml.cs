using System.ComponentModel.DataAnnotations;
using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Pages.Admin.Crm;

public class ContactsModel(AppDbContext db, CrmService crm) : AppPageModel
{
    [BindProperty(SupportsGet = true)] public string? Q { get; set; }
    [BindProperty(SupportsGet = true)] public string? Tag { get; set; }
    [BindProperty(SupportsGet = true)] public bool? Subscribed { get; set; }
    [BindProperty(SupportsGet = true)] public int? Edit { get; set; }
    public List<Contact> Contacts { get; set; } = [];
    public int Total { get; set; }
    public List<string> Tags { get; set; } = [];
    public Contact? Editing { get; set; }

    public async Task OnGetAsync()
    {
        var all = await db.Contacts.OrderByDescending(c => c.CreatedAt).ToListAsync();
        Total = all.Count;
        Tags = await crm.AllTagsAsync();
        Editing = all.FirstOrDefault(c => c.Id == Edit);
        Contacts = all.Where(c => (string.IsNullOrEmpty(Tag) || c.Tags.Contains(Tag)) && (Subscribed is null || c.Subscribed == Subscribed) &&
                                  (string.IsNullOrEmpty(Q) || $"{c.Email} {c.FirstName} {c.LastName} {c.Company}".Contains(Q, StringComparison.OrdinalIgnoreCase)))
            .Take(500).ToList();
    }

    public async Task<IActionResult> OnPostSaveAsync(int id, string email, string? firstName, string? lastName, string? company, string? phone, string? tags, bool subscribed)
    {
        if (id != 0 && await db.Contacts.FindAsync(id) is { } c)
        {
            c.FirstName = firstName ?? ""; c.LastName = lastName ?? ""; c.Company = company ?? ""; c.Phone = phone ?? ""; c.Tags = Fmt.Tags(tags); c.Subscribed = subscribed;
            await db.SaveChangesAsync();
        }
        else
        {
            if (!new EmailAddressAttribute().IsValid(email)) { FlashError("A valid email is required."); return RedirectToPage(); }
            await crm.UpsertContactAsync(email, firstName, lastName, company, phone, Fmt.Tags(tags), "manual", subscribed: subscribed);
        }
        Flash("Contact saved.");
        return RedirectToPage();
    }

    /// <summary>CSV: email, first_name, last_name, company, phone, tags (separated by ;). Header row optional; existing emails are updated.</summary>
    public async Task<IActionResult> OnPostImportAsync(IFormFile? file, string? csv, string? tags)
    {
        var text = csv ?? "";
        if (file is { Length: > 0 }) { using var r = new StreamReader(file.OpenReadStream()); text = await r.ReadToEndAsync(); }
        var extra = Fmt.Tags(tags);
        var n = 0;
        var check = new EmailAddressAttribute();
        foreach (var line in Fmt.Lines(text))
        {
            var cols = line.Split(',').Select(x => x.Trim().Trim('"')).ToArray();
            if (cols.Length == 0 || !check.IsValid(cols[0])) continue;
            string Col(int i) => cols.Length > i ? cols[i] : "";
            await crm.UpsertContactAsync(cols[0], Col(1), Col(2), Col(3), Col(4), Fmt.Tags(Col(5).Replace(';', ',')).Concat(extra), "import");
            n++;
        }
        if (n == 0) FlashError("No valid rows found. The first column must be an email address.");
        else Flash($"Imported {n} contact(s).");
        return RedirectToPage();
    }
}
