import type { NextConfig } from "next";
import path from "path";

/**
 * Case studies whose clients asked not to be named (Nov 2026): the new slug,
 * and every slug the page had before. The slug is changed in WordPress too,
 * so change it there first — a redirect to a slug WordPress does not have yet
 * is a 404.
 */
const UNNAMED_CASE_STUDIES: Record<string, string[]> = {
  "headless-wordpress-nextjs-uk-aggregates-supplier": ["headless-wordpress-nextjs-bulk-bag-man-uk", "bulk-bag-man"],
  "woocommerce-store-maintenance-uk-pool-heating-retailer": ["woocommerce-store-maintenance-heat-pumps-4-pools-uk", "heat-pumps-4-pools"],
  "woocommerce-store-uk-renewable-energy-company": ["woocommerce-store-ascent-energy-uk-renewables", "ascent-energy"],
  "technical-seo-wordpress-site-uk-seo-agency": ["technical-seo-wordpress-seo-agency-in-essex-uk", "seo-agency-in-essex"],
  "agency-website-uk-experiential-marketing-agency": ["agency-website-rwd-agency-uk-experiential-marketing", "rwd-agency"],
  "manufacturer-website-uk-partitioning-company": ["manufacturer-website-komfort-partitioning-uk", "komfort-partitioning"],
};

