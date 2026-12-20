"use client";

import { useEffect, useRef } from "react";
import type { GlobeCard, GlobeLocation } from "@/lib/cms/types";
import { gsap, prefersReducedMotion } from "@/lib/motion/gsap";
import { cta as localCta } from "@/content/site";
import { promises } from "@/content/promises";
import { Button } from "@/components/ui/Button";
import { OrbitGlobe } from "@/components/sections/OrbitGlobe";
import "./hero.css";

/** What the banner says when WordPress has nothing to say about it. */
const LINES = ["You win the client.", "We deliver the work.", "Your brand gets the credit."];
const EYEBROW = "SoftVolt AI — websites, SEO & AI automation for agencies and business owners";
const LEDE =
  "WordPress, WooCommerce, Shopify and Webflow builds, Next.js apps on Payload, Sanity or PostgreSQL, AI automation, SEO and paid media — delivered under your brand by a senior team in Dhaka, working UK and US hours.";
/** The chips under the buttons are the published commitments, verbatim — the
    page passes the ones from the CMS so the two lists can never drift apart. */
const TRUST = promises.map((p) => p.label);

const GLOBE_BASE = "A globe with Dhaka marked as our base and arcs to the markets we serve — the UK, the USA, Canada, Australia and Europe";

/** The globe is decoration, so it is announced as one image: the map, then whoever is orbiting it. */
function globeLabel(cards: GlobeCard[]) {
  const people = cards.flatMap((c) => (c.kind === "client" ? [`${c.name}, ${c.role} at ${c.company}`] : []));
  if (people.length) return `${GLOBE_BASE} — orbited by clients who recommend SoftVolt AI: ${people.join("; ")}.`;
  const badges = cards.flatMap((c) => (c.kind === "logo" ? [`${c.name} (${c.country}), ${c.work}`] : []));
  if (badges.length) return `${GLOBE_BASE} — orbited by clients we have delivered for: ${badges.join("; ")}.`;
  return `${GLOBE_BASE} — orbited by websites delivered for clients in the UK, US and Bangladesh.`;
}

/** The key under the globe, when WordPress has nothing to say about it. */
const LEGEND = { hq: "Dhaka HQ", markets: "Markets we serve", eu: "EU member states", drag: "Drag to rotate · any direction" };

