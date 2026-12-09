import { NextResponse, type NextRequest } from "next/server";

// Fast gate: no session cookie -> send to login. Real role/membership checks happen in the layouts.
export function proxy(req: NextRequest) {
  if (!req.cookies.get("ec_session")) {
    const url = new URL("/login", req.url);
    url.searchParams.set("next", req.nextUrl.pathname);
    return NextResponse.redirect(url);
  }
  return NextResponse.next();
}

export const config = { matcher: ["/portal/:path*", "/admin/:path*"] };
