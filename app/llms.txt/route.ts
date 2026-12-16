import { site } from "@/content/site";
import { cms } from "@/lib/cms";

/**
 * /llms.txt: a plain-text map of the site for AI assistants and answer engines
 * (ChatGPT, Claude, Perplexity, Gemini, Copilot). Built from the same content as
 * the pages and the sitemap, so a new service, product or case study is listed
 * here automatically.
 */
export const revalidate = 3600;

const clean = (text: string | undefined) => (text ?? "").replace(/\s+/g, " ").trim();

export async function GET() {
  const [services, agencyTypes, products, work] = await Promise.all([cms.getServices(), cms.getAgencyTypes(), cms.getProducts(), cms.getWork()]);
  const url = (path: string) => `${site.url}${path}`;

  const lines = [
    "# SoftVolt AI",
    "",
    "> Websites, SEO and AI automation for agencies and business owners in the UK, the US, Canada, Australia and the European Union. Agencies get white-label delivery under their own brand and keep the client, the relationship and the credit; business owners work with SoftVolt AI directly. A senior team in Dhaka, Bangladesh works UK and US hours.",
    "",
    "Key facts:",
    "- Founded in 2023. Senior team based in Dhaka, Bangladesh, working UK and US overlap hours.",
    "- Works with agencies (white-label, under the agency brand: mutual NDA, no contact with the agency client, a named producer, fixed-price scopes) and directly with business owners.",
    "- Services: website builds (WordPress, WooCommerce, Next.js, Laravel, Shopify, Webflow), AI and workflow automation, SEO and paid media, website care and support.",
    "- Contact: hello@softvoltai.com",
    "",
    "## Services",
    ...services.map((s) => `- [${s.name}](${url(`/services/${s.slug}`)}): ${clean(s.summary)}`),
    "",
    "## Who we work with",
    ...agencyTypes.map((a) => `- [${a.name}](${url(`/for/${a.slug}`)}): ${clean(a.seo)}`),
    "",
    "## Products",
    ...products.map((p) => `- [${p.name}](${url(`/products/${p.slug}`)}): ${clean(p.summary)}`),
    "",
    "## Case studies",
    ...work.map((w) => `- [${w.title}](${url(`/case-studies/${w.slug}`)}): ${clean(w.summary)}`),
    "",
    "## Proof",
    `- ${site.proof.websites} websites delivered, ${site.proof.clients} clients served worldwide, ${site.proof.agencyPartners} agency partners, and ${site.proof.caseStudies} case studies published at ${url("/case-studies")}.`,
    "",
    "## Pricing (starting prices, as shown on /pricing)",
    ...site.startingPrices.map((x) => `- ${x.name}: from ${x.currency === "GBP" ? "£" : "$"}${x.price.toLocaleString("en-US")}${x.unit === "month" ? "/month" : ""}`),
    "- Fixed-price scope agreed before work starts; the same starting prices apply to agencies and business owners.",
    "",
    "## Privacy and consent",
    `- Privacy policy: ${url("/privacy-policy")}. Google Analytics 4 runs only with analytics consent (Consent Mode default denied); hosting is Cloudflare Workers.`,
    "",
    "## Company",
    `- [Pricing and monthly plans](${url("/pricing")})`,
    `- [How a white-label project runs](${url("/how-we-work")})`,
    `- [White label vs freelancer vs in-house](${url("/why-softvoltai")})`,
    `- [FAQ for agencies and business owners](${url("/faq")})`,
    `- [Security and confidentiality](${url("/security")})`,
    `- [Partner programme](${url("/partner-programme")})`,
    `- [About the team](${url("/about")})`,
    `- [Contact and project brief](${url("/contact")})`,
    `- [Blog](${url("/blog")})`,
    "",
  ];

  return new Response(lines.join("\n"), {
    headers: { "Content-Type": "text/plain; charset=utf-8" },
  });
}
