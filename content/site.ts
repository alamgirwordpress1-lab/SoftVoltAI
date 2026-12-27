export const site = {
  name: "SoftVolt AI",
  // `||` rather than `??`: a host that defines the variable and leaves it empty
  // — which is what Vercel does when it imports the keys out of .env.example —
  // would otherwise leave us with an empty origin, and `new URL("")` throws
  // during the build.
  url: process.env.NEXT_PUBLIC_SITE_URL || "https://www.softvoltai.com",
  tagline: "Websites, SEO and AI automation for agencies and business owners.",
  /**
   * The logo, and the white version for dark backgrounds (the footer, and the
   * header in dark mode). Both live in /public/brand; uploads on the Headless
   * settings screen replace them.
   */
  logo: { src: "/brand/softvoltai-logo.png", alt: "SoftVolt AI", width: 669, height: 246 },
  logoDark: { src: "/brand/softvoltai-logo-white.png", alt: "SoftVolt AI", width: 663, height: 246 },
  /** Meta description and Open Graph copy: kept under 160 characters so search results do not cut it off. */
  description:
    "Websites, SEO and AI automation for agencies and business owners in the UK, US, Canada, Australia and EU: white-label for agencies, direct for owners.",
  /** The longer description, for schema.org where length is not penalised. */
  longDescription:
    "SoftVolt AI builds websites, SEO and AI automation for agencies and business owners in the UK, US, Canada, Australia and the European Union. Agencies get white-label delivery under their own brand and we never contact their clients; business owners work with us directly. WordPress, WooCommerce, headless Next.js, Payload, Sanity, Shopify, Webflow, AI automation, SEO and paid media, delivered from Dhaka with UK and US overlap hours.",
  // TODO(owner): create this mailbox on softvoltai.com before launch.
  email: "hello@softvoltai.com",
  location: "Dhaka, Bangladesh",
  timeZone: "Asia/Dhaka",
  utcOffset: "UTC+6",
  calUrl: process.env.NEXT_PUBLIC_CAL_URL ?? "https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW",
  founderLinkedIn: "https://www.linkedin.com/in/wordpress-developer-alan/",
  /** The two legal pages. They are WordPress pages (rendered by the catch-all route), so these are their slugs there. */
  privacyPath: "/privacy-policy",
  termsPath: "/terms-and-conditions",
  markets: ["United Kingdom", "United States", "Canada", "Australia", "European Union"],
  /** Proof shown on the homepage; keep llms.txt and schema in step with these. */
  proof: { websites: "300+", clients: "150+", agencyPartners: "60+", caseStudies: 15 },
  /** Starting prices shown on /pricing; keep llms.txt and schema in step. */
  startingPrices: [
    { name: "Landing page", price: 99, currency: "USD", unit: "project" },
    { name: "Website build from Figma", price: 199, currency: "USD", unit: "project" },
    { name: "Business website", price: 299, currency: "USD", unit: "project" },
    { name: "WooCommerce store", price: 399, currency: "USD", unit: "project" },
    { name: "Headless WordPress + Next.js", price: 499, currency: "USD", unit: "project" },
    { name: "Care plan", price: 99, currency: "USD", unit: "month" },
    { name: "Grow plan", price: 199, currency: "USD", unit: "month" },
    { name: "Dedicated team Essential", price: 299, currency: "USD", unit: "month" }, { name: "Dedicated team Growth", price: 399, currency: "USD", unit: "month" }, { name: "Dedicated team Premium", price: 499, currency: "USD", unit: "month" },
  ],
  /**
   * The company's own profiles elsewhere, listed as `sameAs` in the
   * organisation schema: they tell search engines these accounts and this site
   * are the same business. Only profiles that exist and belong to the company.
   */
  sameAs: [
    "https://www.linkedin.com/company/softvoltai/",
    "https://www.facebook.com/softvoltai/",
    "https://www.crunchbase.com/organization/softvolt-ai",
    "https://clutch.co/profile/softvolt-ai",
    "https://www.goodfirms.co/company/softvolt-ai", "https://www.trustpilot.com/review/softvoltai.com", "https://g.page/r/Ce1otb74tlQ3EAI/review",
  ] as string[],
};

