using Microsoft.AspNetCore.Identity;

namespace Ecuachamber.Web.Data;

public static class Roles
{
    public const string Admin = "Admin";
    public const string Staff = "Staff";
}

public class AppUser : IdentityUser
{
    public string FullName { get; set; } = "";
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
    public Member? Member { get; set; }
}

// ---------- Membership ----------
public class Tier
{
    public int Id { get; set; }
    public string Slug { get; set; } = "";
    public string Name { get; set; } = "";
    public string Tagline { get; set; } = "";
    public string Description { get; set; } = "";
    public decimal Price { get; set; }
    /// <summary>Benefit bullets shown on the pricing page.</summary>
    public List<string> Features { get; set; } = [];
    /// <summary>Higher level unlocks more benefits and vendor apps.</summary>
    public int Level { get; set; } = 1;
    public bool Featured { get; set; }
    public bool Active { get; set; } = true;
}

public enum MemberStatus { Pending, Active, Expired, Cancelled }

public class Member
{
    public int Id { get; set; }
    public string UserId { get; set; } = "";
    public AppUser User { get; set; } = null!;
    public int TierId { get; set; }
    public Tier Tier { get; set; } = null!;
    public MemberStatus Status { get; set; } = MemberStatus.Pending;
    public string CompanyName { get; set; } = "";
    public string ContactName { get; set; } = "";
    public string Phone { get; set; } = "";
    public string Website { get; set; } = "";
    public string Industry { get; set; } = "";
    public string City { get; set; } = "";
    public string Bio { get; set; } = "";
    public bool ShowInDirectory { get; set; } = true;
    public bool AutoRenew { get; set; }
    public DateTime? JoinedAt { get; set; }
    public DateTime? ExpiresAt { get; set; }
    /// <summary>Last renewal reminder sent (30, 7 or 0 = expired notice).</summary>
    public int? LastReminderDays { get; set; }
    /// <summary>Staff-only notes.</summary>
    public string Notes { get; set; } = "";
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    public string DisplayName => string.IsNullOrWhiteSpace(CompanyName) ? ContactName : CompanyName;
}

public enum PaymentKind { Membership, Renewal, Event, Other }
public enum PaymentStatus { Pending, Paid, Failed, Refunded }

public class Payment
{
    public int Id { get; set; }
    public string? UserId { get; set; }
    public AppUser? User { get; set; }
    public int? MemberId { get; set; }
    public Member? Member { get; set; }
    public PaymentKind Kind { get; set; }
    public string Description { get; set; } = "";
    public decimal Amount { get; set; }
    public PaymentStatus Status { get; set; } = PaymentStatus.Pending;
    public string Method { get; set; } = "card";
    public string Provider { get; set; } = "mock";
    public string? ProviderRef { get; set; }
    /// <summary>What to fulfil when paid.</summary>
    public int? TierId { get; set; }
    public int? RegistrationId { get; set; }
    public string ReturnPath { get; set; } = "/Portal";
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
    public DateTime? PaidAt { get; set; }
}

// ---------- Member-only resources ----------
public class Benefit
{
    public int Id { get; set; }
    public string Title { get; set; } = "";
    public string Partner { get; set; } = "";
    public string Category { get; set; } = "General";
    public string Description { get; set; } = "";
    public string Code { get; set; } = "";
    public string Url { get; set; } = "";
    public int MinLevel { get; set; } = 1;
    public bool Active { get; set; } = true;
}

public enum AppAccessType { Link, Token }

public class VendorApp
{
    public int Id { get; set; }
    public string Name { get; set; } = "";
    public string Vendor { get; set; } = "";
    public string Description { get; set; } = "";
    public string Url { get; set; } = "";
    public AppAccessType AccessType { get; set; } = AppAccessType.Link;
    public int MinLevel { get; set; } = 1;
    public bool Active { get; set; } = true;
    public List<AppLaunch> Launches { get; set; } = [];
}

