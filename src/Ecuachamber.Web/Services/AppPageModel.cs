using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;

namespace Ecuachamber.Web.Services;

/// <summary>Base page with flash messages (shown once by the layouts after a redirect).</summary>
public abstract class AppPageModel : PageModel
{
    protected void Flash(string message) => TempData["Flash"] = message;
    protected void FlashError(string message) => TempData["FlashError"] = message;

    protected RedirectResult BackWith(string message)
    {
        Flash(message);
        return Redirect(Request.Path + Request.QueryString);
    }
}
