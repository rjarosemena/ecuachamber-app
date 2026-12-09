using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.Filters;

namespace Ecuachamber.Web.Services;

/// <summary>Portal pages that need an ACTIVE membership (staff always pass).</summary>
[AttributeUsage(AttributeTargets.Class)]
public class RequireActiveMemberAttribute : Attribute, IAsyncPageFilter
{
    public Task OnPageHandlerSelectionAsync(PageHandlerSelectedContext context) => Task.CompletedTask;

    public async Task OnPageHandlerExecutionAsync(PageHandlerExecutingContext context, PageHandlerExecutionDelegate next)
    {
        var current = context.HttpContext.RequestServices.GetRequiredService<CurrentUser>();
        if (!current.IsStaff && !await current.IsActiveMemberAsync())
        {
            context.Result = new RedirectToPageResult("/Portal/Index", new { inactive = 1 });
            return;
        }
        await next();
    }
}
