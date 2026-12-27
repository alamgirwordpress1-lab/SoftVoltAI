import type { Metadata } from "next";
import { CompetitorCompare } from "@/components/sections/CompetitorPages";
import { competitorFaqs } from "@/content/competitor-faqs";
const title = "SoftVolt AI vs Seahawk: White-Label WordPress Compared";
const description = "SoftVolt AI vs Seahawk compared: white-label WordPress development, maintenance, SEO, Google Ads, Shopify and Laravel for agencies.";
export const metadata: Metadata = { title, description, alternates: { canonical: "/compare/softvolt-vs-seahawk" }, openGraph: { title, description, url: "/compare/softvolt-vs-seahawk" } };
const faq = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: competitorFaqs.seahawk.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };

export default function Page() { return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(faq) }} /><CompetitorCompare kind="seahawk" /></>); }
