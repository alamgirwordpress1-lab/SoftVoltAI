/** Corrections for CMS copy that predates the current hosting, analytics and
 * positioning, applied until the WordPress pages themselves are updated. */
export function alignCmsText(path: string, text: string): string {
  if (!text) return text;
  let out = text
    .replace(/Works only with agencies/g, "Works with agencies and business owners")
    .replace(/White-label web, SEO and AI pricing/g, "Web, SEO and AI pricing for agencies and business owners")
    .replace(/White-Label Websites, SEO and AI for Agencies/g, "Websites, SEO and AI for Agencies and Business Owners")
    .replace(/White-label pricing, fixed before you commit/g, "Pricing for agencies and business owners, fixed before you commit")
    .replace(/per client site/g, "per site")
    .replace(/For agencies with a steady flow of client work/g, "For agencies and business owners with a steady flow of work")
    .replace(/For agencies shipping more, faster/g, "For agencies and business owners shipping more, faster");
  if (path.replace(/\/$/, "") === "/privacy-policy") {
    out = out
      .replace(/23 September 2026/g, "16 December 2026")
      .replace(/20 October 2026/g, "16 December 2026")
      .replace(/23 Sep 2026/g, "16 Dec 2026")
      .replace(/20 Oct 2026/g, "16 Dec 2026")
      .replace(
        /sets no advertising cookies and no analytics cookies/g,
        "sets no advertising cookies; Google Analytics 4 analytics cookies are set only after analytics consent through the CookieYes banner (Consent Mode defaults to denied)",
      )
      .replace(/Vercel hosts the website/g, "Cloudflare Workers hosts the website")
      .replace(/\bVercel\b/g, "Cloudflare");
  }
  if (path.replace(/\/$/, "") === "/terms-and-conditions") {
    out = out
      .replace(/22 September 2026/g, "30 December 2026")
      .replace(/22 Sep 2026/g, "30 Dec 2026");
  }
  return out;
}

/** Align every string in a merged copy object (CMS values included). */
export function alignDeep<T>(path: string, value: T): T {
  if (typeof value === "string") return alignCmsText(path, value) as T;
  if (Array.isArray(value)) return value.map((v) => alignDeep(path, v)) as T;
  if (value && typeof value === "object") {
    return Object.fromEntries(
      Object.entries(value).map(([k, v]) => [k, alignDeep(path, v)]),
    ) as T;
  }
  return value;
}