/**
 * Header navigation: Services (mega menu), Agency Solutions (dropdown),
 * Our Products (mega menu), Case Studies, Pricing, About (dropdown), then the
 * "Book a call" button.
 */
export const nav = {
  services: { label: "Services", href: "/services" },
  agencies: { label: "Agency Solutions", href: "/for" },
  products: { label: "Our Products", href: "/products" },
  caseStudies: { label: "Case Studies", href: "/case-studies" },
  pricing: { label: "Pricing", href: "/pricing" },
  about: { label: "About SoftVolt AI", href: "/about" },
};

export const aboutLinks = [
  { label: "Our story", href: "/about#story", description: "Why an agency developer built the team behind agencies" },
  { label: "Meet the founder", href: "/about#founder", description: "The named person who scopes and builds your work" },
  { label: "How we work", href: "/how-we-work", description: "Five steps, each one written down" },
  { label: "Why SoftVolt AI", href: "/why-softvoltai", description: "White label vs freelancer vs in-house" },
  { label: "FAQ", href: "/faq", description: "What agencies ask before the first brief" },
];

export const headerCta = { label: "Book a call", href: "https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW" };

export const companyLinks = [
  { label: "About", href: "/about" },
  { label: "Partner programme", href: "/partner-programme" },
  { label: "Security & confidentiality", href: "/security" },
  { label: "Blog", href: "/blog" },
  { label: "Contact", href: "/contact" },
];

/** The footer's bottom row, until WordPress has a menu in the "Legal links" location. */
export const legalLinks = [
  { label: "Privacy policy", href: site.privacyPath },
  { label: "Terms and conditions", href: site.termsPath },
];

export const resourceLinks = [
  { label: "All services", href: "/services" },   { label: "White-label WordPress services", href: "/services/white-label-wordpress-services" },   { label: "White-label WordPress maintenance", href: "/services/white-label-wordpress-maintenance" },   { label: "Free WordPress health check", href: "/tools/free-wordpress-health-check" },   { label: "Free agency resources", href: "/resources" },
  { label: "Agency solutions", href: "/for" },
  // Case studies and Pricing are in the main menu already, so this column carries the design gallery instead
  { label: "Portfolios", href: "/portfolios" },
  { label: "How we work", href: "/how-we-work" },
  { label: "FAQ", href: "/faq" },
];

// TODO(owner): add the company's own profiles once they exist. Entries without an href are not rendered.
export const socials: { label: string; href: string; icon: "linkedin" | "mail" | "facebook" | "instagram" | "x" | "pinterest" | "youtube" | "behance" | "dribbble" | "crunchbase" | "clutch" | "goodfirms" }[] = [
  { label: "LinkedIn", href: "https://www.linkedin.com/company/softvoltai/", icon: "linkedin" },
  { label: "Email", href: "mailto:hello@softvoltai.com", icon: "mail" },
  { label: "Facebook", href: "https://www.facebook.com/softvoltai", icon: "facebook" },
  { label: "Instagram", href: "https://www.instagram.com/alamgirwordpress1/", icon: "instagram" },
  { label: "Pinterest", href: "https://www.pinterest.com/alamgirwordpress1/", icon: "pinterest" },
  { label: "YouTube", href: "https://www.youtube.com/@SoftVoltAIofficial", icon: "youtube" },
    { label: "X", href: "", icon: "x" },
];

export const cta = {
  primary: { label: "Send us a brief", href: "/quote" },
  secondary: { label: "Book a 20-min scoping call", href: "https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW" },
  tertiary: { label: "See services & rates", href: "/services" },
};
