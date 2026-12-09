using Ecuachamber.Web.Data;
using Ecuachamber.Web.Services;
using Microsoft.AspNetCore.Identity;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.Options;

var builder = WebApplication.CreateBuilder(args);
var cfg = builder.Configuration;

builder.Services.Configure<SiteOptions>(cfg.GetSection("Site"));
builder.Services.Configure<PaymentOptions>(cfg.GetSection("Payments"));
builder.Services.Configure<EmailOptions>(cfg.GetSection("Email"));
builder.Services.Configure<IntegrationOptions>(cfg.GetSection("Integrations"));

// ---- Database: SQLite for development, SQL Server for production (Database:Provider) ----
var connection = cfg.GetConnectionString("Default") ?? "Data Source=data/ecuachamber.db";
builder.Services.AddDbContext<AppDbContext>(o =>
{
    if (cfg["Database:Provider"] == "SqlServer") o.UseSqlServer(connection);
    else o.UseSqlite(connection);
});

// ---- Identity: email + password, roles Admin/Staff ----
builder.Services.AddIdentity<AppUser, IdentityRole>(o =>
    {
        o.User.RequireUniqueEmail = true;
        o.Password.RequiredLength = 8;
        o.Password.RequireNonAlphanumeric = false;
        o.Password.RequireUppercase = false;
        o.Lockout.MaxFailedAccessAttempts = 8;
    })
    .AddEntityFrameworkStores<AppDbContext>()
    .AddDefaultTokenProviders();
builder.Services.ConfigureApplicationCookie(o =>
{
    o.LoginPath = "/Account/Login";
    o.AccessDeniedPath = "/Portal";
    o.ExpireTimeSpan = TimeSpan.FromDays(30);
    o.SlidingExpiration = true;
});
builder.Services.AddAuthorizationBuilder()
    .AddPolicy("Staff", p => p.RequireRole(Roles.Admin, Roles.Staff))
    .AddPolicy("Admin", p => p.RequireRole(Roles.Admin));

builder.Services.AddRazorPages(o =>
{
    o.Conventions.AuthorizeFolder("/Portal");
    o.Conventions.AuthorizeFolder("/Admin", "Staff");
    o.Conventions.AuthorizePage("/Admin/Tiers", "Admin");
    o.Conventions.AuthorizePage("/Admin/Staff", "Admin");
});
builder.Services.AddHttpContextAccessor();

// ---- App services and integration points ----
builder.Services.AddScoped<CurrentUser>();
builder.Services.AddScoped<EmailService>();
builder.Services.AddScoped<CrmService>();
builder.Services.AddScoped<BillingService>();
builder.Services.AddHttpClient<StripePaymentProvider>();
builder.Services.AddHttpClient<ResendEmailProvider>();
builder.Services.AddScoped<IPaymentProvider>(sp => cfg["Payments:Provider"] == "Stripe"
    ? sp.GetRequiredService<StripePaymentProvider>() : new MockPaymentProvider());
builder.Services.AddScoped<IEmailProvider>(sp => cfg["Email:Provider"] == "Resend"
    ? sp.GetRequiredService<ResendEmailProvider>() : new MockEmailProvider());
builder.Services.AddHostedService<RenewalBackgroundService>();

var app = builder.Build();

Fmt.Zone = TimeZoneInfo.FindSystemTimeZoneById(app.Services.GetRequiredService<IOptions<SiteOptions>>().Value.TimeZone);

// Apply migrations and seed demo data on startup.
using (var scope = app.Services.CreateScope())
{
    var db = scope.ServiceProvider.GetRequiredService<AppDbContext>();
    if (db.Database.IsSqlite()) Directory.CreateDirectory("data");
    await db.Database.MigrateAsync();
    if (cfg.GetValue("Database:SeedDemoData", true)) await SeedData.SeedAsync(scope.ServiceProvider);
}

if (!app.Environment.IsDevelopment())
{
    app.UseExceptionHandler("/Error");
    app.UseHsts();
    app.UseHttpsRedirection();
}

app.UseRouting();
app.UseAuthentication();
app.UseAuthorization();

app.MapStaticAssets();
app.UseStaticFiles(); // serves uploaded gallery photos from wwwroot/uploads
app.MapRazorPages().WithStaticAssets();
app.MapIntegrationEndpoints();

app.Run();

public partial class Program;
