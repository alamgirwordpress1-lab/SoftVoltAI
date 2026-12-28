import { site } from "@/content/site";

/**
 * CTR title overrides for striking-distance posts (Search Console, 3 months
 * to 2026-12-29: high impressions, position 11-30, near-zero CTR). Query-led,
 * benefit stated, kept short enough not to truncate. Review after 28 days in
 * Search Console and delete any override that does not lift CTR.
 */
export const CTR_TITLE_OVERRIDES: Record<string, string> = {
  "white-label-google-ads-management": "White Label Google Ad Management for Agencies: Pricing",
  "white-label-shopify-development": "White Label Shopify Web Design & Development for Agencies",
  "laravel-developer-for-hire-vs-white-label-team": "White Label Laravel Development Agency vs Hiring: Costs",
  "domain-change-seo-rankings-backlinks": "Domain Change SEO: Keep Rankings & Backlinks After a 301",
  "white-label-seo-pricing": "White Label SEO Pricing: What Agencies Pay in 2026",
  "free-seo-tools": "75 Free SEO Tools for 2026, Checked and Sorted by Task",
  "white-label-wordpress-development-agency-guide": "White Label WordPress Development for Agencies: Guide",
  "white-label-website-maintenance": "White Label Website Maintenance Plans Agencies Can Resell",
};

/**
 * The SEO title an editor typed into Yoast for one entry, or "" when they left
 * it on Yoast's template. A CTR override for the slug wins over both.
 *
 * WPGraphQL hands back the title Yoast would print, so an untouched entry
 * comes back as "Its title - SoftVolt AI". That is not a choice anyone made:
 * the brand suffix is taken off and what is left is compared with the entry's
 * own title. Only a title that says something different counts.
 */
export function customSeoTitle(yoastTitle: string | null | undefined, entryTitle: string, slug?: string): string {
  if (slug && CTR_TITLE_OVERRIDES[slug]) return CTR_TITLE_OVERRIDES[slug];
  const brand = site.name.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
  const trimmed = (yoastTitle ?? "")
    .replace(/\s+/g, " ")
    .trim()
    .replace(new RegExp(`\\s*[-\u2014\u2013|:\\u00b7]\\s*${brand}$`, "i"), "")
    .trim();
  if (!trimmed) return "";
  return trimmed.toLowerCase() === entryTitle.replace(/\s+/g, " ").trim().toLowerCase() ? "" : trimmed;
}

/** A topic page only goes in the index once it has this many posts; below that it is a thin list of links. */
export const TOPIC_INDEX_MIN = 5;

/**
 * Whether a category or tag has a page worth linking to. A topic page under
 * the threshold is noindex, and a link to it only sends crawlers (and Screaming
 * Frog) to a page that asks to be left out, so the name is shown as a plain
 * label instead until the topic has enough posts.
 */
export const topicIsIndexed = (topic: { count?: number | null }) => (topic.count ?? 0) >= TOPIC_INDEX_MIN;
