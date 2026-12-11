import "server-only";
import type { AgencyType, CaseStory, CityClock, Client, ComparisonRow, EngagementModel, Faq, PillarGroup, Pillar, ProcessStep, Product, ProductDetail, ProductGroup, ProductPlan, Promise as SitePromise, Service, ServiceDetail, TechItem, Testimonial, WorkItem } from "@/lib/cms/types";
import type { TeamMember } from "@/content/founder";
import { lines, plain, wpQuery, wpReady, wpTry } from "@/lib/wp/client";
import { AGENCY_TYPES, ALL_SLUGS, CASE_STUDIES, CASE_STUDY_STORIES, MENUS, PAGE_BY_URI, POST_BY_SLUG, POSTS, PRODUCTS, SERVICES, SIMPLE_COLLECTIONS, SITE_SETTINGS } from "@/lib/wp/queries";
import { mergeCopy, type Raw } from "@/lib/cms/copy";
import { productTemplate } from "@/content/copy/product";
import { customSeoTitle } from "@/lib/seo/titles";

/**
 * WordPress, mapped onto the types the pages already use.
 *
 * Nothing above this file knows where content comes from: every function here
 * returns exactly what the matching file in /content returns, or null when
 * WordPress has nothing to say — at which point lib/cms/index.ts uses the
 * local content instead. That is what makes the migration safe to do one
 * content type at a time.
 */

const PILLARS: Pillar[] = ["build", "automate", "grow", "support"];
const isPillar = (value: string): value is Pillar => (PILLARS as string[]).includes(value);

/* ------------------------------------------------------------------ header */

export interface WpLink {
  label: string;
  href: string;
}

export interface WpSettings {
  comparisonSource: WpLink;
  brandName: string;
  tagline: string;
  description: string;
  email: string;
  location: string;
  timeZone: string;
  utcOffset: string;
  calUrl: string;
  siteUrl: string;
  markets: string[];
  footerBlurb: string;
  footerNote: string;
  socialLinks: WpLink[];
  ctaPrimary: WpLink;
  ctaSecondary: WpLink;
  headerCta: WpLink;
  /** The logo an editor uploaded on the settings screen, or null for the built-in mark. */
  logo: WpSettingsImage | null;
  logoDark: WpSettingsImage | null;
  megaResourcesNote: string;
  megaFooterNote: string;
  cf7BriefId: string;
  cf7ContactId: string;
  /** Contact Form 7's reCAPTCHA site key, or "" when reCAPTCHA is off. */
  recaptchaSiteKey: string;
  /** The consent banner's script, loaded by the front end. Empty for no banner. */
  cookieScript: string;
}

/** A picture chosen in the media library, as the settings screen hands it over. */
export interface WpSettingsImage {
  src: string;
  alt: string;
  width: number;
  height: number;
}

export async function wpSettings(): Promise<WpSettings | null> {
  const data = await wpTry<{ siteSettings: WpSettings | null }>(SITE_SETTINGS, { tags: ["wp:settings"] });
  return data?.siteSettings?.brandName ? data.siteSettings : null;
}

export interface WpMenuItem extends WpLink {
  description?: string;
  external?: boolean;
  children: WpMenuItem[];
}

interface RawMenuItem {
  id: string;
  label: string;
  uri: string | null;
  url: string | null;
  target: string | null;
  description: string | null;
  childItems?: { nodes: RawMenuItem[] };
}

/** A WordPress menu URL is absolute; the front end wants a path of its own. */
function menuHref(item: RawMenuItem, siteUrl: string): { href: string; external: boolean } {
  const raw = item.uri || item.url || "/";
  if (/^https?:\/\//i.test(raw)) {
    const inside = siteUrl && raw.startsWith(siteUrl);
    return inside ? { href: raw.slice(siteUrl.length) || "/", external: false } : { href: raw, external: true };
  }
  return { href: raw.startsWith("/") ? raw : `/${raw}`, external: false };
}

function toMenuItem(item: RawMenuItem, siteUrl: string): WpMenuItem {
  const { href, external } = menuHref(item, siteUrl);
  return {
    label: plain(item.label),
    href,
    external,
    description: item.description ? plain(item.description) : undefined,
    children: (item.childItems?.nodes ?? []).map((child) => toMenuItem(child, siteUrl)),
  };
}

export async function wpMenus(siteUrl = ""): Promise<Record<string, WpMenuItem[]> | null> {
  const data = await wpTry<{ menus: { nodes: { locations: string[] | null; menuItems: { nodes: RawMenuItem[] } }[] } }>(MENUS, { tags: ["wp:menus"] });
  const nodes = data?.menus?.nodes ?? [];
  if (!nodes.length) return null;

  const byLocation: Record<string, WpMenuItem[]> = {};
  for (const menu of nodes) {
    for (const location of menu.locations ?? []) {
      byLocation[location.toLowerCase()] = (menu.menuItems?.nodes ?? []).map((item) => toMenuItem(item, siteUrl));
    }
  }
  return Object.keys(byLocation).length ? byLocation : null;
}

