import Link from "next/link";
const RULES: [RegExp, string, string][] = [
  [/laravel/, "/services/laravel-development", "white label Laravel development"],
  [/shopify/, "/services/white-label-shopify-development", "white label Shopify development"],
  [/google-ads/, "/services/white-label-google-ads-management", "white label Google Ads management"],
  [/maintenance|malware|security|cleanup/, "/services/website-maintenance", "white label website maintenance"],
  [/maintenance|malware/, "/services/wordpress-maintenance", "white label WordPress maintenance"],
  [/woocommerce|virtual-try|try-on/, "/services/woocommerce-development", "WooCommerce development"],
  [/next-js|nextjs|headless/, "/services/headless-wordpress-development", "headless WordPress development"],
  [/voice-agent|ai-voice/, "/products/softvolt-ai-voice-agent", "WordPress voice agent plugin"],
  [/nexwordx|headless/, "/products/nexwordx", "headless WordPress page builder"],
  [/virtual-try|try-on/, "/products/ai-virtual-try-on", "WooCommerce virtual try-on plugin"],
  [/guardwall|malware|security/, "/products/ai-guardwall", "WordPress AI security plugin"],
  [/wordpress/, "/services/white-label-wordpress-development", "white label WordPress development"],
  [/seo|grow.*audience|social-media/, "/services/white-label-seo-services", "white label SEO services for agencies"],
];
const DEFAULTS: [string, string][] = [
  ["/services/white-label-wordpress-development", "white label WordPress development"],
  ["/services/white-label-seo-services", "white label SEO services for agencies"],
  ["/services/website-maintenance", "white label website maintenance"],
  ["/quote", "send a brief for a fixed-price quote"],
];
export function RelatedServices({ slug }: { slug: string }) {
  const seen = new Set<string>();
  const links = [...RULES.filter(([re]) => re.test(slug)).map(([, href, label]) => [href, label] as [string, string]), ...DEFAULTS].filter(([href]) => !seen.has(href) && seen.add(href)).slice(0, 4);
  return (
    <nav aria-label="Related services" className="mt-12 rounded-2xl border border-line bg-surface p-6">
      <h2 className="text-lg font-semibold">Related services</h2>
      <p className="mt-2 text-sm text-muted">Need this done for your clients under your brand, or for your own business? Start with{" "}{links.map(([href, label], i) => (<span key={href}>{i > 0 ? (i === links.length - 1 ? " or " : ", ") : ""}<Link href={href} className="font-medium text-accent underline underline-offset-4">{label}</Link></span>))}.</p>
    </nav>
  );
}
