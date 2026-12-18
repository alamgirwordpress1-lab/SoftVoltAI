import "server-only";
import { cache } from "react";
import { aboutLinks, cta, headerCta, legalLinks, nav, site, socials } from "@/content/site";
import { routeLink } from "@/lib/links/route-cta";
import { wpMenus, wpSettings, type WpMenuItem } from "@/lib/cms/wordpress";
import { cms } from "@/lib/cms";
import type { Product, ProductGroup } from "@/lib/cms/types";

/**
 * The header, the footer and the identity, from WordPress when it has them.
 *
 * The settings screen on the CMS owns the brand line, the contact details and
 * the two calls to action; the WordPress menus own the navigation. Anything an
 * editor has not filled in falls back to /content/site.ts, so the chrome is
 * never half-empty while the CMS is being set up.
 */

export interface ChromeLink {
  label: string;
  href: string;
  description?: string;
  external?: boolean;
}

export interface ChromeColumn {
  title: string;
  links: ChromeLink[];
}

export interface SiteLogo {
  src: string;
  alt: string;
  width: number;
  height: number;
}

export interface SiteChrome {
  name: string;
  tagline: string;
  description: string;
  email: string;
  location: string;
  timeZone: string;
  utcOffset: string;
  calUrl: string;
  url: string;
  markets: string[];
  nav: { services: ChromeLink; agencies: ChromeLink; products: ChromeLink; caseStudies: ChromeLink; pricing: ChromeLink; about: ChromeLink };
  aboutLinks: ChromeLink[];
  headerCta: ChromeLink;
  cta: { primary: ChromeLink; secondary: ChromeLink };
  footerColumns: ChromeColumn[] | null;
  /** The footer's bottom row: the privacy policy and the terms. */
  legalLinks: ChromeLink[];
  footerBlurb: string;
  footerNote: string;
  socials: typeof socials;
  /** The logo: an upload from the settings screen, or the one in /content/site.ts. */
  logo: SiteLogo;
  /** The logo for dark backgrounds: the footer, and the header in dark mode. */
  logoDark: SiteLogo;
  /** The two written lines inside the Services mega menu. */
  mega: { resources: string; footer: string };
  /** The Our Products menu: each product's card, and the groups they are listed under. */
  products: Pick<Product, "slug" | "name" | "group" | "badge" | "tagline" | "image">[];
  productGroups: ProductGroup[];
  /** Set when Contact Form 7 has reCAPTCHA on: the forms then send it a token. */
  recaptchaSiteKey: string;
  /** A consent banner script to load on every page, or "" for none. */
  cookieScript: string;
  /** Where this came from — useful in the admin, and in a bug report. */
  source: "wordpress" | "content";
}

const ICONS: Record<string, (typeof socials)[number]["icon"]> = {
  linkedin: "linkedin",
  facebook: "facebook",
  instagram: "instagram",
  x: "x",
  twitter: "x",
  email: "mail",
  mail: "mail",
  pinterest: "pinterest",
  youtube: "youtube",
  behance: "behance",
  dribbble: "dribbble",
  crunchbase: "crunchbase",
  clutch: "clutch",
  goodfirms: "goodfirms",
};