/* ---------------------------------------------------------------- services */

interface RawService {
  slug: string;
  title: string;
  /** The service's own editor: the long-form body, HTML already formatted by WordPress. */
  content: string | null;
  orderIndex: number;
  seo: RawSeo | null;
  pillars: { nodes: { slug: string; name: string; description: string | null }[] };
  serviceFields: {
    heading: string | null;
    summary: string | null;
    intro: string | null;
    deliverables: string | null;
    signals: string | null;
    stack: string | null;
    seoDescription: string | null;
    agencyTypes: { nodes: { slug: string }[] } | null;
  } | null;
}

/** An H2 that opens the questions: "Questions agencies ask…", "FAQ", "Frequently asked questions". */
const FAQ_HEADING = /<h2\b[^>]*>(?:(?!<\/h2>)[\s\S])*?\b(?:questions|faqs?)\b(?:(?!<\/h2>)[\s\S])*<\/h2>/i;
const QUESTION = /<h3\b[^>]*>([\s\S]*?)<\/h3>/gi;

/**
 * The long-form body and its questions, from one editor. Everything above an
 * H2 about questions is the body; under that H2, each H3 is a question and
 * whatever follows it, up to the next H3, is its answer. The questions then
 * render in the page's own FAQ band, so an editor writes one document and the
 * design stays the design. A body with no such H2 is all body.
 */
function splitServiceBody(html: string | null | undefined): { body?: string; faqHeading?: string; faqs: { question: string; answer: string }[] } {
  const content = html?.trim();
  if (!content) return { faqs: [] };

  const heading = FAQ_HEADING.exec(content);
  if (!heading) return { body: content, faqs: [] };

  let body = content.slice(0, heading.index).trim() || undefined;
  const rest = content.slice(heading.index + heading[0].length);
  // A trailing "Related…" paragraph after the last answer is not part of that
  // answer: keep it, links intact, at the end of the body instead.
  const relatedIndex = rest.lastIndexOf("<p>Related");
  const hasRelated = relatedIndex >= 0 && !rest.slice(relatedIndex).includes("<h3");
  const faqRest = hasRelated ? rest.slice(0, relatedIndex) : rest;
  if (hasRelated) body = [body, rest.slice(relatedIndex).trim()].filter(Boolean).join("\n");
  const marks = [...faqRest.matchAll(QUESTION)];
  const faqs = marks
    .map((mark, i) => {
      const start = (mark.index ?? 0) + mark[0].length;
      const end = i + 1 < marks.length ? (marks.at(i + 1)?.index ?? faqRest.length) : faqRest.length;
      // an answer of several paragraphs reads as one, with a space where each paragraph ended
      const answer = plain(faqRest.slice(start, end).replace(/<\/(p|li|div)>/gi, " ").replace(/\s+/g, " "));
      return { question: plain(mark[1]), answer };
    })
    .filter((faq) => faq.question && faq.answer);

  // an H2 about questions with no H3 under it is ordinary body text after all
  return faqs.length ? { body, faqHeading: plain(heading[0]) || undefined, faqs } : { body: content, faqs: [] };
}

export interface WpServices {
  pillars: PillarGroup[];
  services: Service[];
  details: Record<string, ServiceDetail>;
}

export async function wpServices(): Promise<WpServices | null> {
  const data = await wpTry<{ services: { nodes: RawService[] } }>(SERVICES, { tags: ["wp:service"] });
  const nodes = data?.services?.nodes ?? [];
  if (!nodes.length) return null;

  const services: Service[] = [];
  const details: Record<string, ServiceDetail> = {};
  const groups = new Map<Pillar, PillarGroup>();

  for (const node of nodes) {
    const term = node.pillars?.nodes?.[0];
    const pillar = term && isPillar(term.slug) ? term.slug : "build";
    const fields = node.serviceFields;
    const { body, faqHeading, faqs } = splitServiceBody(node.content);

    const service: Service = {
      slug: node.slug,
      name: plain(node.title),
      pillar,
      summary: plain(fields?.summary ?? ""),
    };
    services.push(service);

    details[node.slug] = {
      title: plain(fields?.heading ?? node.title),
      intro: plain(fields?.intro ?? ""),
      deliverables: lines(fields?.deliverables),
      signals: lines(fields?.signals),
      stack: lines(fields?.stack),
      seo: plain(node.seo?.metaDesc || fields?.seoDescription || ""),
      seoTitle: plain(node.seo?.title ?? "") || undefined,
      agencyTypes: (fields?.agencyTypes?.nodes ?? []).map((a) => a.slug),
      // the service's editor: the body, and the questions under its FAQ heading; an empty editor is no section at all
      body,
      faqHeading,
      faqs,
    };

    if (term && isPillar(term.slug) && !groups.has(pillar)) {
      groups.set(pillar, { id: pillar, name: plain(term.name), tagline: plain(term.description ?? ""), services: [] });
    }
    groups.get(pillar)?.services.push(service);
  }

  // the four pillars keep their published order, whatever order the terms came back in
  const pillars = PILLARS.map((id) => groups.get(id)).filter((group): group is PillarGroup => Boolean(group));
  return { pillars, services, details };
}