public class AppLaunch
{
    public int Id { get; set; }
    public int VendorAppId { get; set; }
    public string UserId { get; set; } = "";
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

public enum PostType { Need, Offer }
public enum PostStatus { Open, Closed, Hidden }

public class BoardPost
{
    public int Id { get; set; }
    public int MemberId { get; set; }
    public Member Member { get; set; } = null!;
    public PostType Type { get; set; }
    public string Title { get; set; } = "";
    public string Body { get; set; } = "";
    public string Category { get; set; } = "General";
    public PostStatus Status { get; set; } = PostStatus.Open;
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

// ---------- Events ----------
public class ChamberEvent
{
    public int Id { get; set; }
    public string Slug { get; set; } = "";
    public string Title { get; set; } = "";
    public string Summary { get; set; } = "";
    public string Description { get; set; } = "";
    public string Location { get; set; } = "";
    /// <summary>Stored in UTC.</summary>
    public DateTime StartsAt { get; set; }
    public DateTime? EndsAt { get; set; }
    public int? Capacity { get; set; }
    public decimal MemberPrice { get; set; }
    public decimal PublicPrice { get; set; }
    public bool MembersOnly { get; set; }
    public bool Published { get; set; } = true;
    public List<Registration> Registrations { get; set; } = [];
}

public enum RegistrationStatus { Pending, Confirmed, Cancelled }

public class Registration
{
    public int Id { get; set; }
    public int EventId { get; set; }
    public ChamberEvent Event { get; set; } = null!;
    public string? UserId { get; set; }
    public string Name { get; set; } = "";
    public string Email { get; set; } = "";
    public string Company { get; set; } = "";
    public int Tickets { get; set; } = 1;
    public decimal Amount { get; set; }
    public RegistrationStatus Status { get; set; } = RegistrationStatus.Pending;
    public bool CheckedIn { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

// ---------- Content ----------
public class NewsPost
{
    public int Id { get; set; }
    public string Slug { get; set; } = "";
    public string Title { get; set; } = "";
    public string Excerpt { get; set; } = "";
    public string Body { get; set; } = "";
    public bool Published { get; set; } = true;
    public DateTime PublishedAt { get; set; } = DateTime.UtcNow;
}

public class Album
{
    public int Id { get; set; }
    public string Title { get; set; } = "";
    public string Description { get; set; } = "";
    public DateTime Date { get; set; } = DateTime.UtcNow;
    public string CoverColor { get; set; } = "#0b2a5b";
    public List<Photo> Photos { get; set; } = [];
}

public class Photo
{
    public int Id { get; set; }
    public int AlbumId { get; set; }
    /// <summary>Image URL (or /uploads/... for uploaded files). Empty shows a styled placeholder.</summary>
    public string Url { get; set; } = "";
    public string Caption { get; set; } = "";
}

public class ContactMessage
{
    public int Id { get; set; }
    public string Name { get; set; } = "";
    public string Email { get; set; } = "";
    public string Subject { get; set; } = "";
    public string Message { get; set; } = "";
    public bool Handled { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

// ---------- Mailing CRM ----------
public class Contact
{
    public int Id { get; set; }
    public string Email { get; set; } = "";
    public string FirstName { get; set; } = "";
    public string LastName { get; set; } = "";
    public string Company { get; set; } = "";
    public string Phone { get; set; } = "";
    public List<string> Tags { get; set; } = [];
    /// <summary>manual | import | signup | event | contact-form | newsletter</summary>
    public string Source { get; set; } = "manual";
    public bool Subscribed { get; set; } = true;
    public string? UserId { get; set; }
    public string UnsubscribeToken { get; set; } = Guid.NewGuid().ToString("N");
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

public class SegmentRules
{
    /// <summary>Contact has ANY of these tags.</summary>
    public List<string> Tags { get; set; } = [];
    /// <summary>active, expired, pending, cancelled, non-member</summary>
    public List<string> MemberStatuses { get; set; } = [];
    public List<int> TierIds { get; set; } = [];
    public List<string> Sources { get; set; } = [];
}

public class Segment
{
    public int Id { get; set; }
    public string Name { get; set; } = "";
    public string Description { get; set; } = "";
    public SegmentRules Rules { get; set; } = new();
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

public enum CampaignStatus { Draft, Sent }

public class Campaign
{
    public int Id { get; set; }
    public string Name { get; set; } = "";
    public string Subject { get; set; } = "";
    /// <summary>Plain text: blank line = paragraph, **bold**, {{firstName}} and {{company}} merge fields.</summary>
    public string Body { get; set; } = "";
    /// <summary>Null = all subscribed contacts.</summary>
    public int? SegmentId { get; set; }
    public Segment? Segment { get; set; }
    public CampaignStatus Status { get; set; } = CampaignStatus.Draft;
    public DateTime? SentAt { get; set; }
    public int RecipientCount { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

public class CampaignSend
{
    public int Id { get; set; }
    public int CampaignId { get; set; }
    public int ContactId { get; set; }
    public bool Success { get; set; }
    public string? ProviderRef { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

/// <summary>Every email the app sends (transactional and campaigns).</summary>
public class EmailLogEntry
{
    public int Id { get; set; }
    public string To { get; set; } = "";
    public string Subject { get; set; } = "";
    public string Html { get; set; } = "";
    public string Provider { get; set; } = "";
    public string? ProviderRef { get; set; }
    public string Status { get; set; } = "sent";
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}
