using System.Net;
using Microsoft.AspNetCore.Html;

namespace Ecuachamber.Web.Services;

/// <summary>Small HTML helpers shared by pages.</summary>
public static class Ui
{
    public static IHtmlContent Badge(object status)
    {
        var s = status.ToString()!.ToLowerInvariant();
        var cls = s switch
        {
            "active" or "paid" or "confirmed" or "sent" or "open" => "badge-green",
            "pending" or "draft" => "badge-amber",
            "expired" or "failed" => "badge-red",
            "need" => "badge-blue",
            "offer" => "badge-gold",
            _ => "",
        };
        return new HtmlString($"<span class=\"badge {cls}\">{WebUtility.HtmlEncode(s)}</span>");
    }

    /// <summary>Decorative placeholder where real photos will go.</summary>
    public static IHtmlContent Tile(string? label = null, string color = "#0b2a5b", string cls = "h-44") =>
        new HtmlString($"""<div class="tile {cls}" style="--c:{WebUtility.HtmlEncode(color)}"><svg viewBox="0 0 100 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 45 L20 30 L35 40 L55 18 L75 35 L100 22 L100 60 L0 60Z" fill="#fff"/></svg>{(label is null ? "" : $"<span>{WebUtility.HtmlEncode(label)}</span>")}</div>""");

    /// <summary>Plain text with blank-line paragraphs to HTML paragraphs (encoded).</summary>
    public static IHtmlContent Paragraphs(string text) =>
        new HtmlString(string.Concat(text.Replace("\r", "").Split("\n\n", StringSplitOptions.RemoveEmptyEntries)
            .Select(p => $"<p>{WebUtility.HtmlEncode(p.Trim()).Replace("\n", "<br>")}</p>")));
}