/* ----------------------------------------------------------- agency types */

interface RawAgencyType {
  slug: string;
  title: string;
  agencyTypeFields: {
    problem: string | null;
    relief: string | null;
    intro: string | null;
    workflow: string | null;
    seoDescription: string | null;
    services: { nodes: { slug: string }[] } | null;
  } | null;
}

export async function wpAgencyTypes(): Promise<AgencyType[] | null> {
  const data = await wpTry<{ agencyTypes: { nodes: RawAgencyType[] } }>(AGENCY_TYPES, { tags: ["wp:agency_type"] });
  const nodes = data?.agencyTypes?.nodes ?? [];
  if (!nodes.length) return null;

  return nodes.map((node) => ({
    slug: node.slug,
    name: plain(node.title),
    problem: plain(node.agencyTypeFields?.problem ?? ""),
    relief: plain(node.agencyTypeFields?.relief ?? ""),
    intro: plain(node.agencyTypeFields?.intro ?? ""),
    services: (node.agencyTypeFields?.services?.nodes ?? []).map((s) => s.slug),
    workflow: lines(node.agencyTypeFields?.workflow),
    seo: plain(node.agencyTypeFields?.seoDescription ?? ""),
  }));
}

/* ------------------------------------------------------------ case studies */

interface RawCaseStudy {
  slug: string;
  title: string;
  featuredImage: { node: { sourceUrl: string; altText: string | null } } | null;
  workCategories: { nodes: { name: string }[] };
  regions: { nodes: { name: string }[] };
  caseStudyFields: {
    client: string | null;
    role: string | null;
    summary: string | null;
    delivered: string | null;
    stack: string | null;
    liveUrl: string | null;
  } | null;
}

export interface WpWork {
  work: WorkItem[];
  categories: string[];
}

export async function wpWork(): Promise<WpWork | null> {
  const data = await wpTry<{ caseStudies: { nodes: RawCaseStudy[] } }>(CASE_STUDIES, { tags: ["wp:case_study"] });
  const nodes = data?.caseStudies?.nodes ?? [];
  if (!nodes.length) return null;

  const work: WorkItem[] = nodes.map((node) => ({
    slug: node.slug,
    title: plain(node.title),
    client: plain(node.caseStudyFields?.client ?? ""),
    region: plain(node.regions?.nodes?.[0]?.name ?? ""),
    category: plain(node.workCategories?.nodes?.[0]?.name ?? ""),
    summary: plain(node.caseStudyFields?.summary ?? ""),
    stack: lines(node.caseStudyFields?.stack),
    url: node.caseStudyFields?.liveUrl || undefined,
    // WordPress shrinks tall uploads (full-page screenshots) to a "-scaled" copy and keeps the
    // original beside it, so point at the original to keep the screenshot sharp.
    image: node.featuredImage?.node?.sourceUrl?.replace(/-scaled(\.[a-z0-9]+)$/i, "$1") || undefined,
    // the full-page screenshot is hundreds of kilobytes; lists and banners show the
    // top of it, cut once by app/shots, and only load the whole page when hovered
    thumb: node.featuredImage?.node?.sourceUrl ? `/shots/${node.slug}.webp` : undefined,
    role: plain(node.caseStudyFields?.role ?? ""),
    delivered: lines(node.caseStudyFields?.delivered),
  }));

  // "All" first, then the categories in the order the builds are published in
  const categories = ["All", ...[...new Set(work.map((w) => w.category).filter(Boolean))]];
  return { work, categories };
}

interface RawCaseStory {
  slug: string;
  caseStudyStory: {
    overview: string | null;
    challenges: string | null;
    solutions: string | null;
    outcome: string | null;
    reviewQuote: string | null;
    reviewName: string | null;
    reviewRole: string | null;
    reviewCompany: string | null;
    reviewConsent: string | null;
  } | null;
}

/**
 * What an editor wrote in each case study's "Story" box, by slug. Only the
 * parts that were filled in: an empty one keeps the draft in content/.
 * Null while the theme has no Story box yet, or WordPress is unreachable.
 */
