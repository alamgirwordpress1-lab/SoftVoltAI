import Link from "next/link";

/** P0 internal linking: every blog post links to its money pages.
 * Canonical URLs have no trailing slash. Anchors are descriptive,
 * matched to the post slug, with sensible defaults so no post is orphaned. */
const RULES: [RegExp, string, string][] = [
  [/google-ads/, "/services/white-label-google-ads-management", "white label Google Ads management"],
  [/maintenance/, "/services/website-maintenance", "website maintenance services"],
  [/maintenance/, "/services/wordpress-maintenance", "WordPress maintenance plans"],
  [/woocommerce/, "/services/woocommerce-development", "WooCommerce development"],
  [/wordpress/, "/services/white-label-wordpress-development", "white label WordPress development"],
  [/seo/, "/services/white-label-seo-services", "white label SEO services"],
  [/speed|core-web-vitals|performance/, "/services/website-maintenance", "website maintenance and speed care"],
];
const DEFAULTS: [string, string][] = [
  ["/services/white-label-wordpress-development", "white label WordPress development"],
  ["/services/white-label-seo-services", "white label SEO services"],
  ["/services/website-maintenance", "website maintenance services"],
];

export function RelatedServices({ slug }: { slug: string }) {
  const seen = new Set<string>();
  const links = [
    ...RULES.filter(([re]) => re.test(slug)).map(([, href, label]) => [href, label] as [string, string]),
    ...DEFAULTS,
  ]
    .filter(([href]) => !seen.has(href) && seen.add(href))
    .slice(0, 3);
  return (
    <nav aria-label="Related services" className="mt-12 rounded-2xl border border-line bg-surface p-6">
      <h2 className="text-lg font-semibold">Related services</h2>
      <p className="mt-2 text-sm text-muted">
        Need this done for your clients under your brand? Start with{" "}
        {links.map(([href, label], i) => (
          <span key={href}>
            {i > 0 ? (i === links.length - 1 ? " or " : ", ") : ""}
            <Link href={href} className="font-medium text-accent underline underline-offset-4">
              {label}
            </Link>
          </span>
        ))}
        .
      </p>
    </nav>
  );
}
