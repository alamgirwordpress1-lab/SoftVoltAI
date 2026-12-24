import type { Metadata } from "next";
import { PricingGuide } from "@/components/sections/GrowthPages";
export const metadata: Metadata = { title: "White Label Web Design Pricing 2026 | SoftVolt AI", description: "Published white label pricing compared: SoftVolt AI builds from $99 and team from $299/mo, UnlimitedWP $747-$2,997/mo, WP Buffs $89-$359/mo per site, White Label Agency SEO $650-$3,000/mo.", alternates: { canonical: "/white-label-web-design-pricing-2026" } };
const faqs = [
{ q: "How much does white label web design cost in 2026?", a: "Published prices vary by model. SoftVolt AI builds start at $99 for a landing page and $199 for a website build, with a dedicated team at $299-$499/month. UnlimitedWP lists white-label plans at $747-$2,997/month, WP Buffs care plans at $89-$359/month per site, and White Label Agency SEO at $650-$3,000/month. Always compare scope, not just price." },
{ q: "Is a fixed-price build or a monthly team cheaper?", a: "A fixed-price build suits one defined website. A monthly team suits a steady flow of tasks across clients, because the same hours can cover builds, edits, SEO and support. Use the margin calculator to model both against your resale price." },
{ q: "What margin can an agency make reselling white label web design?", a: "It depends on your resale price. Reselling a $199 SoftVolt build at $1,499 leaves $1,300 gross profit (86.7% gross margin) before your sales and account-management time. Your real margin is lower once those costs are included." },
{ q: "Are these competitor prices like-for-like?", a: "No. UnlimitedWP sells task capacity, WP Buffs sells per-site care, White Label Agency sells SEO and design packages, and SoftVolt sells fixed-price builds plus team hours. The table shows published entry prices so you can shortlist by model first." },
];
export default function Page() {
const schema = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: faqs.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };
return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(schema) }} /><PricingGuide /></>);
}