export async function wpCaseStudyStories(): Promise<Record<string, Partial<CaseStory>> | null> {
  const data = await wpTry<{ caseStudies: { nodes: RawCaseStory[] } }>(CASE_STUDY_STORIES, { tags: ["wp:case_study"] });
  const nodes = data?.caseStudies?.nodes;
  if (!nodes) return null;

  const stories: Record<string, Partial<CaseStory>> = {};
  for (const node of nodes) {
    const f = node.caseStudyStory;
    if (!f) continue;
    const story: Partial<CaseStory> = {};
    const overview = lines(f.overview).map(plain);
    if (overview.length) story.overview = overview;
    // line N of "How we solved it" answers line N of "What made it complex"
    const problems = lines(f.challenges).map(plain);
    const solutions = lines(f.solutions).map(plain);
    if (problems.length) story.challenges = problems.map((problem, i) => ({ problem, solution: solutions[i] ?? "" }));
    const outcome = lines(f.outcome).map(plain);
    if (outcome.length) story.outcome = outcome;
    // a review without a recorded permission is not published, ever
    if (f.reviewQuote?.trim() && f.reviewName?.trim() && f.reviewConsent?.trim()) {
      story.review = {
        quote: plain(f.reviewQuote),
        name: plain(f.reviewName),
        role: plain(f.reviewRole) || undefined,
        company: plain(f.reviewCompany) || undefined,
      };
    }
    if (Object.keys(story).length) stories[node.slug] = story;
  }
  return stories;
}

/* ------------------------------------------------------ everything smaller */

interface RawSimple {
  processSteps: { nodes: { slug: string; title: string; processStepFields: { stepKey: string | null; turnaround: string | null; summary: string | null; artefact: string | null } | null }[] };
  plans: { nodes: { slug: string; title: string; planFields: { planKey: string | null; bestFor: string | null; includes: string | null; priceFrom: string | null; period: string | null; badge: string | null } | null }[] };
  faqs: { nodes: { slug: string; title: string; faqGroups: { nodes: { slug: string }[] }; faqFields: { answer: string | null } | null }[] };
  promises: { nodes: { slug: string; title: string; promiseFields: { promiseKey: string | null; detail: string | null } | null }[] };
  clauses: { nodes: { slug: string; title: string; clauseFields: { body: string | null } | null }[] };
  teamMembers: { nodes: { slug: string; title: string; featuredImage: { node: { sourceUrl: string } } | null; teamFields: { role: string | null; headline: string | null; bio: string | null; quote: string | null; facts: string | null; linkedin: string | null } | null }[] };
  testimonials: { nodes: { slug: string; title: string; testimonialFields: { quote: string | null; personName: string | null; personRole: string | null; agency: string | null; country: string | null; work: string | null; consent: string | null } | null }[] };
  clients: { nodes: { slug: string; title: string; featuredImage: { node: { sourceUrl: string } } | null; clientFields: { country: string | null; work: string | null; url: string | null; featured: boolean | null; logoFill: boolean | null } | null }[] };
  stackItems: { nodes: { slug: string; title: string; stackFields: { group: string | null } | null }[] };
  comparisonRows: { nodes: { slug: string; title: string; comparisonFields: { inHouse: string | null; freelancer: string | null; us: string | null } | null }[] };
  clocks: { nodes: { slug: string; title: string; clockFields: { timeZone: string | null; short: string | null } | null }[] };
}

export interface WpCollections {
  process: ProcessStep[];
  plans: EngagementModel[];
  faqs: Faq[];
  pricingFaqs: Faq[];
  promises: SitePromise[];
  clauses: { title: string; body: string }[];
  team: TeamMember[];
  testimonials: Testimonial[];
  featuredClients: { id: string; name: string; work: string; country: Client["country"]; logo?: string; logoFill?: boolean }[];
  stack: TechItem[];
  comparison: ComparisonRow[];
  clocks: CityClock[];
}

