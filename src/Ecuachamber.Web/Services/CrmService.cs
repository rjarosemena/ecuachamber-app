using Ecuachamber.Web.Data;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.Options;

namespace Ecuachamber.Web.Services;

public class CrmService(AppDbContext db, EmailService email, IOptions<SiteOptions> site)
{
    /// <summary>Creates or updates a contact by email, merging tags. Does not overwrite filled fields with blanks.</summary>
    public async Task<Contact> UpsertContactAsync(string email, string? firstName = null, string? lastName = null, string? company = null,
        string? phone = null, IEnumerable<string>? tags = null, string source = "manual", string? userId = null, bool? subscribed = null)
    {
        email = email.Trim().ToLowerInvariant();
        var c = await db.Contacts.FirstOrDefaultAsync(x => x.Email == email);
        if (c is null)
        {
            c = new Contact { Email = email, Source = source, Subscribed = subscribed ?? true };
            db.Contacts.Add(c);
        }
        else if (subscribed is not null) c.Subscribed = subscribed.Value;
        if (!string.IsNullOrWhiteSpace(firstName)) c.FirstName = firstName.Trim();
        if (!string.IsNullOrWhiteSpace(lastName)) c.LastName = lastName.Trim();
        if (!string.IsNullOrWhiteSpace(company)) c.Company = company.Trim();
        if (!string.IsNullOrWhiteSpace(phone)) c.Phone = phone.Trim();
        if (userId is not null) c.UserId = userId;
        if (tags is not null) c.Tags = c.Tags.Union(tags.Select(t => t.ToLowerInvariant())).ToList();
        await db.SaveChangesAsync();
        return c;
    }

    /// <summary>Subscribed contacts matching a segment's rules (all subscribed contacts when rules is null).</summary>
    public async Task<List<Contact>> ResolveSegmentAsync(SegmentRules? rules)
    {
        var rows = await (from c in db.Contacts
                          where c.Subscribed
                          join m in db.Members on c.UserId equals m.UserId into mj
                          from m in mj.DefaultIfEmpty()
                          select new { c, Status = m == null ? (MemberStatus?)null : m.Status, TierId = m == null ? (int?)null : m.TierId })
                         .ToListAsync();
        if (rules is null) return rows.Select(r => r.c).ToList();
        return rows.Where(r =>
                (rules.Tags.Count == 0 || rules.Tags.Any(t => r.c.Tags.Contains(t))) &&
                (rules.Sources.Count == 0 || rules.Sources.Contains(r.c.Source)) &&
                (rules.MemberStatuses.Count == 0 || rules.MemberStatuses.Contains(r.Status?.ToString().ToLowerInvariant() ?? "non-member")) &&
                (rules.TierIds.Count == 0 || (r.TierId is int t && rules.TierIds.Contains(t))))
            .Select(r => r.c).ToList();
    }

    public static string Personalize(string body, Contact c) =>
        body.Replace("{{firstName}}", string.IsNullOrEmpty(c.FirstName) ? "friend" : c.FirstName).Replace("{{company}}", c.Company);

    public async Task<int> SendCampaignAsync(int campaignId)
    {
        var campaign = await db.Campaigns.Include(c => c.Segment).FirstOrDefaultAsync(c => c.Id == campaignId)
            ?? throw new InvalidOperationException("Campaign not found.");
        if (campaign.Status == CampaignStatus.Sent) throw new InvalidOperationException("This campaign was already sent.");
        var recipients = await ResolveSegmentAsync(campaign.Segment?.Rules);
        var sent = 0;
        foreach (var c in recipients)
        {
            var html = email.Render(Personalize(campaign.Body, c), $"{site.Value.BaseUrl}/Unsubscribe/{c.UnsubscribeToken}");
            var (ok, reference) = await email.SendAsync(c.Email, campaign.Subject, html);
            db.CampaignSends.Add(new CampaignSend { CampaignId = campaign.Id, ContactId = c.Id, Success = ok, ProviderRef = reference });
            if (ok) sent++;
        }
        campaign.Status = CampaignStatus.Sent;
        campaign.SentAt = DateTime.UtcNow;
        campaign.RecipientCount = sent;
        await db.SaveChangesAsync();
        return sent;
    }

    public async Task<List<string>> AllTagsAsync() =>
        (await db.Contacts.Select(c => c.Tags).ToListAsync()).SelectMany(t => t).Distinct().Order().ToList();
}
