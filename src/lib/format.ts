export const money = (cents: number) =>
  (cents / 100).toLocaleString("en-US", { style: "currency", currency: "USD", minimumFractionDigits: cents % 100 ? 2 : 0 });

export const date = (d: Date | null | undefined) =>
  d ? d.toLocaleDateString("en-US", { year: "numeric", month: "short", day: "numeric", timeZone: "America/New_York" }) : "—";

export const dateTime = (d: Date | null | undefined) =>
  d
    ? d.toLocaleString("en-US", {
        weekday: "short", month: "short", day: "numeric", year: "numeric",
        hour: "numeric", minute: "2-digit", timeZone: "America/New_York",
      })
    : "—";

export const slugify = (s: string) =>
  s.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");

export const daysUntil = (d: Date | null | undefined) => (d ? Math.ceil((d.getTime() - Date.now()) / 864e5) : null);

/** A Date `days` from now (negative = past). Kept here so render code stays free of Date.now(). */
export const fromNow = (days: number) => new Date(Date.now() + days * 864e5);