export async function wpCollections(): Promise<WpCollections | null> {
  const data = await wpTry<RawSimple>(SIMPLE_COLLECTIONS, {
    tags: ["wp:process_step", "wp:plan", "wp:faq", "wp:promise", "wp:clause", "wp:team_member", "wp:testimonial", "wp:client", "wp:stack_item", "wp:comparison_row", "wp:clock"],
  });
  if (!data) return null;

  const faqNodes = data.faqs?.nodes ?? [];
  const isPricing = (node: (typeof faqNodes)[number]) => (node.faqGroups?.nodes ?? []).some((g) => g.slug === "pricing" || g.slug === "rates");

  const collections: WpCollections = {
    process: (data.processSteps?.nodes ?? []).map((node) => ({
      id: node.processStepFields?.stepKey || node.slug,
      name: plain(node.title),
      turnaround: plain(node.processStepFields?.turnaround ?? ""),
      summary: plain(node.processStepFields?.summary ?? ""),
      artefact: node.processStepFields?.artefact || node.slug,
    })),
    plans: (data.plans?.nodes ?? []).map((node) => ({
      id: node.planFields?.planKey || node.slug,
      name: plain(node.title),
      bestFor: plain(node.planFields?.bestFor ?? ""),
      includes: lines(node.planFields?.includes),
      // an empty price is a quote-only tier, which the front end renders as "Let us talk"
      from: node.planFields?.priceFrom ? plain(node.planFields.priceFrom) : null,
      period: node.planFields?.period ? plain(node.planFields.period) : undefined,
      badge: node.planFields?.badge ? plain(node.planFields.badge) : undefined,
    })),
    faqs: faqNodes.filter((node) => !isPricing(node)).map((node) => ({ q: plain(node.title), a: plain(node.faqFields?.answer ?? "") })),
    pricingFaqs: faqNodes.filter(isPricing).map((node) => ({ q: plain(node.title), a: plain(node.faqFields?.answer ?? "") })),
    promises: (data.promises?.nodes ?? []).map((node) => ({
      id: node.promiseFields?.promiseKey || node.slug,
      label: plain(node.title),
      detail: plain(node.promiseFields?.detail ?? ""),
    })),
    clauses: (data.clauses?.nodes ?? []).map((node) => ({ title: plain(node.title), body: plain(node.clauseFields?.body ?? "") })),
    team: (data.teamMembers?.nodes ?? []).map((node) => ({
      name: plain(node.title),
      role: plain(node.teamFields?.role ?? ""),
      photo: node.featuredImage?.node?.sourceUrl ?? "",
      headline: node.teamFields?.headline ? plain(node.teamFields.headline) : undefined,
      bio: node.teamFields?.bio ? plain(node.teamFields.bio) : undefined,
      quote: node.teamFields?.quote ? plain(node.teamFields.quote) : undefined,
      facts: lines(node.teamFields?.facts),
      linkedin: node.teamFields?.linkedin ?? "",
    })),
    // a testimonial without a recorded permission is not published, ever
    testimonials: (data.testimonials?.nodes ?? [])
      .filter((node) => Boolean(node.testimonialFields?.consent?.trim()))
      .map((node) => ({
        quote: plain(node.testimonialFields?.quote ?? ""),
        name: plain(node.testimonialFields?.personName ?? ""),
        role: plain(node.testimonialFields?.personRole ?? ""),
        agency: plain(node.testimonialFields?.agency ?? ""),
        country: plain(node.testimonialFields?.country ?? ""),
        work: plain(node.testimonialFields?.work ?? ""),
      })),
    featuredClients: (data.clients?.nodes ?? [])
      .filter((node) => node.clientFields?.featured)
      .map((node) => ({
        id: node.slug,
        name: plain(node.title),
        work: plain(node.clientFields?.work ?? ""),
        country: (plain(node.clientFields?.country ?? "UK") as Client["country"]) || "UK",
        logo: node.featuredImage?.node?.sourceUrl || undefined,
        logoFill: node.clientFields?.logoFill ?? undefined,
      })),
    stack: (data.stackItems?.nodes ?? []).map((node) => ({
      name: plain(node.title),
      group: plain(node.stackFields?.group ?? ""),
    })),
    comparison: (data.comparisonRows?.nodes ?? []).map((node) => ({
      dimension: plain(node.title),
      inHouse: plain(node.comparisonFields?.inHouse ?? ""),
      freelancer: plain(node.comparisonFields?.freelancer ?? ""),
      us: plain(node.comparisonFields?.us ?? ""),
    })),
    clocks: (data.clocks?.nodes ?? []).map((node) => ({
      city: plain(node.title),
      timeZone: plain(node.clockFields?.timeZone ?? ""),
      short: plain(node.clockFields?.short ?? ""),
    })),
  };

  return collections;
}

/* -------------------------------------------------------- posts and pages */

/**
 * What Yoast knows about one entry. Only the description and the social
 * strings are used: the title and the canonical Yoast builds carry the CMS's
 * own site name and hostname, which are not this site's.
 */
export interface WpSeo {
  /** Yoast's title as WPGraphQL prints it; lib/seo/titles.ts tells an editor's own title from the template. */
  title: string;
  description: string;
  ogTitle: string;
  ogDescription: string;
}

export interface WpImage {
  src: string;
  alt: string;
}

export interface WpPostCard {
  slug: string;
  title: string;
  excerpt: string;
  /** ISO 8601, UTC. */
  date: string;
  modified: string;
  image: WpImage | null;
  /** `count` is how many published posts the topic has: its page is only linked once it is indexed. */
  categories: WpTopic[];
  /** WordPress tags, which the blog sidebar lists beside the categories. */
  tags: WpTopic[];
  author: string;
}

/** A category or tag a post is filed under. */
export interface WpTopic {
  name: string;
  slug: string;
  count?: number;
}

/** One approved comment, as the post page shows it. */
export interface WpComment {
  id: number;
  parent: number;
  date: string;
  /** The comment's own HTML, already filtered by WordPress. */
  html: string;
  author: string;
}

