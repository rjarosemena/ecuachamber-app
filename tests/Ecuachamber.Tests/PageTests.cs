using System.Net;
using Microsoft.AspNetCore.Mvc.Testing;

namespace Ecuachamber.Tests;

public class PageTests(AppFactory factory) : IClassFixture<AppFactory>
{
    [Theory]
    [InlineData("/")]
    [InlineData("/About")]
    [InlineData("/Membership")]
    [InlineData("/Join?tier=empresarial")]
    [InlineData("/Events")]
    [InlineData("/Events/networking-night-january")]
    [InlineData("/News")]
    [InlineData("/Gallery")]
    [InlineData("/Contact")]
    [InlineData("/Benefits")]
    [InlineData("/Directory")]
    [InlineData("/Account/Login")]
    public async Task Public_pages_load(string url)
    {
        var res = await factory.CreateClient().GetAsync(url);
        Assert.Equal(HttpStatusCode.OK, res.StatusCode);
    }

    [Theory]
    [InlineData("/Portal")]
    [InlineData("/Portal/Benefits")]
    [InlineData("/Admin")]
    [InlineData("/Admin/Crm/Contacts")]
    public async Task Private_areas_require_login(string url)
    {
        var client = factory.CreateClient(new WebApplicationFactoryClientOptions { AllowAutoRedirect = false });
        var res = await client.GetAsync(url);
        Assert.Equal(HttpStatusCode.Redirect, res.StatusCode);
        Assert.StartsWith("http://localhost/Account/Login", res.Headers.Location!.ToString());
    }

    [Fact]
    public async Task Membership_page_shows_all_tiers()
    {
        var html = await factory.CreateClient().GetStringAsync("/Membership");
        foreach (var tier in new[] { "Benefactor", "Corporativo", "Empresarial", "Emprendedor", "Estudiante" }) Assert.Contains(tier, html);
    }

    [Fact]
    public async Task Cron_endpoint_requires_secret()
    {
        var client = factory.CreateClient();
        Assert.Equal(HttpStatusCode.Unauthorized, (await client.GetAsync("/api/cron/renewals")).StatusCode);
        client.DefaultRequestHeaders.Authorization = new("Bearer", "test-secret");
        Assert.Equal(HttpStatusCode.OK, (await client.GetAsync("/api/cron/renewals")).StatusCode);
    }
}
