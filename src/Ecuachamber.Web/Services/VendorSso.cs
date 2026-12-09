using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using Ecuachamber.Web.Data;

namespace Ecuachamber.Web.Services;

/// <summary>
/// Signed member token for vendor apps with AccessType = Token: an HS256 JWT valid for 5 minutes,
/// appended to the vendor URL as ?ec_token=. Vendors verify it with the shared VendorSsoSecret.
/// Swap for OIDC/SAML if a vendor requires it.
/// </summary>
public static class VendorSso
{
    public static string CreateToken(AppUser user, VendorApp app, string secret)
    {
        static string B64(byte[] b) => Convert.ToBase64String(b).TrimEnd('=').Replace('+', '-').Replace('/', '_');
        var now = DateTimeOffset.UtcNow.ToUnixTimeSeconds();
        var header = B64(JsonSerializer.SerializeToUtf8Bytes(new { alg = "HS256", typ = "JWT" }));
        var payload = B64(JsonSerializer.SerializeToUtf8Bytes(new
        {
            iss = "ecuachamber", aud = $"vendor-app-{app.Id}", sub = user.Id, email = user.Email, name = user.FullName,
            company = user.Member?.CompanyName ?? "", tier = user.Member?.Tier.Slug ?? "staff", iat = now, exp = now + 300,
        }));
        var sig = B64(HMACSHA256.HashData(Encoding.UTF8.GetBytes(secret), Encoding.UTF8.GetBytes($"{header}.{payload}")));
        return $"{header}.{payload}.{sig}";
    }
}