export interface WpPost extends WpPostCard {
  /** WordPress's own id, which a new comment has to be posted against. */
  id: number;
  /** The editor's HTML, rendered inside .prose-site. */
  content: string;
  /** False when an editor closed comments on this post. */
  commentsOpen: boolean;
  comments: WpComment[];
  seo: WpSeo;
}

/**
 * A page an editor added in WordPress — a policy, a landing page. The designed
 * pages are read through lib/cms/copy.ts instead, field by field.
 */
export interface WpPage {
  slug: string;
  title: string;
  content: string;
  modified: string;
  image: WpImage | null;
  /** The first lines of the content — a meta description for a page that has none. */
  excerpt: string;
  /** Up to three cards on the right of the banner, as an editor wrote them. */
  facts: { label: string; value: string }[];
  seo: WpSeo;
  eyebrow: string;
  /** The banner headline when it should differ from the page title. */
  heading: string;
  lede: string;
  intro: { eyebrow: string; title: string; subtitle: string; body: string[] } | null;
}

interface RawSeo {
  title: string | null;
  metaDesc: string | null;
  canonical: string | null;
  opengraphTitle: string | null;
  opengraphDescription: string | null;
  schema: { raw: string | null } | null;
}

interface RawImage {
  node: { sourceUrl: string; altText: string | null } | null;
}

interface RawComment {
  databaseId: number;
  parentDatabaseId: number | null;
  dateGmt: string | null;
  content: string | null;
  author: { node: { name: string } | null } | null;
}

interface RawTopic {
  name: string;
  slug: string;
  count?: number | null;
}

const toTopic = (t: RawTopic): WpTopic => ({ name: plain(t.name), slug: t.slug, count: t.count ?? 0 });

interface RawPost {
  databaseId?: number;
  slug: string;
  title: string;
  content?: string | null;
  commentStatus?: string | null;
  comments?: { nodes: RawComment[] } | null;
  excerpt: string | null;
  dateGmt: string | null;
  modifiedGmt: string | null;
  featuredImage: RawImage | null;
  categories: { nodes: RawTopic[] } | null;
  tags?: { nodes: RawTopic[] } | null;
  author: { node: { name: string } | null } | null;
  seo?: RawSeo | null;
}

/** WPGraphQL returns GMT without the marker, so it has to be said explicitly. */
function gmt(value: string | null | undefined): string {
  if (!value) return "";
  return /(Z|[+-]\d\d:\d\d)$/.test(value) ? value : `${value}Z`;
}

function toSeo(raw: RawSeo | null | undefined): WpSeo {
  return {
    title: plain(raw?.title ?? ""),
    description: plain(raw?.metaDesc ?? ""),
    ogTitle: plain(raw?.opengraphTitle ?? ""),
    ogDescription: plain(raw?.opengraphDescription ?? ""),
  };
}

function toImage(raw: RawImage | null | undefined): WpImage | null {
  const node = raw?.node;
  return node?.sourceUrl ? { src: node.sourceUrl, alt: plain(node.altText ?? "") } : null;
}

function toCard(node: RawPost): WpPostCard {
  return {
    slug: node.slug,
    title: plain(node.title),
    excerpt: plain(node.excerpt ?? ""),
    date: gmt(node.dateGmt),
    modified: gmt(node.modifiedGmt),
    image: toImage(node.featuredImage),
    categories: (node.categories?.nodes ?? []).map(toTopic),
    tags: (node.tags?.nodes ?? []).map(toTopic),
    author: plain(node.author?.node?.name ?? ""),
  };
}

/** The blog index. An empty blog returns an empty list, not null: that is not a failure. */
export async function wpPosts(first = 24): Promise<WpPostCard[] | null> {
  const data = await wpTry<{ posts: { nodes: RawPost[] } }>(POSTS, { variables: { first }, tags: ["wp:post"] });
  if (!data?.posts) return null;
  return (data.posts.nodes ?? []).map(toCard);
}

export async function wpPost(slug: string, preview = false): Promise<WpPost | null> {
  if (!wpReady()) return null;
  // wpQuery, not wpTry: see wpPage — a post that could not be fetched must not
  // be cached as a 404 just because WordPress was busy for a second.
  const data = await wpQuery<{ post: RawPost | null }>(POST_BY_SLUG, { variables: { slug }, tags: ["wp:post", `wp:post:${slug}`], preview });
  const node = data?.post;
  if (!node) return null;
  return {
    ...toCard(node),
    id: node.databaseId ?? 0,
    content: node.content ?? "",
    commentsOpen: (node.commentStatus ?? "open") === "open",
    // WordPress only returns approved comments to a reader who is not logged in
    comments: (node.comments?.nodes ?? []).map((c) => ({
      id: c.databaseId,
      parent: c.parentDatabaseId ?? 0,
      date: gmt(c.dateGmt),
      html: c.content ?? "",
      author: plain(c.author?.node?.name ?? ""),
    })),
    seo: toSeo(node.seo),
  };
}