/** A WordPress header menu, matched onto the slots the header renders. */
/** Pages that moved: a WordPress menu still pointing at the old address goes straight to the new one. */
const MOVED: [RegExp, string][] = [
  [/^\/rates(?=$|[#?/])/, "/pricing"],
  [/^\/about#how-it-works$/, "/how-we-work"],
  [/^\/about#why$/, "/why-softvoltai"],
];
const movedHref = (href: string) => MOVED.reduce((h, [from, to]) => h.replace(from, to), href);
function movedLinks(items: WpMenuItem[]): WpMenuItem[] {
  return items.map((item) => ({ ...item, href: movedHref(item.href), ...(item.children ? { children: movedLinks(item.children) } : {}) }));
}

function navFromMenu(items: WpMenuItem[]) {
  const find = (...needles: string[]) => items.find((item) => needles.some((n) => item.href.startsWith(n) || item.label.toLowerCase().includes(n)));
  return {
    services: find("/services", "service") ?? nav.services,
    agencies: find("/for", "agency", "solutions") ?? nav.agencies,
    products: find("/products", "product") ?? nav.products,
    caseStudies: find("/case-studies", "case") ?? nav.caseStudies,
    pricing: find("/rates", "/pricing", "pricing", "rates") ?? nav.pricing,
    about: find("/about", "about") ?? nav.about,
  };
}

export const getSiteChrome = cache(async (): Promise<SiteChrome> => {
  // WordPress's products, or the ones in /content; only what the menu draws goes to the browser
  const [allProducts, productGroups] = await Promise.all([cms.getProducts(), cms.getProductGroups()]);
  const products = allProducts.map(({ slug, name, group, badge, tagline, image }) => ({ slug, name, group, badge, tagline, image }));

  const local: SiteChrome = {
    name: site.name,
    tagline: site.tagline,
    description: site.description,
    email: site.email,
    location: site.location,
    timeZone: site.timeZone,
    utcOffset: site.utcOffset,
    calUrl: site.calUrl,
    url: site.url,
    markets: [...site.markets],
    nav,
    aboutLinks: [...aboutLinks],
    headerCta,
    cta,
    footerColumns: null,
    legalLinks: [...legalLinks],
    footerBlurb: "",
    footerNote: "",
    logo: site.logo,
    logoDark: site.logoDark,
    mega: { resources: "Proof, designs and where to start.", footer: "Not sure which service fits? Send the brief — the scope tells you." },
    products,
    productGroups,
    recaptchaSiteKey: "",
    cookieScript: "",
    socials,
    source: "content",
  };

  const settings = await wpSettings();
  if (!settings) return local;

  const menus = (await wpMenus(settings.siteUrl)) ?? {};
  const header = movedLinks(menus.header ?? []);
  const footer = movedLinks(menus.footer ?? []);
  const legal = movedLinks(menus.legal ?? []);

  const wpSocials = settings.socialLinks?.length
    ? settings.socialLinks.map((link) => ({
        label: link.label,
        href: link.href,
        icon: ICONS[link.label.trim().toLowerCase()] ?? "mail",
      }))
    : null;

  return {
    ...local,
    name: settings.brandName || local.name,
    tagline: settings.tagline || local.tagline,
    description: settings.description || local.description,
    email: settings.email || local.email,
    location: settings.location || local.location,
    timeZone: settings.timeZone || local.timeZone,
    utcOffset: settings.utcOffset || local.utcOffset,
    calUrl: settings.calUrl || local.calUrl,
    url: settings.siteUrl || local.url,
    markets: settings.markets?.length ? settings.markets : local.markets,
    nav: header.length ? navFromMenu(header) : local.nav,
    // a header item's children are the dropdown under "About"
    aboutLinks: header.find((item) => item.href.startsWith("/about"))?.children?.length
      ? (header.find((item) => item.href.startsWith("/about"))?.children ?? []).map(({ label, href, description }) => ({ label, href, description }))
      : local.aboutLinks,
    headerCta: routeLink(settings.headerCta?.label ? settings.headerCta : local.headerCta),
    cta: {
      primary: routeLink(settings.ctaPrimary?.label ? settings.ctaPrimary : local.cta.primary),
      secondary: routeLink(settings.ctaSecondary?.label ? settings.ctaSecondary : local.cta.secondary),
    },
    // each top-level footer item is a column; its children are that column's links
    footerColumns: footer.length
      ? footer.map((item) => ({
          title: item.label,
          links: item.children.length ? item.children.map(({ label, href }) => ({ label, href })) : [{ label: item.label, href: item.href }],
        }))
      : null,
    // the "Legal links" menu location; until an editor fills it, the two pages from /content
    legalLinks: legal.length ? legal.map(({ label, href, external }) => ({ label, href, external })) : local.legalLinks,
    footerBlurb: settings.footerBlurb || "",
    footerNote: settings.footerNote || "",
    socials: wpSocials ?? local.socials,
    logo: settings.logo?.src ? settings.logo : local.logo,
    // an uploaded logo with no dark version is used for both, as the settings screen says
    logoDark: settings.logoDark?.src ? settings.logoDark : settings.logo?.src ? settings.logo : local.logoDark,
    mega: {
      resources: settings.megaResourcesNote || local.mega.resources,
      footer: settings.megaFooterNote || local.mega.footer,
    },
    recaptchaSiteKey: settings.recaptchaSiteKey || "",
    cookieScript: settings.cookieScript || "",
    source: "wordpress",
  };
});