export function Hero({
  cards,
  locations,
  eyebrow,
  lines,
  lede,
  trust,
  legend,
  cta = localCta,
}: {
  cards: GlobeCard[];
  locations: GlobeLocation[];
  /** The two calls to action from the settings screen. */
  cta?: { primary: { label: string; href: string }; secondary: { label: string; href: string } };
  /** From the WordPress page at "/" — each one falls back to the copy above. */
  eyebrow?: string;
  lines?: string[];
  lede?: string;
  trust?: string[];
  legend?: Partial<typeof LEGEND>;
}) {
  const key = { ...LEGEND, ...legend };
  const headline = lines?.length ? lines : LINES;
  const chips = trust?.length ? trust : TRUST;
  const rootRef = useRef<HTMLElement>(null);

  useEffect(() => {
    const root = rootRef.current;
    if (!root) return;
    const ready = () => root.classList.add("hero-ready");
    // phones and tablets get the CSS intro in hero.css, which starts at first paint
    if (prefersReducedMotion() || window.matchMedia("(max-width: 1023px)").matches) {
      ready();
      return;
    }
    const lines = root.querySelectorAll<HTMLElement>("[data-line]");
    const after = root.querySelectorAll<HTMLElement>("[data-after]");
    // fromTo, not from: the hidden start state is already painted by CSS, so there is no flash to undo.
    // y: 0 matters — GSAP would otherwise read the CSS 110% offset back as pixels and keep it.
    const ctx = gsap.context(() => {
      const tl = gsap.timeline({ defaults: { ease: "power4.out" }, onComplete: ready });
      tl.fromTo(lines, { yPercent: 110, y: 0 }, { yPercent: 0, y: 0, duration: 1.1, stagger: 0.09 }, 0.1);
      tl.fromTo(after, { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.8, stagger: 0.08, clearProps: "transform" }, 0.55);
    }, root);
    return () => ctx.revert();
  }, []);

  return (
    <section id="hero" ref={rootRef} className="hero" aria-labelledby="hero-title">
      <div className="hero-glow" aria-hidden="true" />

      <div className="wide-x relative grid items-center gap-6 lg:min-h-[min(940px,calc(100svh-80px))] lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
        {/* Below 768px the globe leads and this column follows it — see the globe's order-first */}
        <div className="relative z-10 pb-12 md:pb-0 md:pt-16 lg:py-16">
          {/* The eyebrow is the page's H1: it names the service in the words agencies
              search with. The thesis under it stays the biggest type on the page. */}
          <h1 className="eyebrow" data-after>
            {eyebrow && !eyebrow.toLowerCase().includes("softvolt") ? `SoftVolt AI — ${eyebrow}` : eyebrow || EYEBROW}
          </h1>

          {/* One sentence per line: the thesis is the typography. */}
          <p id="hero-title" className="display hero-title mt-7">
            {headline.map((line, i) => (
              // the closing line carries the accent, however many lines an editor writes
              <span key={line} className={`split-mask block pb-[0.08em] ${i < headline.length - 1 ? "hero-line-lead" : ""}`}>
                <span data-line className={`block ${i === headline.length - 1 ? "text-accent" : ""}`}>
                  {line.slice(0, -1)}
                  <span className="hero-stop">.</span>
                </span>
              </span>
            ))}
          </p>

          <p className="lede mt-8 max-w-[56ch]" data-after>
            {lede || LEDE}
          </p>

          {/* the two calls to action: bigger than anything else in the column, with
              an arrow and a calendar icon, so they never read as one more chip */}
          <div className="mt-10 flex flex-wrap items-center gap-3" data-after>
            <Button
              href={cta.primary.href}
              className="group/cta rounded-lg px-7 py-4 text-[16px] shadow-[0_10px_24px_-12px_rgba(18,22,20,0.55)]"
            >
              {cta.primary.label}
              <span aria-hidden="true" className="transition-transform duration-200 group-hover/cta:translate-x-1">
                →
              </span>
            </Button>
            <Button href={cta.secondary.href} variant="secondary" className="rounded-lg px-7 py-4 text-[16px]">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                <rect x="3" y="4.5" width="18" height="16" rx="2.5" />
                <path d="M3 9.5h18M8 3v3M16 3v3" />
              </svg>
              {/book/i.test(cta.secondary.label) ? cta.secondary.label : "Book a call"}
            </Button>
          </div>

          {/* trust row as plain ticked text under a hairline: no pill, no border, no
              shadow, so it reads as reassurance and never as another button */}
          <ul className="mt-9 grid max-w-[640px] grid-cols-1 gap-x-8 gap-y-3 border-t border-line pt-6 sm:grid-cols-2" data-after>
            {chips.map((t) => (
              <li key={t} className="ui flex items-center gap-2 text-[14px] font-medium text-muted">
                <svg width="16" height="16" viewBox="0 0 18 18" aria-hidden="true" className="shrink-0 text-accent">
                  <circle cx="9" cy="9" r="9" fill="currentColor" />
                  <path d="m5.2 9.2 2.4 2.4 5.2-5.2" fill="none" stroke="var(--color-surface)" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
                {t}
              </li>
            ))}
          </ul>
        </div>

        <div className="relative order-first pb-2 pt-8 md:order-none md:pb-14 md:pt-0 lg:py-8">
          <OrbitGlobe
            cards={cards.filter((c) => c.kind === "client" || c.kind === "logo")}
            locations={locations}
            label={globeLabel(cards.filter((c) => c.kind === "client" || c.kind === "logo"))}
          />
          <ul className="mono mt-2 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-[11px] uppercase tracking-[0.1em] text-muted" data-after>
            {key.hq ? (
              <li className="flex items-center gap-2">
                <span className="h-2.5 w-2.5 rounded-full border-2 border-ink bg-volt" aria-hidden="true" /> {key.hq}
              </li>
            ) : null}
            {key.markets ? (
              <li className="flex items-center gap-2">
                <span className="h-2.5 w-2.5 rounded-full bg-accent" aria-hidden="true" /> {key.markets}
              </li>
            ) : null}
            {key.eu ? (
              <li className="flex items-center gap-2">
                <span className="h-2.5 w-2.5 rounded-full border-2 border-muted" aria-hidden="true" /> {key.eu}
              </li>
            ) : null}
            {key.drag ? <li className="hidden sm:block">{key.drag}</li> : null}
          </ul>
        </div>
      </div>
      <p className="wide-x relative pb-10 text-[13px] leading-relaxed text-muted" data-after>Disclosure: some work, results and client experience shown on this site were delivered by our founder before SoftVolt AI was founded, and are shared to show the experience behind the team. <a href="/free-seo-tools" className="font-medium text-accent underline underline-offset-4">Try our free SEO tools</a>.</p>     </section>     </section>
  );
}
