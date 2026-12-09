using Microsoft.AspNetCore.Identity.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Data;

public class AppDbContext(DbContextOptions<AppDbContext> options) : IdentityDbContext<AppUser>(options)
{
    public DbSet<Tier> Tiers => Set<Tier>();
    public DbSet<Member> Members => Set<Member>();
    public DbSet<Payment> Payments => Set<Payment>();
    public DbSet<Benefit> Benefits => Set<Benefit>();
    public DbSet<VendorApp> VendorApps => Set<VendorApp>();
    public DbSet<AppLaunch> AppLaunches => Set<AppLaunch>();
    public DbSet<BoardPost> BoardPosts => Set<BoardPost>();
    public DbSet<ChamberEvent> Events => Set<ChamberEvent>();
    public DbSet<Registration> Registrations => Set<Registration>();
    public DbSet<NewsPost> News => Set<NewsPost>();
    public DbSet<Album> Albums => Set<Album>();
    public DbSet<Photo> Photos => Set<Photo>();
    public DbSet<ContactMessage> ContactMessages => Set<ContactMessage>();
    public DbSet<Contact> Contacts => Set<Contact>();
    public DbSet<Segment> Segments => Set<Segment>();
    public DbSet<Campaign> Campaigns => Set<Campaign>();
    public DbSet<CampaignSend> CampaignSends => Set<CampaignSend>();
    public DbSet<EmailLogEntry> EmailLog => Set<EmailLogEntry>();

    protected override void ConfigureConventions(ModelConfigurationBuilder b)
    {
        // Enums stored as readable strings; money as decimal(10,2).
        b.Properties<Enum>().HaveConversion<string>().HaveMaxLength(20);
        b.Properties<decimal>().HavePrecision(10, 2);
    }

    protected override void OnModelCreating(ModelBuilder b)
    {
        base.OnModelCreating(b);

        b.Entity<Tier>().HasIndex(t => t.Slug).IsUnique();
        b.Entity<Member>().HasIndex(m => m.UserId).IsUnique();
        b.Entity<Member>().HasOne(m => m.User).WithOne(u => u.Member).HasForeignKey<Member>(m => m.UserId);
        b.Entity<Member>().Ignore(m => m.DisplayName);
        b.Entity<Payment>().HasOne(p => p.Member).WithMany().OnDelete(DeleteBehavior.SetNull);
        b.Entity<Payment>().HasOne(p => p.User).WithMany().OnDelete(DeleteBehavior.SetNull);
        b.Entity<ChamberEvent>().HasIndex(e => e.Slug).IsUnique();
        b.Entity<NewsPost>().HasIndex(n => n.Slug).IsUnique();
        b.Entity<Contact>().HasIndex(c => c.Email).IsUnique();
        b.Entity<Contact>().HasIndex(c => c.UnsubscribeToken).IsUnique();
        b.Entity<Segment>().OwnsOne(s => s.Rules, r => r.ToJson());
        b.Entity<Campaign>().HasOne(c => c.Segment).WithMany().OnDelete(DeleteBehavior.SetNull);
    }
}
