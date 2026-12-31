import Link from "next/link";
// Striking-distance internal links (Search Console, 3 months to 2026-12-29).
// Specific query anchors first; first rule for an href wins.
const RULES: [RegExp, string, string][] = [
  [/shopify.*(design|agency|store)/, "/services/shopify-development", "white label Shopify web design"],
  [/laravel.*agency/, "/services/laravel-development", "white label Laravel development agency"],
  [/laravel/, "/services/laravel-development", "white label Laravel development"],
  [/shopify/, "/services/shopify-development", "white label Shopify development"],
  [/google-ads/, "/services/white-label-google-ads-management", "white label Google Ads management"],
  [/cro|conversion/, "/services/conversion-rate-optimisation", "white label CRO agency"],
  [/domain|migration|rebrand|redirect|301/, "/blog/domain-change-seo-rankings-backlinks", "domain change SEO: rankings and backlinks"],
  [/domain|migration|rebrand|redirect|301/, "/services/website-migration", "website migration without losing rankings"],
  [/seo.*(pricing|rates|cost)|pricing.*seo/, "/blog/white-label-seo-pricing", "white label SEO pricing"],
  [/seo-tools|free-seo|keyword-research|backlink/, "/blog/free-seo-tools", "75 free SEO tools for 2026"],
  [/maintenance|wordpress-(update|error)|malware|security|cleanup/, "/services/white-label-wordpress-maintenance", "white label WordPress maintenance"],
  [/maintenance|malware|security|cleanup/, "/services/website-maintenance", "white label website maintenance"],
  [/woocommerce|virtual-try|try-on/, "/services/woocommerce-development", "WooCommerce development"],
  [/next-js|nextjs|headless/, "/services/headless-wordpress-development", "headless WordPress development"],
  [/voice-agent|ai-voice/, "/products/softvolt-ai-voice-agent", "WordPress voice agent plugin"],
  [/nexwordx|headless/, "/products/nexwordx", "headless WordPress page builder"],
  [/virtual-try|try-on/, "/products/woocommerce-virtual-try-on", "WooCommerce virtual try-on plugin"],
  [/guardwall|malware|security/, "/products/softvoltai-bodyguard", "WordPress AI security plugin"],
  [/wordpress/, "/services/white-label-wordpress-development", "white label WordPress development"],
  [/seo|grow.*audience|social-media/, "/services/white-label-seo-services", "white label SEO services for agencies"],
];
const DEFAULTS: [string, string][] = [
  ["/services/white-label-wordpress-development", "white label WordPress development"],
  ["/services/white-label-seo-services", "white label SEO services for agencies"],
  ["/services/white-label-google-ads-management", "white label Google Ads management"],
  ["/services/shopify-development", "white label Shopify development"], ["/services/laravel-development", "white label Laravel development"], ["/services/website-maintenance", "white label website maintenance"],
];
export function RelatedServices({ slug }: { slug: string }) {
  const seen = new Set<string>();
  const links = [...RULES.filter(([re]) => re.test(slug)).map(([, href, label]) => [href, label] as [string, string]), ...DEFAULTS].filter(([href]) => href !== `/blog/${slug}` && !seen.has(href) && seen.add(href)).slice(0, 6);
  return (
    <nav aria-label="Related services" className="mt-12 rounded-2xl border border-line bg-surface p-6">
      <h2 className="text-lg font-semibold">Related services</h2>
      <p className="mt-2 text-sm text-muted">Need this done for your clients under your brand, or for your own business? Start with{" "}{links.map(([href, label], i) => (<span key={href}>{i > 0 ? (i === links.length - 1 ? " or " : ", ") : ""}<Link href={href} className="font-medium text-accent underline underline-offset-4">{label}</Link></span>))}.</p>
    </nav>
  );
}
