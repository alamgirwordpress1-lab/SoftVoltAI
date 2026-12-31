import type { Metadata } from "next";
import Link from "@/components/ui/Link";
import { notFound } from "next/navigation";
import { PageHero } from "@/components/ui/PageHero";
import { PageIntro } from "@/components/ui/PageIntro";
import { Button } from "@/components/ui/Button";
import { Chip } from "@/components/ui/Chip";
import { CtaBand } from "@/components/sections/CtaBand";
import { FaqList } from "@/components/sections/Faq";
import { JsonLd } from "@/components/seo/JsonLd";
import { site } from "@/content/site";
import { shareMetadata } from "@/lib/seo/share";
import { Rich } from "@/components/ui/Rich";

import { cms } from "@/lib/cms";
import { getCopy } from "@/lib/cms/copy";
import { servicesCopy } from "@/content/copy/services";
import { midSentence } from "@/lib/utils";
import { ServiceArt, pillarArt } from "@/components/illustrations/ServiceArt";
import { BandDecor } from "@/components/illustrations/BandDecor";
import { BodyToc, type TocItem } from "@/components/sections/BodyToc";
import { ServicePortfolio } from "@/components/sections/ServicePortfolio";
import { ProductLinks } from "@/components/sections/ProductLinks";
import { serviceProducts } from "@/content/product-links";
import { designsForService } from "@/content/portfolios";

// Self-hosted Pexels hero photos (1280x800 WebP in public/services/); see docs/image-licences.md
const HERO_IMAGES: Record<string, { src: string; alt: string }> = {
  dev: { src: "/services/hero-dev.webp", alt: "Developer working on code in a modern office" },
  seo: { src: "/services/hero-seo.webp", alt: "Analytics spreadsheet on a laptop screen" },
  "shopify-development": { src: "/services/hero-ecommerce.webp", alt: "Customer paying by card while shopping online on a laptop" },
  "woocommerce-development": { src: "/services/hero-ecommerce.webp", alt: "Customer paying by card while shopping online on a laptop" },
  "white-label-google-ads-management": { src: "/services/hero-ads.webp", alt: "Laptop showing advertising campaign work" },
  "white-label-seo-services": { src: "/services/hero-seo.webp", alt: "Analytics spreadsheet on a laptop screen" },
  "white-label-web-design": { src: "/services/hero-design.webp", alt: "Notebook and phone with design sketches on a desk" },
};

const ENTITIES: Record<string, string> = {
  amp: "&",
  nbsp: " ",
  quot: '"',
  "#39": "'",
  "#039": "'",
  rsquo: "\u2019",
  lsquo: "\u2018",
  "#8217": "\u2019",
  "#8216": "\u2018",
  ndash: "\u2013",
  "#8211": "\u2013",
  hellip: "\u2026",
  "#8230": "\u2026",
};

