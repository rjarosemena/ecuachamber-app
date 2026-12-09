using System.Net;
using System.Net.Http.Json;
using System.Text.RegularExpressions;
using Ecuachamber.Web.Data;
using Microsoft.Extensions.Options;

namespace Ecuachamber.Web.Services;

public record EmailMessage(string To, string Subject, string Html);

/// <summary>Email integration point. Add SendGrid, Postmark, Amazon SES, etc. by implementing this.</summary>
public interface IEmailProvider
{
    string Name { get; }
    Task<string> SendAsync(EmailMessage msg, CancellationToken ct = default);
}

/// <summary>Sends nothing; every message is still recorded in the email log (Admin > Email log).</summary>
public class MockEmailProvider : IEmailProvider
{
    public string Name => "mock";
    public Task<string> SendAsync(EmailMessage msg, CancellationToken ct = default) => Task.FromResult($"mock_{Guid.NewGuid():N}"[..17]);
}

public class ResendEmailProvider(HttpClient http, IOptions<EmailOptions> opts) : IEmailProvider
{
    public string Name => "resend";
    public async Task<string> SendAsync(EmailMessage msg, CancellationToken ct = default)
    {
        using var req = new HttpRequestMessage(HttpMethod.Post, "https://api.resend.com/emails")
        {
            Content = JsonContent.Create(new { from = opts.Value.From, to = new[] { msg.To }, subject = msg.Subject, html = msg.Html }),
        };
        req.Headers.Authorization = new("Bearer", opts.Value.ResendApiKey);
        using var res = await http.SendAsync(req, ct);
        var body = await res.Content.ReadFromJsonAsync<Dictionary<string, object>>(ct);
        if (!res.IsSuccessStatusCode || body is null || !body.TryGetValue("id", out var id))
            throw new InvalidOperationException($"Resend error {(int)res.StatusCode}");
        return id.ToString()!;
    }
}

/// <summary>Sends email through the configured provider and logs it.</summary>
public partial class EmailService(IEmailProvider provider, AppDbContext db, IOptions<SiteOptions> site, ILogger<EmailService> log)
{
    public async Task<(bool Ok, string? Ref)> SendAsync(string to, string subject, string html)
    {
        var entry = new EmailLogEntry { To = to, Subject = subject, Html = html, Provider = provider.Name };
        try
        {
            entry.ProviderRef = await provider.SendAsync(new EmailMessage(to, subject, html));
        }
        catch (Exception e)
        {
            log.LogError(e, "Email to {To} failed", to);
            entry.Status = "failed: " + e.Message;
        }
        db.EmailLog.Add(entry);
        await db.SaveChangesAsync();
        return (entry.Status == "sent", entry.ProviderRef);
    }

    /// <summary>Wraps plain text (blank line = paragraph, **bold**) in the chamber's email template.</summary>
    public string Render(string body, string? unsubscribeUrl = null)
    {
        var s = site.Value;
        var paragraphs = string.Concat(
            Regex.Split(WebUtility.HtmlEncode(body.Replace("\r", "")), @"\n{2,}")
                .Select(p => $"<p style=\"margin:0 0 14px\">{Bold().Replace(p, "<strong>$1</strong>").Replace("\n", "<br>")}</p>"));
        var footer = unsubscribeUrl is null ? "" :
            $"<p style=\"font-size:12px;color:#6b7280\">You receive this because you are on the {s.ShortName} mailing list. <a href=\"{unsubscribeUrl}\">Unsubscribe</a>.</p>";
        return $"""
            <div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e5e7eb">
            <div style="background:#0b2a5b;color:#fff;padding:16px 24px;border-bottom:4px solid #f2b705"><strong>{WebUtility.HtmlEncode(s.Name)}</strong></div>
            <div style="padding:24px;color:#111827;line-height:1.5">{paragraphs}</div>
            <div style="padding:0 24px 16px">{footer}<p style="font-size:12px;color:#6b7280">{WebUtility.HtmlEncode(s.Address)}</p></div></div>
            """;
    }

    [GeneratedRegex(@"\*\*(.+?)\*\*")]
    private static partial Regex Bold();
}
