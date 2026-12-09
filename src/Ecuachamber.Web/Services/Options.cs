namespace Ecuachamber.Web.Services;

/// <summary>Organization details used across the site and emails ("Site" in appsettings.json).</summary>
public class SiteOptions
{
    public string Name { get; set; } = "Ecuadorian American Chamber of Commerce";
    public string ShortName { get; set; } = "Ecuachamber";
    public int Founded { get; set; } = 1998;
    public string Address { get; set; } = "";
    public string Phone { get; set; } = "";
    public string Email { get; set; } = "";
    public string Hours { get; set; } = "";
    /// <summary>Public base URL, used in emails and payment redirects.</summary>
    public string BaseUrl { get; set; } = "http://localhost:5000";
    public string TimeZone { get; set; } = "America/New_York";
}

public class PaymentOptions
{
    /// <summary>"Mock" (built-in test checkout) or "Stripe".</summary>
    public string Provider { get; set; } = "Mock";
    public string StripeSecretKey { get; set; } = "";
    public string StripeWebhookSecret { get; set; } = "";
    public string Currency { get; set; } = "usd";
}

public class EmailOptions
{
    /// <summary>"Mock" (logged in Admin > Email log) or "Resend".</summary>
    public string Provider { get; set; } = "Mock";
    public string ResendApiKey { get; set; } = "";
    public string From { get; set; } = "Ecuachamber <no-reply@example.org>";
}

public class IntegrationOptions
{
    /// <summary>Bearer secret for GET /api/cron/renewals.</summary>
    public string CronSecret { get; set; } = "";
    /// <summary>Signs member tokens handed to vendor apps (HS256 JWT).</summary>
    public string VendorSsoSecret { get; set; } = "dev-vendor-secret-change-me";
    /// <summary>Run the renewal job daily inside the app (set false if an external scheduler calls the endpoint).</summary>
    public bool RunRenewalsInBackground { get; set; } = true;
}
