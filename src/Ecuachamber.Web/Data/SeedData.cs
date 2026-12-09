using Microsoft.AspNetCore.Identity;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Data;

/// <summary>
/// Demo data: the chamber's real tier structure plus FICTIONAL sample members, events, partners, etc.
/// Runs only when the database has no tiers. Delete the demo users before going live.
/// </summary>
public static class SeedData
{
    public const string DemoAdminEmail = "admin@ecuachamber.example";
    public const string DemoPassword = "ChangeMe123!";
    public const string DemoMemberPassword = "Member123!";

    public static async Task SeedAsync(IServiceProvider sp)
    {
        var db = sp.GetRequiredService<AppDbContext>();
        var users = sp.GetRequiredService<UserManager<AppUser>>();
        var roles = sp.GetRequiredService<RoleManager<IdentityRole>>();

        foreach (var r in new[] { Roles.Admin, Roles.Staff })
            if (!await roles.RoleExistsAsync(r)) await roles.CreateAsync(new IdentityRole(r));
        if (await db.Tiers.AnyAsync()) return;

        var now = DateTime.UtcNow;
        // Eastern-time wall clock -> UTC
        DateTime At(int days, int hour, int minute = 30) => Services.Fmt.ToUtc(Services.Fmt.ToLocal(now).Date.AddDays(days).AddHours(hour).AddMinutes(minute));

        // ---- Tiers (prices from the chamber's current site) ----
        var tiers = new List<Tier>
        {
            new() { Slug = "estudiante", Name = "Estudiante", Level = 1, Price = 50, Tagline = "For students building their network", Description = "For full-time students who want to grow professionally alongside the business community.", Features = ["Member pricing on networking events", "Access to the member portal and directory", "Needs & offers board", "Chamber newsletter"] },
            new() { Slug = "emprendedor", Name = "Emprendedor / Individual", Level = 2, Price = 150, Tagline = "For entrepreneurs and independent professionals", Description = "For individuals and early-stage entrepreneurs who want visibility and connections.", Features = ["Everything in Estudiante", "Listing in the business directory", "Discounted invitations to binational chamber events", "Partner discounts"] },
            new() { Slug = "empresarial", Name = "Empresarial", Level = 3, Price = 450, Featured = true, Tagline = "For small and medium businesses", Description = "Our most popular option for established small businesses.", Features = ["Everything in Emprendedor", "Company profile in the directory", "Promotion on chamber channels", "Access to FEBICHAM member network", "Member-only vendor apps"] },
            new() { Slug = "corporativo", Name = "Corporativo", Level = 4, Price = 750, Tagline = "For companies with larger teams", Description = "For companies that want to engage several team members with the chamber.", Features = ["Everything in Empresarial", "Up to 3 representatives at events", "Speaking and sponsorship opportunities", "Premium vendor apps"] },
            new() { Slug = "benefactor", Name = "Benefactor", Level = 5, Price = 2000, Tagline = "Leading supporters of the chamber", Description = "For organizations that champion the chamber's mission and want maximum visibility.", Features = ["Everything in Corporativo", "Logo recognition at all events and on the website", "Reserved table at the annual awards", "Board and committee engagement"] },
        };
        db.Tiers.AddRange(tiers);
        await db.SaveChangesAsync();
        Tier T(string slug) => tiers.First(t => t.Slug == slug);

        async Task<AppUser> User(string email, string name, string password, string? role = null)
        {
            var u = new AppUser { UserName = email, Email = email, EmailConfirmed = true, FullName = name };
            var res = await users.CreateAsync(u, password);
            if (!res.Succeeded) throw new InvalidOperationException(string.Join("; ", res.Errors.Select(e => e.Description)));
            if (role is not null) await users.AddToRoleAsync(u, role);
            return u;
        }
        await User(DemoAdminEmail, "Chamber Admin", DemoPassword, Roles.Admin);
        await User("staff@ecuachamber.example", "Office Staff", DemoPassword, Roles.Staff);

        // ---- Sample members (fictional) ----
        var sample = new (string Name, string Company, string Email, string Industry, string City, string Tier, int Days)[]
        {
            ("María Andrade", "Andes Coffee Imports", "maria@andescoffee.example", "Import/Export", "Miami", "empresarial", 220),
            ("Carlos Benítez", "Benítez & Associates Law", "carlos@benitezlaw.example", "Legal", "Weston", "corporativo", 25),
            ("Lucía Torres", "Galápagos Travel Co.", "lucia@galapagostravel.example", "Travel & Tourism", "Doral", "empresarial", 6),
            ("Diego Salazar", "Salazar Realty Group", "diego@salazarrealty.example", "Real Estate", "Fort Lauderdale", "benefactor", 300),
            ("Valentina Ruiz", "", "valentina.ruiz@student.example", "Student, Business", "Miami", "estudiante", 150),
            ("Andrés Mejía", "Mejía Accounting", "andres@mejiacpa.example", "Accounting", "Coral Springs", "emprendedor", 90),
            ("Sofía Cárdenas", "Rosas del Ecuador", "sofia@rosasec.example", "Floral Import", "Miami", "empresarial", -12),
            ("Javier Ortega", "Ortega Logistics", "javier@ortegalogistics.example", "Logistics", "Medley", "corporativo", 180),
            ("Gabriela Paz", "Paz Marketing Studio", "gabriela@pazstudio.example", "Marketing", "Weston", "emprendedor", 45),
            ("Fernando Vega", "Cacao Origen", "fernando@cacaoorigen.example", "Food & Beverage", "Hialeah", "empresarial", 120),
            ("Isabel Moreno", "Moreno Insurance", "isabel@morenoins.example", "Insurance", "Pembroke Pines", "emprendedor", 28),
        };
        var members = new List<Member>();
        var i = 0;
        foreach (var s in sample)
        {
            var u = await User(s.Email, s.Name, DemoMemberPassword);
            var expires = now.AddDays(s.Days);
            var t = T(s.Tier);
            var m = new Member
            {
                UserId = u.Id, TierId = t.Id, ContactName = s.Name, CompanyName = s.Company, Industry = s.Industry, City = s.City,
                Phone = $"(305) 555-0{100 + i++}", Website = s.Company == "" ? "" : $"https://{s.Email.Split('@')[1]}",
                Bio = s.Company == "" ? "Business student interested in international trade." : $"{s.Company} serves clients across South Florida and Ecuador.",
                Status = s.Days < 0 ? MemberStatus.Expired : MemberStatus.Active, JoinedAt = expires.AddYears(-1), ExpiresAt = expires,
                LastReminderDays = s.Days < 0 ? 0 : null,
            };
            db.Members.Add(m);
            await db.SaveChangesAsync();
            members.Add(m);
            db.Payments.Add(new Payment { UserId = u.Id, MemberId = m.Id, Kind = PaymentKind.Membership, Description = $"{t.Name} membership (1 year)", Amount = t.Price, Status = PaymentStatus.Paid, TierId = t.Id, CreatedAt = expires.AddYears(-1), PaidAt = expires.AddYears(-1) });
            db.Contacts.Add(new Contact { Email = s.Email, FirstName = s.Name.Split(' ')[0], LastName = s.Name.Split(' ')[1], Company = s.Company, Tags = ["member", s.Industry.ToLowerInvariant()], Source = "signup", UserId = u.Id });
        }
        var pending = await User("pedro@nuevonegocio.example", "Pedro Castillo", DemoMemberPassword);
        var pm = new Member { UserId = pending.Id, TierId = T("emprendedor").Id, ContactName = "Pedro Castillo", CompanyName = "Nuevo Negocio LLC", Industry = "Consulting", City = "Miramar" };
        db.Members.Add(pm);
        await db.SaveChangesAsync();
        db.Payments.Add(new Payment { UserId = pending.Id, MemberId = pm.Id, Kind = PaymentKind.Membership, Description = "Emprendedor / Individual membership (1 year)", Amount = 150, TierId = pm.TierId });
        db.Contacts.Add(new Contact { Email = pending.Email!, FirstName = "Pedro", LastName = "Castillo", Company = "Nuevo Negocio LLC", Tags = ["applicant"], Source = "signup", UserId = pending.Id });
        db.Contacts.AddRange(
            new Contact { Email = "ana.lopez@example.com", FirstName = "Ana", LastName = "López", Tags = ["newsletter"], Source = "newsletter" },
            new Contact { Email = "roberto@quitotextiles.example", FirstName = "Roberto", LastName = "Guerrero", Company = "Quito Textiles", Tags = ["newsletter", "prospect", "import/export"], Source = "newsletter" },
            new Contact { Email = "consulado@example.gov", FirstName = "Consulate", LastName = "Office", Company = "Consulate partner", Tags = ["partner"], Source = "manual" },
            new Contact { Email = "press@latinbiznews.example", FirstName = "Editor", Company = "Latin Biz News", Tags = ["press"], Source = "manual" });

        // ---- Events ----
        var events = new List<ChamberEvent>
        {
            new() { Slug = "networking-night-january", Title = "Networking Night: New Year, New Connections", Summary = "Kick off the year meeting fellow members and guests over Ecuadorian bites.", Description = "Join us for our first networking night of the year.\n\nBring business cards, meet new members and hear quick updates from the board.\n\nAppetizers and one drink included.", Location = "Weston Town Center, Weston FL", StartsAt = At(21, 18), Capacity = 80, MemberPrice = 15, PublicPrice = 35 },
            new() { Slug = "export-to-ecuador-seminar", Title = "Seminar: Exporting to Ecuador in 2027", Summary = "Customs, logistics and trade agreement updates with industry experts.", Description = "A practical seminar for companies exporting to or importing from Ecuador.\n\nTopics: tariff updates, documentation, logistics partners and financing options.", Location = "Chamber office, Suite #210", StartsAt = At(35, 9), Capacity = 40, MemberPrice = 0, PublicPrice = 25 },
            new() { Slug = "members-breakfast-q1", Title = "Members-only Breakfast with the Board", Summary = "An informal breakfast to shape the chamber's 2027 agenda.", Description = "Members are invited to breakfast with the board of directors to share ideas and priorities for the year.", Location = "Weston, FL", StartsAt = At(48, 8), Capacity = 30, MembersOnly = true },
            new() { Slug = "ecuachamber-awards-2027", Title = "Ecuachamber Business Awards 2027", Summary = "Our annual gala celebrating outstanding Ecuadorian-American businesses.", Description = "An evening celebrating the entrepreneurs and companies who strengthen ties between Ecuador and the United States.\n\nCocktail attire. Dinner, awards ceremony and live music.", Location = "Fort Lauderdale, FL", StartsAt = At(120, 19), Capacity = 250, MemberPrice = 95, PublicPrice = 140 },
            new() { Slug = "holiday-mixer-2026", Title = "Holiday Mixer 2026", Summary = "End-of-year celebration with members and friends.", Description = "Thank you for a great year!", Location = "Miami, FL", StartsAt = At(-20, 18), MemberPrice = 20, PublicPrice = 35 },
            new() { Slug = "trade-mission-briefing", Title = "Trade Mission Briefing: Guayaquil", Summary = "Debrief from our delegation to Guayaquil.", Description = "Highlights and opportunities from the trade mission.", Location = "Online", StartsAt = At(-60, 12) },
        };
        db.Events.AddRange(events);
        await db.SaveChangesAsync();
        db.Registrations.AddRange(
            new Registration { EventId = events[0].Id, Name = "María Andrade", Email = "maria@andescoffee.example", Company = "Andes Coffee Imports", Tickets = 2, Amount = 30, Status = RegistrationStatus.Confirmed },
            new Registration { EventId = events[0].Id, Name = "Diego Salazar", Email = "diego@salazarrealty.example", Company = "Salazar Realty Group", Tickets = 1, Amount = 15, Status = RegistrationStatus.Confirmed },
            new Registration { EventId = events[0].Id, Name = "Roberto Guerrero", Email = "roberto@quitotextiles.example", Company = "Quito Textiles", Tickets = 1, Amount = 35, Status = RegistrationStatus.Confirmed },
            new Registration { EventId = events[1].Id, Name = "Javier Ortega", Email = "javier@ortegalogistics.example", Company = "Ortega Logistics", Tickets = 2, Status = RegistrationStatus.Confirmed },
            new Registration { EventId = events[3].Id, Name = "Diego Salazar", Email = "diego@salazarrealty.example", Company = "Salazar Realty Group", Tickets = 8, Amount = 760, Status = RegistrationStatus.Confirmed },
            new Registration { EventId = events[4].Id, Name = "Carlos Benítez", Email = "carlos@benitezlaw.example", Company = "Benítez & Associates Law", Tickets = 2, Amount = 40, Status = RegistrationStatus.Confirmed, CheckedIn = true });

        // ---- News ----
        db.News.AddRange(
            new NewsPost { Slug = "welcome-new-member-portal", Title = "Introducing the new member portal", Excerpt = "Renew online, find fellow members and unlock exclusive benefits in one place.", Body = "We're excited to launch our new member portal.\n\nMembers can now renew online, update their directory profile, post needs and offers to other members, and access exclusive partner benefits and business apps.\n\nLog in with the email you used to join. If you need help, contact the chamber office.", PublishedAt = now.AddDays(-2) },
            new NewsPost { Slug = "awards-2027-nominations-open", Title = "Nominations open for the 2027 Business Awards", Excerpt = "Recognize the businesses making a difference in our community.", Body = "Nominations are now open for the Ecuachamber Business Awards 2027.\n\nCategories include Entrepreneur of the Year, Excellence in Trade, Community Impact and Young Business Leader.", PublishedAt = now.AddDays(-9) },
            new NewsPost { Slug = "trade-mission-guayaquil-recap", Title = "Recap: Trade mission to Guayaquil", Excerpt = "Twelve member companies met with partners in Ecuador's largest port city.", Body = "Our delegation of twelve member companies spent four days in Guayaquil meeting with importers, exporters and the local binational chamber.\n\nThank you to everyone who participated.", PublishedAt = now.AddDays(-40) });

        // ---- Gallery ----
        foreach (var (title, desc, days, color) in new[] { ("Holiday Mixer 2026", "Celebrating the year with members and friends.", -20, "#c8102e"), ("Trade Mission: Guayaquil", "Our delegation in Ecuador.", -60, "#1d4e9e"), ("Business Awards 2026", "Our annual gala.", -300, "#0b2a5b") })
            db.Albums.Add(new Album { Title = title, Description = desc, Date = now.AddDays(days), CoverColor = color, Photos = Enumerable.Range(1, 6).Select(n => new Photo { Caption = $"{title}, photo {n}" }).ToList() });

        // ---- Benefits & vendor apps (fictional partners) ----
        db.Benefits.AddRange(
            new Benefit { Title = "15% off business insurance review", Partner = "Sample Insurance Partner", Category = "Insurance", Description = "Free policy review and 15% off a new commercial policy.", Code = "ECUA15", MinLevel = 1 },
            new Benefit { Title = "Free initial legal consultation", Partner = "Sample Law Partner", Category = "Legal", Description = "45-minute consultation on immigration, contracts or incorporation.", Code = "ECUALEGAL", MinLevel = 2 },
            new Benefit { Title = "Discounted air cargo to Quito & Guayaquil", Partner = "Sample Logistics Partner", Category = "Logistics", Description = "Preferred member rates on air cargo shipments.", Code = "CARGO-EC", MinLevel = 3 },
            new Benefit { Title = "Co-working day passes", Partner = "Sample Co-working Space", Category = "Office", Description = "Two free day passes per month in Weston.", Url = "https://example.com", MinLevel = 2 },
            new Benefit { Title = "Marketing audit", Partner = "Sample Marketing Studio", Category = "Marketing", Description = "Free digital marketing audit for your business.", Code = "AUDITEC", MinLevel = 3 },
            new Benefit { Title = "Executive event table", Partner = "Ecuachamber", Category = "Events", Description = "Reserved table at chamber gala events.", MinLevel = 5 });
        db.VendorApps.AddRange(
            new VendorApp { Name = "TradeDocs", Vendor = "Sample Vendor A", Description = "Prepare export/import documentation and track shipments to Ecuador.", Url = "https://example.com/tradedocs", AccessType = AppAccessType.Token, MinLevel = 3 },
            new VendorApp { Name = "BizBooks Lite", Vendor = "Sample Vendor B", Description = "Simple bookkeeping and invoicing for small businesses, free for members.", Url = "https://example.com/bizbooks", MinLevel = 1 },
            new VendorApp { Name = "LeadFinder LatAm", Vendor = "Sample Vendor C", Description = "Search verified buyers and suppliers across Latin America.", Url = "https://example.com/leadfinder", AccessType = AppAccessType.Token, MinLevel = 4 });

        // ---- Needs & offers ----
        db.BoardPosts.AddRange(
            new BoardPost { MemberId = members[0].Id, Type = PostType.Need, Category = "Suppliers", Title = "Looking for a co-packer for specialty coffee", Body = "We need a co-packing partner in South Florida for 12oz bags, about 5,000 units/month." },
            new BoardPost { MemberId = members[7].Id, Type = PostType.Offer, Category = "Import/Export", Title = "Consolidated containers to Guayaquil every 2 weeks", Body = "Space available on our consolidated ocean shipments. Members get preferred rates." },
            new BoardPost { MemberId = members[1].Id, Type = PostType.Offer, Category = "Services", Title = "Free webinar: forming an LLC in Florida", Body = "Happy to host a free webinar for members on business formation and contracts." },
            new BoardPost { MemberId = members[3].Id, Type = PostType.Need, Category = "Hiring", Title = "Bilingual real estate assistant", Body = "Looking to hire a bilingual (Spanish/English) assistant, part-time, Fort Lauderdale." },
            new BoardPost { MemberId = members[8].Id, Type = PostType.Offer, Category = "Services", Title = "Social media packages for members", Body = "10% member discount on monthly social media management." });

        // ---- CRM ----
        db.Segments.AddRange(
            new Segment { Name = "Active members", Description = "Everyone with an active membership", Rules = new() { MemberStatuses = ["active"] } },
            new Segment { Name = "Lapsed members", Description = "Win-back audience", Rules = new() { MemberStatuses = ["expired"] } },
            new Segment { Name = "Prospects & newsletter", Description = "Non-members on the list", Rules = new() { MemberStatuses = ["non-member"] } });
        db.Campaigns.Add(new Campaign { Name = "January networking invite", Subject = "You're invited: Networking Night, New Year edition", Body = "Hi {{firstName}},\n\nStart the year with new connections! Join us for **Networking Night** at Weston Town Center.\n\nMembers pay $15, guests $35. Reserve your spot on our events page.\n\nSee you there,\nThe Ecuachamber team" });
        await db.SaveChangesAsync();
    }
}
