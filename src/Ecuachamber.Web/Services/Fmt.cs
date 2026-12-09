using System.Globalization;
using System.Text;
using System.Text.RegularExpressions;

namespace Ecuachamber.Web.Services;

/// <summary>Formatting helpers. Dates are stored in UTC and shown in the chamber's time zone.</summary>
public static partial class Fmt
{
    private static readonly CultureInfo Us = CultureInfo.GetCultureInfo("en-US");
    public static TimeZoneInfo Zone { get; set; } = TimeZoneInfo.FindSystemTimeZoneById("America/New_York");

    public static string Money(decimal amount) => amount % 1 == 0 ? amount.ToString("C0", Us) : amount.ToString("C2", Us);

    public static DateTime ToLocal(DateTime utc) => TimeZoneInfo.ConvertTimeFromUtc(DateTime.SpecifyKind(utc, DateTimeKind.Utc), Zone);
    public static DateTime ToUtc(DateTime local) => TimeZoneInfo.ConvertTimeToUtc(DateTime.SpecifyKind(local, DateTimeKind.Unspecified), Zone);

    public static string Date(DateTime? utc) => utc is null ? "—" : ToLocal(utc.Value).ToString("MMM d, yyyy", Us);
    public static string When(DateTime? utc) => utc is null ? "—" : ToLocal(utc.Value).ToString("ddd, MMM d, yyyy, h:mm tt", Us);
    public static string Month(DateTime utc) => ToLocal(utc).ToString("MMM", Us);
    public static string Day(DateTime utc) => ToLocal(utc).Day.ToString();
    /// <summary>Value for an &lt;input type="datetime-local"&gt;.</summary>
    public static string InputDateTime(DateTime? utc) => utc is null ? "" : ToLocal(utc.Value).ToString("yyyy-MM-ddTHH:mm");
    public static string InputDate(DateTime? utc) => utc is null ? "" : ToLocal(utc.Value).ToString("yyyy-MM-dd");

    public static int? DaysUntil(DateTime? utc) => utc is null ? null : (int)Math.Ceiling((utc.Value - DateTime.UtcNow).TotalDays);

    public static string Slugify(string s)
    {
        var normalized = s.ToLowerInvariant().Normalize(NormalizationForm.FormD);
        var sb = new StringBuilder();
        foreach (var c in normalized)
            if (CharUnicodeInfo.GetUnicodeCategory(c) != UnicodeCategory.NonSpacingMark) sb.Append(c);
        return NonAlnum().Replace(sb.ToString(), "-").Trim('-');
    }

    public static List<string> Tags(string? csv) =>
        (csv ?? "").Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries)
            .Select(t => t.ToLowerInvariant()).Distinct().ToList();

    public static List<string> Lines(string? text) =>
        (text ?? "").Split('\n', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries).ToList();

    public static string FirstName(string full) => full.Split(' ', 2)[0];
    public static string LastName(string full) => full.Contains(' ') ? full.Split(' ', 2)[1] : "";

    [GeneratedRegex("[^a-z0-9]+")]
    private static partial Regex NonAlnum();
}