interface RawPage {
  slug: string;
  title: string;
  content: string | null;
  modifiedGmt: string | null;
  featuredImage: RawImage | null;
  pageFields: {
    eyebrow: string | null;
    heading: string | null;
    lede: string | null;
    introEyebrow: string | null;
    introTitle: string | null;
    introSubtitle: string | null;
    introBody: string | null;
    fact1Label?: string | null;
    fact1Value?: string | null;
    fact2Label?: string | null;
    fact2Value?: string | null;
    fact3Label?: string | null;
    fact3Value?: string | null;
  } | null;
  seo: RawSeo | null;
}

/** The opening of a page's own text, cut on a word so it does not end mid-syllable. */
function summarise(html: string, limit = 155): string {
  const text = plain(html).replace(/\s+/g, " ").trim();
  if (text.length <= limit) return text;
  const cut = text.slice(0, limit);
  return `${cut.slice(0, cut.lastIndexOf(" ")).replace(/[\s,;:—-]+$/, "")}…`;
}

/** WordPress stores a path; the permalink filter hands back a front-end URL. Both are accepted. */
export function pageUri(value: string): string {
  const path = value.replace(/^https?:\/\/[^/]+/, "");
  return `/${path.replace(/^\/+|\/+$/g, "")}`;
}

export async function wpPage(uri: string): Promise<WpPage | null> {
  if (!wpReady()) return null;
  const path = pageUri(uri);
  /*
   * wpQuery, not wpTry. Everywhere else a WordPress failure falls back to the
   * typed content in /content, which is always right. Here there is nothing to
   * fall back to: the caller answers 404, and a build would write that 404 into
   * a static file and serve it for an hour. Better to fail the build loudly —
   * the last good deployment stays up — than to publish a missing page.
   */
  const data = await wpQuery<{ page: RawPage | null }>(PAGE_BY_URI, { variables: { uri: path }, tags: ["wp:page", `wp:page:${path.slice(1)}`] });
  const node = data?.page;
  if (!node) return null;

  const fields = node.pageFields;
  return {
    slug: node.slug,
    title: plain(node.title),
    content: node.content ?? "",
    modified: gmt(node.modifiedGmt),
    image: toImage(node.featuredImage),
    excerpt: summarise(node.content ?? ""),
    seo: toSeo(node.seo),
    eyebrow: plain(fields?.eyebrow ?? ""),
    heading: plain(fields?.heading ?? ""),
    lede: plain(fields?.lede ?? ""),
    // the three cards on the right of the banner; an empty pair is simply not shown
    facts: [
      { label: plain(fields?.fact1Label ?? ""), value: plain(fields?.fact1Value ?? "") },
      { label: plain(fields?.fact2Label ?? ""), value: plain(fields?.fact2Value ?? "") },
      { label: plain(fields?.fact3Label ?? ""), value: plain(fields?.fact3Value ?? "") },
    ].filter((f) => f.label && f.value),
    intro: fields?.introTitle
      ? {
          eyebrow: plain(fields.introEyebrow ?? ""),
          title: plain(fields.introTitle),
          subtitle: plain(fields.introSubtitle ?? ""),
          body: lines(fields.introBody).map(plain),
        }
      : null,
  };
}


export interface WpSlugs {
  services: { slug: string; modified: string }[];
  agencyTypes: { slug: string; modified: string }[];
  caseStudies: { slug: string; modified: string }[];
  posts: { slug: string; modified: string }[];
  pages: { uri: string; modified: string }[];
}

/** Everything WordPress publishes, for the sitemap and for static generation. */
export async function wpSlugs(): Promise<WpSlugs | null> {
  const data = await wpTry<{
    services: { nodes: { slug: string; modifiedGmt: string | null }[] };
    agencyTypes: { nodes: { slug: string; modifiedGmt: string | null }[] };
    caseStudies: { nodes: { slug: string; modifiedGmt: string | null }[] };
    posts: { nodes: { slug: string; modifiedGmt: string | null }[] };
    pages: { nodes: { uri: string; modifiedGmt: string | null }[] };
  }>(ALL_SLUGS, { tags: ["wp:all"] });
  if (!data) return null;

  const list = (nodes: { slug: string; modifiedGmt: string | null }[] | undefined) => (nodes ?? []).map((n) => ({ slug: n.slug, modified: gmt(n.modifiedGmt) }));
  return {
    services: list(data.services?.nodes),
    agencyTypes: list(data.agencyTypes?.nodes),
    caseStudies: list(data.caseStudies?.nodes),
    posts: list(data.posts?.nodes),
    pages: (data.pages?.nodes ?? []).map((n) => ({ uri: pageUri(n.uri), modified: gmt(n.modifiedGmt) })),
  };
}

/* --------------------------------------------------------------- products */

