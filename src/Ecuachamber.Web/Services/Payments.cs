using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using Microsoft.Extensions.Options;

namespace Ecuachamber.Web.Services;

public record CheckoutRequest(int PaymentId, decimal Amount, string Description, string CustomerEmail, string SuccessUrl, string CancelUrl);
public record CheckoutResult(string RedirectUrl, string ProviderRef);

/// <summary>
/// Payment integration point. "Mock" sends payers to the built-in test checkout (/Pay/{id}).
/// "Stripe" uses Stripe Checkout; point a Stripe webhook (checkout.session.completed) at /api/webhooks/stripe.
/// Either way, fulfilment happens in BillingService.MarkPaidAsync.
/// </summary>
public interface IPaymentProvider
{
    string Name { get; }
    Task<CheckoutResult> CreateCheckoutAsync(CheckoutRequest req, CancellationToken ct = default);
}

public class MockPaymentProvider : IPaymentProvider
{
    public string Name => "mock";
    public Task<CheckoutResult> CreateCheckoutAsync(CheckoutRequest req, CancellationToken ct = default) =>
        Task.FromResult(new CheckoutResult($"/Pay/{req.PaymentId}", $"mock_{Guid.NewGuid():N}"[..17]));
}

public class StripePaymentProvider(HttpClient http, IOptions<PaymentOptions> opts) : IPaymentProvider
{
    public string Name => "stripe";

    public async Task<CheckoutResult> CreateCheckoutAsync(CheckoutRequest req, CancellationToken ct = default)
    {
        var o = opts.Value;
        var form = new Dictionary<string, string>
        {
            ["mode"] = "payment",
            ["success_url"] = req.SuccessUrl,
            ["cancel_url"] = req.CancelUrl,
            ["customer_email"] = req.CustomerEmail,
            ["client_reference_id"] = req.PaymentId.ToString(),
            ["metadata[paymentId]"] = req.PaymentId.ToString(),
            ["line_items[0][quantity]"] = "1",
            ["line_items[0][price_data][currency]"] = o.Currency,
            ["line_items[0][price_data][unit_amount]"] = ((long)Math.Round(req.Amount * 100)).ToString(),
            ["line_items[0][price_data][product_data][name]"] = req.Description,
        };
        using var msg = new HttpRequestMessage(HttpMethod.Post, "https://api.stripe.com/v1/checkout/sessions") { Content = new FormUrlEncodedContent(form) };
        msg.Headers.Authorization = new("Bearer", o.StripeSecretKey);
        using var res = await http.SendAsync(msg, ct);
        using var doc = JsonDocument.Parse(await res.Content.ReadAsStringAsync(ct));
        if (!res.IsSuccessStatusCode)
            throw new InvalidOperationException(doc.RootElement.TryGetProperty("error", out var e) ? e.GetProperty("message").GetString() : "Stripe checkout failed");
        return new CheckoutResult(doc.RootElement.GetProperty("url").GetString()!, doc.RootElement.GetProperty("id").GetString()!);
    }

    /// <summary>Verifies the Stripe-Signature header (t=...,v1=...).</summary>
    public static bool VerifySignature(string payload, string? header, string secret, int toleranceSeconds = 300)
    {
        if (string.IsNullOrEmpty(header) || string.IsNullOrEmpty(secret)) return false;
        var parts = header.Split(',').Select(p => p.Split('=', 2)).Where(p => p.Length == 2).ToList();
        var t = parts.FirstOrDefault(p => p[0] == "t")?[1];
        if (!long.TryParse(t, out var ts) || Math.Abs(DateTimeOffset.UtcNow.ToUnixTimeSeconds() - ts) > toleranceSeconds) return false;
        var expected = Convert.ToHexStringLower(HMACSHA256.HashData(Encoding.UTF8.GetBytes(secret), Encoding.UTF8.GetBytes($"{t}.{payload}")));
        return parts.Where(p => p[0] == "v1").Any(p => CryptographicOperations.FixedTimeEquals(Encoding.UTF8.GetBytes(p[1]), Encoding.UTF8.GetBytes(expected)));
    }
}
