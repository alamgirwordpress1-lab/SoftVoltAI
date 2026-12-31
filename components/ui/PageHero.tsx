import { Breadcrumbs, type Crumb } from "@/components/seo/Breadcrumbs";
import { PageHeroVisual, type PageHighlight } from "@/components/ui/PageHeroVisual";
import { Button } from "@/components/ui/Button"; import { cta } from "@/content/site"; import { cn } from "@/lib/utils";

/**
 * Inner-page opener: breadcrumbs, mono eyebrow, one H1, one lede — and, from lg
 * up, the orbit visual carrying up to three of the page's key facts.
 *
 * Sits on the full-bleed `wide-x` rail so its left edge lines up with the header
 * and the homepage hero. The bottom hairline belongs here rather than to the
 * section that follows: some pages open with a bordered section and some do not,
 * so owning the edge is the only way every page reads as a distinct banner.
 */
export function PageHero({
  crumbs,
  eyebrow,
  title,
  lede,
  children,
  highlights,
  dark = false,
  titleAs: Title = "h1",
  aside,
}: {
  /** Left out only on the 404, which has no place in the trail. */
  crumbs?: Crumb[];
  eyebrow: string;
  title: React.ReactNode;
  lede?: React.ReactNode;
  children?: React.ReactNode;
  /** Facts shown on the banner's floating cards; each must come from the page's own content. */
  highlights?: PageHighlight[];
  dark?: boolean;
  /**
   * Normally the banner carries the page's one H1. A blog post is the exception:
   * the banner is the same on every post, so the post's own title downstairs is
   * the heading, and this one steps out of the outline.
   */
  titleAs?: "h1" | "p";
  /**
   * A card beside the headline in place of the orbit visual — a product's
   * price card. Unlike the orbit it is content, so it shows at every size:
   * beside the words from lg up, under them below that.
   */
  aside?: React.ReactNode;
}) {
  const visual = Boolean(highlights?.length) && !aside;
  // long headlines step the type down a size and widen the measure, so a banner
  // title always settles in three lines or fewer instead of stacking into four
  const titleLength = typeof title === "string" ? title.length : 0;
  const titleSize =
    titleLength > 55
      ? "max-w-[26ch] text-[clamp(2.1rem,3.8vw,4rem)]!"
      : titleLength > 32
        ? "max-w-[22ch] text-[clamp(2.25rem,4.4vw,4.5rem)]!"
        : "max-w-[16ch]";
  return (
    // data-hero: the floating back-to-top button stays hidden while this banner is on screen
    <section data-hero="" className={cn("relative overflow-hidden", dark ? "er" : "grid-bg border-b border-line")}>
      {/* wide-x, not container-x: the opener shares the full-bleed rail with the
          header and the homepage hero, so their left edges line up. The top matches
          the homepage hero's inner column; the bottom leaves a wider gap before the
          hairline so the banner ends as a band of its own. */}
      <div
        className={cn(
          "wide-x relative pb-16 pt-10 md:pb-24 md:pt-16",
          visual && "lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,0.78fr)] lg:items-center lg:gap-10 xl:gap-16",
          aside ? "lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(320px,400px)] lg:items-center lg:gap-14" : null,
        )}
      >
        <div>
          {crumbs ? <Breadcrumbs crumbs={crumbs} dark={dark} /> : null}
          <span className={cn("eyebrow block", crumbs && "mt-8")}>{eyebrow}</span>
          <Title className={cn("display display-xl mt-5", titleSize)}>{title}</Title>
          {lede ? <p className="lede mt-6 max-w-[64ch]">{lede}</p> : null}
          <div className="mt-8 flex flex-wrap items-center gap-3"><Button href={cta.secondary.href} variant={dark ? "onDark" : "primary"}>Book a call</Button>{/seo/i.test(eyebrow) ? <Button href="/blog/free-seo-tools" variant={dark ? "outlineDark" : "secondary"}>Free SEO tools</Button> : null}</div>{children ? <div className="mt-8">{children}</div> : null}
        </div>
        {visual && highlights ? (
          <div className="hidden lg:block">
            <PageHeroVisual highlights={highlights} />
          </div>
        ) : null}
        {aside ? <div className="mt-12 lg:mt-0">{aside}</div> : null}
      </div>
    </section>
  );
}
