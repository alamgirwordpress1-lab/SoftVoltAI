# Search Console striking distance - 2026-12-29

Property: `sc-domain:softvoltai.com`, last 3 months, read 2026-12-29.
Totals: 40 clicks, 11,815 impressions, 0.3% CTR, average position 55.4.
Indexed 148 pages, not indexed 245. The problem is not impressions; it is
position 30-80 on the money queries, so CTR work only pays on the queries
already near page 1-2 below.

## Striking-distance queries (position 11-30, real impressions)

| Query | Impr. | Clicks | Pos. | Target page |
| --- | ---: | ---: | ---: | --- |
| white label google ad management | 176 | 0 | 17.7 | /blog/white-label-google-ads-management |
| domain authority 301 rebranding | 65 | 0 | 19.2 | /blog/domain-change-seo-rankings-backlinks |
| white label laravel development | 56 | 0 | 21.3 | /services/laravel-development |
| white label seo pricing | 49 | 0 | 29.8 | /blog/white-label-seo-pricing |
| white label laravel development agency | 44 | 4 | 19.3 | /services/laravel-development |
| white label cro agency | 43 | 0 | 27.8 | /services/conversion-rate-optimisation |
| domain change seo | 42 | 0 | 26.8 | /blog/domain-change-seo-rankings-backlinks |
| white label shopify web design | 38 | 0 | 12.6 | /services/shopify-development |
| white label laravel development services | 36 | 0 | 21.4 | /services/laravel-development |
| free seo tools | 24 | 0 | 27.4 | /blog/free-seo-tools |
| online seo tool | 24 | 0 | 6.8 | /blog/free-seo-tools |
| shopify white label agency | 23 | 0 | 17.3 | /services/shopify-development |

High-impression, far-from-page-1 queries (title changes will not fix these;
they need authority/internal links first): white label wordpress development
863 impr. pos. 47.9, white label google ads management 512 pos. 60.2, white
label website maintenance 263 pos. 52.6. Blog and service pages also compete
for the same queries (e.g. /blog/white-label-google-ads-management 608 impr.
pos. 32.4 vs the service page 550 pos. 67.6): keep the blog informational,
the service transactional, and link blog -> service with the exact anchor,
which RelatedServices now does.

## Implemented in this change

1. `components/seo/RelatedServices.tsx` - new exact-anchor rules for Shopify
   web design, Laravel agency, CRO, domain migration/rebranding, SEO pricing
   and free SEO tools; Google Ads service added to the default links on every
   post; self-links filtered out.
2. `lib/seo/titles.ts` - `CTR_TITLE_OVERRIDES` for the eight striking-distance
   posts, wired through `customSeoTitle(..., slug)` in the blog page.

## Free backlink pitches (send, do not buy links)

Pitch the two linkable assets, not service pages: /blog/free-seo-tools
(75 checked tools) and /blog/domain-change-seo-rankings-backlinks.
Free routes only: resource-page additions, broken-link replacement,
guest posts on agency/marketing blogs that accept them, and HARO-style
journalist requests. No paid placements, no link exchanges at scale.

### Template A - resource page
Subject: A checked list of 75 free SEO tools for your resources page

Hi [name], your [page title] page links to [tool/list]. We maintain a list
of 75 free SEO tools, each checked and sorted by task (keyword research,
backlinks, audits): https://www.softvoltai.com/blog/free-seo-tools - if it
fits the page, it may save your readers testing dead tools. Either way,
thanks for the page. - [name], SoftVolt AI

### Template B - broken link
Subject: Broken link on [page title]

Hi [name], the link to [dead URL] on [page URL] now 404s. Our guide
[title] covers the same ground and is kept updated: [URL]. Happy for you to
swap it in if useful. - [name], SoftVolt AI

### Template C - guest post
Subject: Guest post idea for [site]: [specific title]

Hi [name], I run white-label delivery for agencies at SoftVolt AI. I can
write [specific, non-promotional topic with a data/checklist angle] for
your readers, ~1,500 words, original, with examples. Recent writing:
https://www.softvoltai.com/blog/white-label-google-ads-management
Interested? - [name]

Target types to work weekly (5 pitches/week, log date/site/reply here):
agency-owner blogs and newsletters, WordPress/Shopify community blogs,
marketing resource pages that already link to free-tool lists, and
journalist-request services. Personalise the first line every time;
identical bulk outreach gets ignored and risks spam complaints.

## Verify (28 days after deploy)

- Search Console > Performance: filter each query above; success is
  position moving toward 10 and CTR above 0 on the 176-impression Google
  Ads query. Delete title overrides that do not lift CTR.
- URL Inspection on the eight retitled posts: confirm Google picked up the
  new title; request indexing once after deploy.
- Check /blog/free-seo-tools internal links render (Related services block)
  and no post links to itself.
