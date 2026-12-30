import type { Metadata } from "next";
import { CoverImage } from "@/components/ui/CoverImage";
import { notFound } from "next/navigation";
import { PageHero } from "@/components/ui/PageHero";
import { PageIntro } from "@/components/ui/PageIntro";
import { JsonLd } from "@/components/seo/JsonLd";
import { site } from "@/content/site";
import { alignCmsText, alignDeep } from "@/lib/cms/align";
import { shareMetadata } from "@/lib/seo/share";
import { cms } from "@/lib/cms";
import { getSiteChrome } from "@/lib/cms/site";

/**
 * Whatever an editor publishes as a WordPress page.
 *
 * This route only ever sees a path no file in app/ matched, so the designed
 * pages always win and a page an editor adds in WordPress — a policy, a
 * landing page, a campaign — appears without a deploy.
 */

/** A page added after the last build renders on first request, then caches. */
export const dynamicParams = true;

/** Paths that belong to this app; a WordPress page cannot take one over. */
const RESERVED = new Set(["about", "api", "blog", "case-studies", "contact", "for", "home", "not-found", "partner-programme", "portfolios", "preview", "products", "pricing", "rates", "faq", "how-we-work", "why-softvoltai", "security", "services", "thank-you"]);

export async function generateStaticParams() {
  const slugs = await cms.getWpSlugs();
  return (slugs?.pages ?? [])
    .map((p) => p.uri.replace(/^\/+|\/+$/g, "").split("/"))
    .filter((segments) => segments.length > 0 && segments[0] !== "" && !RESERVED.has(segments[0]))
    .map((uri) => ({ uri }));
}

async function read(uri: string[]) {
  if (!uri.length || RESERVED.has(uri[0])) return null;
  const path = "/" + uri.join("/");
  return alignDeep(path, await cms.getPage(path));
}

export async function generateMetadata({ params }: { params: Promise<{ uri: string[] }> }): Promise<Metadata> {
  const { uri } = await params;
  const page = await read(uri);
  if (!page) return {};
  const path = `/${uri.join("/")}`;
  // Yoast first, then the editor's lede, then the page's own opening lines: a
  // page an editor added in a hurry still reaches search with a description.
  const description = alignCmsText(path, page.seo.description || page.lede || page.excerpt);
  return {
    title: page.title,
    description: description || undefined,
    alternates: { canonical: path },
    // a catch-all folder cannot hold an opengraph-image file, so these pages share the home page's card
    ...shareMetadata({ title: page.seo.ogTitle || page.title, description: page.seo.ogDescription || description || undefined, path, image: "/opengraph-image" }),
  };
}

export default async function WordPressPage({ params }: { params: Promise<{ uri: string[] }> }) {
  const { uri } = await params;
  const page = await read(uri);
  if (!page) notFound();
  const path = `/${uri.join("/")}`;
  const description = alignCmsText(path, page.seo.description || page.lede || page.excerpt);
  const updated = path === "/privacy-policy" ? "16 December 2026" : page.modified ? new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "long", year: "numeric", timeZone: "UTC" }).format(new Date(page.modified)) : "";
  const chrome = await getSiteChrome();
  // what a page like this is always asked: when it changed, who it covers, where to ask
  const fallbackFacts = [
    ...(updated ? [{ label: "Last updated", value: updated }] : []),
    { label: "Applies to", value: new URL(chrome.url || site.url).host.replace(/^www\./, "") },
    ...(chrome.email ? [{ label: "Questions", value: chrome.email }] : []),
  ];

  return (
    <>
      <JsonLd
        data={{
          "@context": "https://schema.org",
          "@type": "WebPage",
          name: page.title,
          description: description || undefined,
          url: `${site.url}${path}`,
          dateModified: page.modified || undefined,
          isPartOf: { "@type": "WebSite", name: site.name, url: site.url },
        }}
      />

      {/* the banner carries the same cards every other page's does: what an editor
          wrote on the page, or, failing that, when the page was last changed —
          a policy's most useful fact and the one nobody remembers to type */}
      <PageHero
        crumbs={[{ name: page.title, href: path }]}
        eyebrow={page.eyebrow || "SoftVolt AI"}
        title={page.heading || page.title}
        lede={page.lede ? alignCmsText(path, page.lede) : undefined}
        highlights={page.facts.length ? page.facts : fallbackFacts}
      />

      {page.intro ? (
        <PageIntro
          eyebrow={page.intro.eyebrow || page.eyebrow || "In short"}
          title={page.intro.title}
          subtitle={page.intro.subtitle || undefined}
          body={page.intro.body.length ? page.intro.body.map((paragraph, i) => <span key={i}>{paragraph}</span>) : [<span key="0">{page.lede}</span>]}
        />
      ) : null}

      {page.image ? (
        <section className="container-x pt-14 md:pt-20" aria-label={`${page.title} image`}>
          <div className="card shadow-float overflow-hidden" data-reveal>
            <div className="relative aspect-[16/9] bg-raised">
              <CoverImage src={page.image.src} alt={page.image.alt || page.title} sizes="(min-width: 1024px) 80vw, 100vw" className="object-cover" priority />
            </div>
          </div>
        </section>
      ) : null}

      <section id="content" aria-labelledby="content-title" className="border-b border-line bg-surface">
        <div className="container-x py-16 md:py-24">
          <h2 id="content-title" className="sr-only">
            {page.title}
          </h2>
          {/* the editor's own HTML, styled by .prose-site. Full width on the owner's
              instruction: a policy is skimmed for a heading more often than read
              from end to end, and these pages carry tables and long lists. */}
          <div className="prose-site max-w-none" dangerouslySetInnerHTML={{ __html: alignCmsText(path, page.content) }} />
        </div>
      </section>
    </>
  );
}
// CMS refresh 2026-12-31: rebuilt so updated WordPress pages (terms) are fetched fresh.
// Rebuild 2026-12-31: deploy terms hero date alignment (30 December 2026).