interface RawProduct {
  slug: string;
  title: string;
  productCopy: string | null;
  featuredImage: { node: { sourceUrl: string | null; altText: string | null; mediaDetails: { width: number | null; height: number | null } | null } } | null;
  productGroups: { nodes: { slug: string }[] } | null;
  seo?: { title: string | null } | null;
}

export interface WpProducts {
  products: Product[];
  details: Record<string, ProductDetail>;
  groups: ProductGroup[];
}

/** A tick in the Compare table: an editor types yes or no. */
const ticked = (value: string) => /^(y|yes|true|1|✓|✔)$/i.test(value.trim());

/** One product post: its card for the menu and lists, and everything its page shows. */
function toProduct(node: RawProduct): { product: Product; detail: ProductDetail } {
  let raw: Record<string, Raw> | null = null;
  try {
    raw = node.productCopy ? (JSON.parse(node.productCopy) as Record<string, Raw>) : null;
  } catch {
    console.warn(`[wp] product ${node.slug}: its fields are not valid JSON`);
  }
  const c = mergeCopy(productTemplate, raw);
  const name = plain(node.title);
  const picture = node.featuredImage?.node;

  const product: Product = {
    slug: node.slug,
    name,
    group: node.productGroups?.nodes?.[0]?.slug ?? "plugins",
    kind: c.card.kind || "WordPress plugin",
    badge: c.card.badge || undefined,
    tagline: c.card.tagline,
    summary: c.card.summary,
    image: picture?.sourceUrl
      ? { src: picture.sourceUrl, alt: picture.altText || name, width: picture.mediaDetails?.width ?? 0, height: picture.mediaDetails?.height ?? 0 }
      : null,
    price: c.card.price,
    availability: c.card.availability,
    keywords: c.card.keywords,
  };

  const plans: ProductPlan[] = [];
  if (c.plans.main_name) {
    plans.push({
      name: c.plans.main_name,
      price: c.plans.main_price,
      period: c.plans.main_period || undefined,
      note: c.plans.main_note,
      points: c.plans.main_points,
      action: { label: c.plans.main_button.text || "Get it", href: c.plans.main_button.url || "/contact", kind: "primary" },
    });
  }
  if (c.plans.next_name) {
    plans.push({
      name: c.plans.next_name,
      price: c.plans.next_price,
      note: c.plans.next_note,
      points: c.plans.next_points,
      action: { label: c.plans.next_button.text || "Find out more", href: c.plans.next_button.url || "/contact", kind: "secondary" },
    });
  }

  const detail: ProductDetail = {
    title: c.banner.title || name,
    seoTitle: customSeoTitle(node.seo?.title, name) || undefined,
    intro: c.banner.intro,
    seo: c.banner.seo || product.tagline,
    actions: c.banner.buttons
      .filter((b) => b.text && b.url)
      .map((b, i) => ({ label: b.text, href: b.url, kind: b.url === "#demo" ? ("demo" as const) : i === 0 ? ("primary" as const) : ("secondary" as const) })),
    plans,
    headings: { steps: c.steps.heading, help: c.help.heading, features: c.features.heading, compare: c.compare.heading, info: c.info.heading, faq: c.faq.heading },
    why: { heading: c.why.heading, paragraphs: c.why.paragraphs.map((p) => p.text), points: c.why.points },
    steps: c.steps.list,
    guide: { heading: c.guide.heading, intro: c.guide.intro, steps: c.guide.steps.filter((s) => s.title || s.text || s.image) },
    help: c.help.list.map((h) => ({ title: h.title, text: h.text, action: h.link_text && h.link_url ? { label: h.link_text, href: h.link_url } : undefined })),
    features: c.features.list,
    compare: c.compare.rows.map((r) => ({ label: r.label, free: ticked(r.free), pro: ticked(r.pro) })),
    pro: { heading: c.compare.pro_heading, text: c.compare.text, features: c.compare.pro_list },
    info: c.info.rows,
    faqs: c.faq.list.map((f) => ({ q: f.q, a: f.a })),
    cta: c.cta,
  };
  return { product, detail };
}

/** The products an editor published, in their menu order, and the groups they sit in. */
export async function wpProducts(): Promise<WpProducts | null> {
  const data = await wpTry<{ svProducts: { nodes: RawProduct[] } | null; productGroups: { nodes: { slug: string; name: string; description: string | null }[] } | null }>(PRODUCTS, {
    tags: ["wp:sv_product"],
  });
  if (!data?.svProducts) return null;
  const mapped = data.svProducts.nodes.map(toProduct);
  return {
    products: mapped.map((m) => m.product),
    details: Object.fromEntries(mapped.map((m) => [m.product.slug, m.detail])),
    groups: (data.productGroups?.nodes ?? []).map((g) => ({ slug: g.slug, title: plain(g.name), empty: plain(g.description ?? "") || "Coming soon." })),
  };
}
