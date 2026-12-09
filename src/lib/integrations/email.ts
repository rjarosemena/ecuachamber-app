import "server-only";
import crypto from "node:crypto";
import { db, schema } from "@/lib/db";
import { site } from "@/lib/site";

/**
 * Email provider integration point.
 *
 * EMAIL_PROVIDER=mock   (default) nothing leaves the server; every message is
 *                       stored in the email log (Admin -> Email log) so you can see it.
 * EMAIL_PROVIDER=resend sends through Resend (set RESEND_API_KEY and EMAIL_FROM).
 *
 * Swap in SendGrid, Postmark, Amazon SES, Mailchimp Transactional etc. by adding
 * another provider with the same send() signature.
 */
export type EmailMessage = { to: string; subject: string; html: string };

interface EmailProvider {
  name: string;
  send(msg: EmailMessage): Promise<{ providerRef: string }>;
}

const mockProvider: EmailProvider = {
  name: "mock",
  async send() {
    return { providerRef: `mock_${crypto.randomBytes(6).toString("hex")}` };
  },
};

const resendProvider: EmailProvider = {
  name: "resend",
  async send(msg) {
    const res = await fetch("https://api.resend.com/emails", {
      method: "POST",
      headers: {
        Authorization: `Bearer ${process.env.RESEND_API_KEY}`,
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        from: process.env.EMAIL_FROM ?? "Ecuachamber <no-reply@example.org>",
        to: [msg.to],
        subject: msg.subject,
        html: msg.html,
      }),
    });
    const json = (await res.json()) as { id?: string; message?: string };
    if (!res.ok || !json.id) throw new Error(json.message ?? "Resend send failed");
    return { providerRef: json.id };
  },
};

function provider(): EmailProvider {
  return process.env.EMAIL_PROVIDER === "resend" ? resendProvider : mockProvider;
}

export async function sendEmail(msg: EmailMessage): Promise<{ ok: boolean; providerRef?: string }> {
  const p = provider();
  try {
    const { providerRef } = await p.send(msg);
    await db.insert(schema.emailLog).values({ ...msg, provider: p.name, providerRef, status: "sent" });
    return { ok: true, providerRef };
  } catch (e) {
    await db.insert(schema.emailLog).values({ ...msg, provider: p.name, status: `failed: ${(e as Error).message}` });
    return { ok: false };
  }
}

const esc = (s: string) =>
  s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");

/** Wraps plain text (blank line = paragraph, **bold**) in the chamber's email template. */
export function renderEmail(body: string, opts: { unsubscribeUrl?: string } = {}) {
  const paragraphs = esc(body)
    .split(/\n{2,}/)
    .map((p) => `<p style="margin:0 0 14px">${p.replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>").replace(/\n/g, "<br>")}</p>`)
    .join("");
  const footer = opts.unsubscribeUrl
    ? `<p style="font-size:12px;color:#6b7280">You receive this because you are on the ${site.shortName} mailing list. <a href="${opts.unsubscribeUrl}">Unsubscribe</a>.</p>`
    : "";
  return `<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e5e7eb">
<div style="background:#0b2a5b;color:#fff;padding:16px 24px;border-bottom:4px solid #f2b705"><strong>${site.name}</strong></div>
<div style="padding:24px;color:#111827;line-height:1.5">${paragraphs}</div>
<div style="padding:0 24px 16px">${footer}<p style="font-size:12px;color:#6b7280">${site.address}</p></div></div>`;
}