/** The three every response needs, scripts and pictures included: a crawler checks them on everything. */
const baseSecurityHeaders = [
  { key: "X-Content-Type-Options", value: "nosniff" },
  { key: "X-Frame-Options", value: "SAMEORIGIN" },
  { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
];

const securityHeaders = [
  ...baseSecurityHeaders,
  // the microphone is allowed for this origin only: Volt, the site's assistant, listens when a visitor talks to it
  { key: "Permissions-Policy", value: "camera=(), microphone=(self), geolocation=()" },
  // HTTPS only, for two years, on this host and anything under it
  { key: "Strict-Transport-Security", value: "max-age=63072000; includeSubDomains" },
  // A broad Content-Security-Policy: scripts, styles and media stay on HTTPS, plugins (object/embed) are
  // blocked, <base> can't be hijacked and only this origin may frame the site. Third-party hosts are
  // allowed over https: because Google Tag Manager, reCAPTCHA and CookieYes load scripts from several domains.
  {
    key: "Content-Security-Policy",
    value: [
      "default-src 'self'",
      "script-src 'self' 'unsafe-inline' 'unsafe-eval' https: blob:",
      "style-src 'self' 'unsafe-inline' https:",
      "img-src 'self' data: blob: https:",
      "font-src 'self' data: https:",
      "connect-src 'self' https: wss:",
      "media-src 'self' data: blob: https:",
      "frame-src 'self' https:",
      "worker-src 'self' blob:",
      "object-src 'none'",
      "base-uri 'self'",
      "form-action 'self' https:",
      "frame-ancestors 'self'",
      // only on the real site: on http://localhost it turns every same-origin frame
      // (the portfolio previews) into an https:// request that cannot connect
      ...(process.env.NODE_ENV === "production" ? ["upgrade-insecure-requests"] : []),
    ].join("; "),
  },
];

/**
 * Vercel sets VERCEL_ENV on every deployment: "production" for the live site,
 * "preview" for every branch and pull request. A preview is a full copy of the
 * site on a public URL, so it tells search engines to stay out: a preview in
 * the index competes with the real page. Production, and a build anywhere
 * else, sends nothing extra.
 */
const isPreviewDeployment = Boolean(process.env.VERCEL_ENV) && process.env.VERCEL_ENV !== "production";

const nextConfig: NextConfig = {
  reactStrictMode: true,
  // inlineCss is off: it copied the whole stylesheet (~90 kB) into every page's
  // HTML and into every route's server manifest. Pages were 600–900 kB of HTML and
  // the server bundle outgrew the 3 MB Cloudflare Workers free-plan limit. The CSS
  // is now one hashed, immutable file the browser caches after the first page.
  // OneDrive + Windows: pin the tracing/turbopack root so Next never walks up
  // into the home directory looking for a lockfile.
  outputFileTracingRoot: path.join(process.cwd()),
  turbopack: { root: path.join(process.cwd()) },
  images: {
    formats: ["image/avif", "image/webp"],
    // next/image puts the largest width in the plain src that crawlers and old browsers fetch.
    // 1440 covers the widest picture on the site (a banner at about 1100px) on a sharp laptop
    // screen, and keeps every src under 100 kB: at 1920 the blog and guide pictures were
    // 120–140 kB, which Screaming Frog reports as "Images over 100 kB".
    deviceSizes: [640, 750, 828, 1080, 1200, 1440],
    // media lives on the WordPress install; Next optimises it and caches the
    // result at the edge, so the CMS serves each original once
    remotePatterns: [{ protocol: "https", hostname: "cms.softvoltai.com", pathname: "/wp-content/uploads/**" }],
    // WordPress never rewrites an upload in place — a replaced image gets a new
    // file name — so an optimised copy can stay cached for a month instead of
    // the default four hours. Fewer re-optimisations, fewer slow first loads.
    minimumCacheTTL: 2678400,
  },
  async headers() {
    return [
      { source: "/(.*)", headers: securityHeaders },
      // Vercel serves the scripts under /_next/static and the pictures /_next/image
      // makes before these rules run, so they never got the headers above. vercel.json
      // adds the three basic ones there; this line covers the same files anywhere else.
      { source: "/_next/:path*", headers: baseSecurityHeaders },
      ...(isPreviewDeployment ? [{ source: "/(.*)", headers: [{ key: "X-Robots-Tag", value: "noindex, nofollow" }] }] : []),
      // Pictures in /public keep their names across deploys, so a browser keeps
      // them a day and refreshes them in the background for a week after. The
      // hashed files under /_next are left alone: they are already immutable.
      {
        source: "/:file((?!_next/).+\\.(?:png|jpe?g|svg|webp|avif|gif|ico))",
        headers: [{ key: "Cache-Control", value: "public, max-age=86400, stale-while-revalidate=604800" }],
      },
    ];
  },
  async redirects() {
    // /work became /case-studies
    return [
      { source: "/free-seo-tools", destination: "/blog/free-seo-tools", statusCode: 301 }, { source: "/tools/agency-margin-calculator", destination: "/tools/white-label-margin-calculator", permanent: true }, { source: "/white-label-pricing", destination: "/white-label-web-design-pricing-2026", permanent: true }, { source: "/compare/white-label-vs-in-house", destination: "/white-label-web-design-pricing-2026", permanent: true }, { source: "/work", destination: "/case-studies", permanent: true }, { source: "/book-a-call", destination: "https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW", permanent: false }, { source: "/blog/topic/uncategorized", destination: "/blog", permanent: true }, { source: "/blog/softvoltai-is-a-software-company-that-helps-agencies-and-businesses-grow-faster-with-websites-seo-and-ai", destination: "/about", permanent: true }, { source: "/blog/softvoltai-is-a-software-company-that-helps-agencies-and-businesses-grow-faster-with-websites-seo-and-ai-solutions", destination: "/about", permanent: true },
      { source: "/services/white-label-seo", destination: "/services/white-label-seo-services", permanent: true },
      { source: "/for-agencies", destination: "/partner-programme", permanent: true },       { source: "/services/local-seo", destination: "/services/local-seo-services", permanent: true },       { source: "/services/technical-seo", destination: "/services/technical-seo-services", permanent: true },
      { source: "/tools/seo-audit", destination: "/services/technical-seo-services", permanent: true },
      // /rates became /pricing: the word agencies search for
      { source: "/rates", destination: "/pricing", permanent: true }, { source: "/services/white-label-laravel-development", destination: "/services/laravel-development", permanent: true }, { source: "/products/ai-guardwall", destination: "/products/softvoltai-bodyguard", permanent: true }, { source: "/blog/softvoltai-is-software-volt-ai-based-powerful-software-company-in-the-world", destination: "/about", permanent: true }, { source: "/blog/softvoltai-is-software-volt-ai-based-powerfull-software-company-in-the-world", destination: "/about", permanent: true },{ source: "/services/white-label-shopify-development", destination: "/services/shopify-development", permanent: true }, { source: "/services/wordpress-development", destination: "/services/white-label-wordpress-development", permanent: true }, { source: "/services/google-ads-management", destination: "/services/white-label-google-ads-management", permanent: true }, { source: "/services/white-label-google-ads", destination: "/services/white-label-google-ads-management", permanent: true }, { source: "/services/white-label-website-maintenance", destination: "/services/website-maintenance", permanent: true }, { source: "/services/seo-services", destination: "/services/white-label-seo-services", permanent: true }, { source: "/services/laravel", destination: "/services/laravel-development", permanent: true }, { source: "/services/shopify", destination: "/services/shopify-development", permanent: true },{ source: "/services/wordpress-maintenance", destination: "/services/website-maintenance", permanent: true },{ source: "/blog/woocommerce-for-agencies-white-label-development", destination: "/blog/white-label-woocommerce-development", permanent: true },{ source: "/blog/white-label-seo-pricing-for-agencies", destination: "/blog/white-label-seo-pricing", permanent: true },
      // AI SEO Engine became AI SEO Audit, Nov 2026: the address now carries the product name
      { source: "/products/softvoltai-ai-seo-engine", destination: "/products/ai-seo-audit", permanent: true }, { source: "/products/ai-virtual-try-on", destination: "/products/woocommerce-virtual-try-on", permanent: true },
      // case studies moved to keyword slugs (service, client, market), Nov 2026
      { source: "/case-studies/green-pathway", destination: "/case-studies/custom-wordpress-website-green-pathway-us-consultancy", permanent: true },
      { source: "/case-studies/gfc-fans-bd", destination: "/case-studies/woocommerce-store-gfc-fans-bd-bangladesh", permanent: true },
      { source: "/case-studies/i-am-a-house-head", destination: "/case-studies/ecommerce-store-im-a-househead-us-apparel-brand", permanent: true },
      { source: "/case-studies/the-artel-collection", destination: "/case-studies/woocommerce-store-the-artel-collection-us-jewellery", permanent: true },
      { source: "/case-studies/chorne-law", destination: "/case-studies/law-firm-website-chorne-law-new-york", permanent: true },
      { source: "/case-studies/yume-nihongo", destination: "/case-studies/wordpress-education-website-yume-nihongo-bangladesh", permanent: true },
      { source: "/case-studies/ronemus-vilensky", destination: "/case-studies/wordpress-acf-law-firm-website-ronemus-vilensky-us", permanent: true },
      { source: "/case-studies/patriot-insurance", destination: "/case-studies/full-stack-wordpress-patriot-insurance-us", permanent: true },
      { source: "/case-studies/mobiledokan24", destination: "/case-studies/woocommerce-store-mobiledokan24-bangladesh", permanent: true },
      // six clients asked not to be named, Nov 2026: their case studies lost the name from
      // the title and the address, and every address they ever had points at the new one
      ...Object.entries(UNNAMED_CASE_STUDIES).flatMap(([to, from]) =>
        from.map((old) => ({ source: `/case-studies/${old}`, destination: `/case-studies/${to}`, permanent: true })),
      ),
      {source:"/blog/how-to-grow-your-online-audience-organically",destination:"/blog/grow-social-media-audience-organically",permanent:true},
      {source:"/terms",destination:"/terms-and-conditions",permanent:true},
      {source:"/privacy",destination:"/privacy-policy",permanent:true},
    ];
  
  },
};

export default nextConfig;
