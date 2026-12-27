import type { Metadata } from "next";
import { CompetitorCompare } from "@/components/sections/CompetitorPages";
import { competitorFaqs } from "@/content/competitor-faqs";
const title = "SoftVolt AI vs GoWP: White-Label WordPress Compared";
const description = "SoftVolt AI vs GoWP compared: white-label WordPress maintenance, builds, pricing models and best fit for agencies.";
export const metadata: Metadata = { title, description, alternates: { canonical: "/compare/softvolt-vs-gowp" }, openGraph: { title, description, url: "/compare/softvolt-vs-gowp" } };
const faq = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: competitorFaqs.gowp.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };

export default function Page() { return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(faq) }} /><CompetitorCompare kind="gowp" /></>); }
