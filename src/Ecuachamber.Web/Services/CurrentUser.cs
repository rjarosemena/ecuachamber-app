using System.Security.Claims;
using Ecuachamber.Web.Data;
using Microsoft.EntityFrameworkCore;

namespace Ecuachamber.Web.Services;

/// <summary>The signed-in user with their membership and tier, loaded once per request.</summary>
public class CurrentUser(IHttpContextAccessor http, AppDbContext db)
{
    private bool _loaded;
    private AppUser? _user;

    public async Task<AppUser?> GetAsync()
    {
        if (_loaded) return _user;
        _loaded = true;
        var id = http.HttpContext?.User.FindFirstValue(ClaimTypes.NameIdentifier);
        if (id is null) return null;
        _user = await db.Users.Include(u => u.Member).ThenInclude(m => m!.Tier).FirstOrDefaultAsync(u => u.Id == id);
        return _user;
    }

    public bool IsStaff => http.HttpContext?.User is { } p && (p.IsInRole(Roles.Admin) || p.IsInRole(Roles.Staff));
    public bool IsAdmin => http.HttpContext?.User.IsInRole(Roles.Admin) == true;

    public async Task<bool> IsActiveMemberAsync() => (await GetAsync())?.Member?.Status == MemberStatus.Active;

    /// <summary>Tier access level; staff see everything.</summary>
    public async Task<int> AccessLevelAsync() => IsStaff ? 99 : (await GetAsync())?.Member is { Status: MemberStatus.Active } m ? m.Tier.Level : 0;
}