/** Gives each H2 in the body an id and returns the list for the side menu. The words are the body's own headings. */
function withHeadingIds(html: string): { html: string; toc: TocItem[] } {
  const toc: TocItem[] = [];
  const used = new Set<string>();
  const out = html.replace(
    /<h2([^>]*)>([\s\S]*?)<\/h2>/gi,
    (match, attrs: string, inner: string) => {
      const label = inner
        .replace(/<[^>]+>/g, "")
        .replace(
          /&([a-z0-9#]+);/gi,
          (e, k: string) => ENTITIES[k.toLowerCase()] ?? e,
        )
        .replace(/\s+/g, " ")
        .trim();
      if (!label) return match;
      const existing = attrs.match(/\sid=["']([^"']+)["']/i)?.[1];
      let id =
        existing ??
        `about-${label
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, "-")
          .replace(/^-|-$/g, "")}`;
      while (!existing && used.has(id)) id += "-2";
      used.add(id);
      toc.push({ id, label });
      return existing ? match : `<h2${attrs} id="${id}">${inner}</h2>`;
    },
  );
  return { html: out, toc };
}

export async function generateStaticParams() {
  const services = await cms.getServices();
  return services.map((s) => ({ slug: s.slug }));
}

const KEYWORD_SEO: Record<string, { title: string; description?: string }> = {
  "shopify-development": { title: "White Label Shopify Development for Agencies | SoftVolt AI", description: "White label Shopify development for agencies: theme builds, custom sections and store fixes delivered under your brand, with a written scope before work starts. Book a call or get a quote." },
  "laravel-development": { title: "White Label Laravel Agency for Agencies | SoftVolt AI", description: "A white label Laravel agency partner for web agencies: custom applications, APIs and admin panels built under your brand, with staged delivery and weekly demos. Book a call or get a quote." },
  "white-label-google-ads-management": { title: "White Label Google Ads Management for Agencies | From $499/mo", description: "White label Google Ads management for agencies from $499/mo: campaigns managed under your brand with client-ready reporting and conversion tracking checked. Book a call or see pricing." },
  "white-label-wordpress-development": { title: "White Label WordPress Development for Agencies | From $199", description: "White label WordPress development for agencies from $199: builds, fixes and care delivered under your brand, scoped in writing before work starts. Book a call or see pricing." },
  "website-maintenance": { title: "White Label Website Maintenance for Agencies | SoftVolt AI", description: "White label website maintenance for agencies: updates, backups, security checks and small fixes under your brand, with monthly reporting your clients can read. Book a call or get a quote." },
  "white-label-seo-services": { title: "White Label SEO Services for Agencies | From $199/mo", description: "White label SEO services for agencies from $199/mo: technical fixes, content and reporting under your brand, with no ranking guarantees. Book a call or see pricing." },
  // title only: the description stays the one written in WordPress
  "white-label-web-design": { title: "White Label Web Design for Agencies | SoftVolt AI" },
  "white-label-web-development": { title: "White Label Web Development for Agencies | SoftVolt AI" },
  "white-label-nextjs-development": { title: "White Label Next.js Development Agency | SoftVolt AI" },
  "elementor-development": { title: "White Label Elementor Development Agency | SoftVolt AI" },
  "wordpress-plugin-development": { title: "White Label WordPress Plugin Development | SoftVolt AI" },
  "woocommerce-development": { title: "White Label WooCommerce Development | SoftVolt AI" },
  "headless-wordpress-development": { title: "Headless WordPress Development Agency | SoftVolt AI" },
  "landing-page-development": { title: "White Label Landing Page Development | SoftVolt AI" },
  "nextjs-payload-postgresql": { title: "Next.js & Payload CMS Development Agency | SoftVolt AI" },
  "nextjs-sanity-prismic": { title: "Next.js with Sanity or Prismic: Agency Builds | SoftVolt AI" },
  "nextjs-postgres-apps": { title: "Next.js & PostgreSQL Web App Development | SoftVolt AI" },
  "webflow-development": { title: "White Label Webflow Development Services | SoftVolt AI" },
  "ai-automation": { title: "White Label AI Automation for Agencies | SoftVolt AI" },
  "workflow-automation": { title: "n8n Workflow Automation for Agencies | SoftVolt AI" },
  "ai-assistants-and-chat": { title: "White Label AI Chatbots for Agencies | SoftVolt AI" },
  "internal-tools": { title: "Internal Tools & Dashboards for Agencies | SoftVolt AI" },
  "white-label-digital-marketing": { title: "White Label Digital Marketing for Agencies | SoftVolt AI" },
  "meta-ads-management": { title: "White Label Meta Ads Management | SoftVolt AI" },
  "conversion-rate-optimisation": { title: "White Label CRO Services for Agencies | SoftVolt AI" },
  "wordpress-security-malware-cleanup": { title: "WordPress Malware Removal Service | SoftVolt AI" },
  "website-rescue-and-fixes": { title: "Website Rescue & Bug Fixing for Agencies | SoftVolt AI" },
  "performance-optimisation": { title: "Core Web Vitals & Speed Optimisation | SoftVolt AI" },
  "website-migration": { title: "Website Migration Services for Agencies | SoftVolt AI" },
  "analytics-and-tracking": { title: "GA4 & GTM Conversion Tracking Setup | SoftVolt AI" },
};

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const service = await cms.getService(slug);
  if (!service) return {};
  const keywordSeo = KEYWORD_SEO[service.slug];
  const seoTitle = keywordSeo?.title ?? service.seoTitle?.trim();
  return {
    title: seoTitle ? { absolute: seoTitle } : service.title,
    description: keywordSeo?.description ?? service.seo,
    alternates: { canonical: `/services/${slug}` },
    ...shareMetadata({
      title: seoTitle || `${service.title} · SoftVolt AI`,
      description: keywordSeo?.description ?? service.seo,
      path: `/services/${slug}`,
    }),
  };
}

export default async function ServicePage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const service = await cms.getService(slug);
  if (!service) notFound();
  const [process] = await Promise.all([
    cms.getProcess(),

  ]);
  const scope = process.find((p) => p.id === "scope");
  // the words are the "Every service page" tabs on the Services page in WordPress
  const copy = await getCopy(servicesCopy, {
    service: service.name,
    pillar: service.pillarGroup.name,
    deliverables: String(service.deliverables.length),
    tools: service.stack.join(", "),
    often_for: service.agencies.length
      ? `It is the brief we see most often from ${service.agencies.map((a) => midSentence(a.name)).join(", ")}. `
      : "",
  });
  const top = copy.detail_top;
  const band = copy.detail_sections;
  const faqs = (service.faqs ?? []).map((f) => ({
    q: f.question,
    a: f.answer,
  }));
  const keywordSeo = KEYWORD_SEO[slug];
  const showFounder = ["shopify-development", "white-label-seo-services", "white-label-google-ads-management"].includes(slug);
  const body = service.body ? withHeadingIds(service.body) : null;
  const designs = service.pillarGroup.name === "Build" ? designsForService(slug) : [];
  const heroImage = HERO_IMAGES[slug] ?? (service.pillarGroup.name === "Grow" ? HERO_IMAGES.seo : HERO_IMAGES.dev);
  const products = await cms.getProducts();

  return (
    <>
      <JsonLd
        data={{
          "@context": "https://schema.org",
          "@type": "Service",
          name: service.title,
          description: keywordSeo?.description ?? service.seo,
          serviceType: service.name,
          category: service.pillarGroup.name,
          // who buys it: the service is sold to agencies, not to their clients
          audience: {
            "@type": "BusinessAudience",
            audienceType: "Digital, web design, SEO and marketing agencies",
          },
          provider: { "@id": `${site.url}/#organization` },
          areaServed: site.markets.map((name) => ({
            "@type": "Country",
            name,
          })),
          url: `${site.url}/services/${slug}`,
        }}
      />

      {/* the questions under the FAQ heading, as FAQPage data: answer engines and AI search quote it directly */}
      {faqs.length ? (
        <JsonLd
          data={{
            "@context": "https://schema.org",
            "@type": "FAQPage",
            mainEntity: faqs.map((f) => ({
              "@type": "Question",
              name: f.q,
              acceptedAnswer: {
                "@type": "Answer",
                text: String(f.a)
                  .replace(/<[^>]+>/g, "")
                  .trim(),
              },
            })),
          }}
        />
      ) : null}

      <PageHero
        crumbs={[
          { name: "Services", href: "/services" },
          { name: service.name, href: `/services/${slug}` },
        ]}
        eyebrow={top.eyebrow}
        title={service.title}
        lede={service.intro}
        aside={
          <figure className="overflow-hidden rounded-2xl border border-line shadow-soft">
            {/* eslint-disable-next-line @next/next/no-img-element -- self-hosted WebP, fixed 16:10 */}
            <img src={heroImage.src} alt={heroImage.alt} width={1280} height={800} className="aspect-[16/10] w-full object-cover" loading="eager" />
          </figure>
        }
        highlights={[
          {
            label: top.fact_tools,
            value: service.stack.slice(0, 3).join(" · "),
          },
          ...(service.agencies[0]
            ? [{ label: top.fact_best_for, value: service.agencies[0].name }]
            : []),
          ...(scope ? [{ label: scope.name, value: scope.turnaround }] : []),
        ]}
      >
        <div className="flex flex-wrap items-center gap-3">
          <Button href="/pricing" variant="secondary">See pricing</Button> {slug === "workflow-automation" && (<span className="text-[15px] font-semibold">n8n workflow builds from $299</span>)}
          
        </div>
      </PageHero>

      <section aria-label="How white-label work runs" className="border-b border-line bg-white">
        <div className="container-x flex flex-wrap gap-x-8 gap-y-2 py-4 text-[13px] font-medium text-muted">
          <span>NDA-friendly — client names can wait</span>
          <span>Your client only ever sees your agency</span>
          <span>Fixed price agreed before work starts</span>
        </div>
      </section>

      <PageIntro
        eyebrow={top.intro_eyebrow}
        title={top.intro_heading}
        subtitle={service.pillarGroup.tagline}
        body={[
          <Rich key="p1" text={top.intro_p1} />,
          <Rich key="p2" text={top.intro_p2} />,
        ]}
        points={[
          {
            title: top.point_pillar,
            text: `${service.pillarGroup.name} — ${service.pillarGroup.tagline}`,
          },
          { title: top.point_tools, text: service.stack.join(" · ") },
          ...(service.agencies[0]
            ? [{ title: top.point_often, text: service.agencies[0].name }]
            : []),
          ...(scope
            ? [
                {
                  title: scope.name,
                  text: `${scope.turnaround} — ${scope.artefact}`,
                },
              ]
            : []),
        ]}
        jump={[
          { label: top.jump_signals, href: "#signals" },
          { label: top.jump_ships, href: "#deliverables" },
          ...(designs.length ? [{ label: "Designs", href: "#designs" }] : []),
          ...(service.agencies.length
            ? [{ label: top.jump_who, href: "#who-for" }]
            : []),
          ...(faqs.length ? [{ label: top.jump_faq, href: "#faq" }] : []),
          { label: top.jump_related, href: "#related" },
        ]}
      />

      {/* first the signs a buyer recognises, then what we deliver for them */}
      <section
        id="signals"
        className="er relative overflow-hidden"
        aria-labelledby="signals-title"
      >
        <div
          className="glow -right-20 -top-20 h-[420px] w-[420px]"
          aria-hidden="true"
        />
        <BandDecor />
        <div className="container-x relative grid gap-10 py-14 md:py-20 lg:grid-cols-12">
          <div
            className="lg:sticky lg:top-28 lg:col-span-5 lg:self-start"
            data-reveal
          >
            <span className="eyebrow">{band.signals_eyebrow}</span>
            <h2 id="signals-title" className="display display-md mt-4">
              {band.signals_heading}
            </h2>
            <ul className="mt-6 space-y-3">
              {service.signals.map((s) => (
                <li
                  key={s}
                  className="flex gap-3 text-[15px] leading-relaxed text-er-ink"
                >
                  <span
                    className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-volt"
                    aria-hidden="true"
                  />
                  {s}
                </li>
              ))}
            </ul>
            {/* the brief on its way: fills the column beside the longer process list */}
            <ServiceArt
              variant="contact"
              className="mt-10 hidden max-w-[400px] lg:block"
            />
          </div>
          <div
            className="lg:col-span-6 lg:col-start-7"
            data-reveal
            style={{ ["--reveal-delay" as string]: "120ms" }}
          >
            <span className="eyebrow">{band.runs_eyebrow}</span>
            <ol className="mt-6 space-y-4">
              {process.map((step, i) => (
                <li
                  key={step.id}
                  className="grid grid-cols-[40px_1fr] gap-3 border-t border-er-line pt-4"
                >
                  <span className="mono text-[12px] text-volt">
                    {String(i + 1).padStart(2, "0")}
                  </span>
                  <div>
                    <p className="font-semibold text-er-ink">{step.name}</p>
                    <p className="mono mt-0.5 text-[11px] uppercase tracking-[0.08em] text-er-muted">
                      {step.turnaround}
                    </p>
                  </div>
                </li>
              ))}
            </ol>
            <div className="mt-8">
              <span className="eyebrow">{band.tools_eyebrow}</span>
              <ul className="mt-3 flex flex-wrap gap-2">
                {service.stack.map((t) => (
                  <li key={t}>
                    <Chip tone="dark">{t}</Chip>
                  </li>
                ))}
              </ul>
            </div>
          </div>
        </div>
      </section>

      <section
        id="deliverables"
        className="container-x grid gap-10 border-t border-line py-14 md:py-20 lg:grid-cols-12"
        aria-labelledby="deliverables-title"
      >
        <div className="lg:col-span-4" data-reveal>
          <span className="eyebrow">{band.ships_eyebrow}</span>
          <h2 id="deliverables-title" className="display display-md mt-4">
            {band.ships_heading}
          </h2>
          {band.ships_text ? (
            <p className="mt-4 text-[15px] leading-relaxed text-muted">
              {band.ships_text}
            </p>
          ) : null}
          {/* our own drawing for the service's pillar: decoration only, no words */}
          <ServiceArt
            variant={pillarArt(service.pillarGroup.name)}
            className="mt-10 max-w-[360px] lg:max-w-none"
          />
        </div>
        <ul className="fx-spot grid content-start gap-4 sm:grid-cols-2 lg:col-span-8">
          {service.deliverables.map((d, i) => (
            <li
              key={d}
              data-reveal
              style={{ ["--reveal-delay" as string]: `${i * 50}ms` }}
              className="card shadow-soft flex gap-3 p-5"
            >
              <span className="mono mt-0.5 text-[12px] text-accent">
                {String(i + 1).padStart(2, "0")}
              </span>
              <span className="text-[15px] leading-relaxed text-ink">{d}</span>
            </li>
          ))}
        </ul>
      </section>

      {/* something to pick and buy, right after what the service delivers */}
      <ServicePortfolio designs={designs} service={service.name} />

      {body ? (
        <section
          id="overview"
          className="container-x grid gap-10 border-t border-line py-14 md:py-20 lg:grid-cols-12"
        >
          {/* the long-form body from the service in WordPress: the editor's own HTML,
              headings, tables and lists, styled by .prose-site like a blog post and
              set under the deliverables it expands on. The opening heading drops its
              top margin (important, to beat the unlayered .prose-site h2 rule) so the
              band keeps the same padding as the others. */}
          {/* the left four columns: the body's headings as a menu that stays in view
              while the long read scrolls, the tools and the main call to action.
              Shown from lg up, where the column would otherwise sit empty. */}
          <aside
            className="hidden lg:col-span-4 lg:block"
            aria-label={service.name}
          >
            <div className="sticky top-28 max-w-[340px] space-y-8" data-reveal>
              {body.toc.length > 1 ? (
                <div>
                  <span className="eyebrow">{service.name}</span>
                  <div className="mt-4">
                    <BodyToc items={body.toc} label={service.name} />
                  </div>
                </div>
              ) : null}
              <div>
                <span className="eyebrow">{band.tools_eyebrow}</span>
                <ul className="mt-3 flex flex-wrap gap-2">
                  {service.stack.map((t) => (
                    <li key={t}>
                      <Chip>{t}</Chip>
                    </li>
                  ))}
                </ul>
              </div>
              <Button href="/quote">Get a quote</Button>
            </div>
          </aside>
          <div
            className="prose-site lg:col-span-8 [&>:first-child]:mt-0!"
            dangerouslySetInnerHTML={{ __html: body.html }}
          />
        </section>
      ) : null}

      {showFounder ? (<section className="container-x border-t border-line py-14 md:py-20"><span className="eyebrow">Our founder</span><h2 className="display display-md mt-4">Founder-led, based in Dhaka</h2><p className="mt-4 max-w-3xl text-muted">SoftVolt AI is founder-led by Md Alamgir Hossen, who has built websites and software for agencies and businesses since 2015. You deal with the person responsible for delivery, and the work is presented to your clients under your brand. Read more <Link className="underline" href="/about">about SoftVolt AI</Link> or <Link className="underline" href="/pricing">see our pricing</Link>.</p></section>) : null}

      {service.agencies.length ? (
        <section
          id="who-for"
          className="container-x border-t border-line py-14 md:py-20"
          aria-labelledby="for-title"
        >
          <span className="eyebrow">{band.who_eyebrow}</span>
          <h2 id="for-title" className="display display-md mt-4">
            {band.who_heading}
          </h2>
          <ul className="fx-spot mt-8 grid gap-4 md:grid-cols-3">
            {service.agencies.map((a, i) => (
              <li
                key={a.slug}
                data-reveal
                style={{ ["--reveal-delay" as string]: `${i * 60}ms` }}
              >
                <Link
                  href={`/for/${a.slug}`}
                  className="card card-lift shadow-soft group flex h-full flex-col p-6"
                >
                  <h3 className="text-lg font-semibold text-ink">{a.name}</h3>
                  <p className="mt-2 text-[14px] leading-relaxed text-muted">
                    {a.relief}
                  </p>
                  {band.who_link ? (
                    <span className="mono mt-auto pt-5 text-[11px] uppercase tracking-[0.1em] text-accent">
                      {band.who_link}
                    </span>
                  ) : null}
                </Link>
              </li>
            ))}
          </ul>
        </section>
      ) : null}

      <ProductLinks products={products} slugs={serviceProducts[slug]} />

      {/* the questions are each service's FAQs field; the heading beside them is the same on every service */}
      {faqs.length ? (
        <section
          id="faq"
          className="container-x grid gap-10 border-t border-line py-14 md:py-20 lg:grid-cols-12"
          aria-labelledby="faq-title"
        >
          <div
            className="lg:sticky lg:top-28 lg:col-span-4 lg:self-start"
            data-reveal
          >
            <span className="eyebrow">{band.faq_eyebrow}</span>
            <h2 id="faq-title" className="display display-md mt-4">
              {service.faqHeading || band.faq_heading}
            </h2>
          </div>
          <FaqList faqs={faqs} className="lg:col-span-8" />
        </section>
      ) : null}

      <section
        id="related"
        className="container-x border-t border-line py-14 md:py-20"
        aria-labelledby="related-title"
      >
        <span className="eyebrow">{band.related_eyebrow}</span>
        <h2 id="related-title" className="display display-md mt-4">
          {band.related_heading}
        </h2>
        <ul className="fx-spot mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {service.related.map((r) => (
            <li key={r.slug}>
              <Link
                href={`/services/${r.slug}`}
                className="card card-lift shadow-soft flex h-full flex-col p-5"
              >
                <h3 className="font-semibold text-ink">{r.name}</h3>
                <p className="mt-2 text-[13px] leading-relaxed text-muted">
                  {r.summary}
                </p>
              </Link>
            </li>
          ))}
        </ul>
      </section>

      {/* the closing band's words live on the Services page in WordPress, one set for every service */}
      <CtaBand copy={copy.detail_cta} />
    </>
  );
}
