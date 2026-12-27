import type { Metadata } from "next";
import { ResourcesPage } from "@/components/sections/CompetitorPages";
import { competitorFaqs } from "@/content/competitor-faqs";
const title = "Free White-Label Agency Resources and Tools";
const description = "Free tools and guides for white-label agencies: WordPress health check, margin calculator, comparisons, pricing and priority services.";
export const metadata: Metadata = { title, description, alternates: { canonical: "/resources" }, openGraph: { title, description, url: "/resources" } };
const faq = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: competitorFaqs.resources.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };
const service={"@context":"https://schema.org","@type":"ItemList",name:"Free White-Label Agency Resources"};
export default function Page() { return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(service) }} /><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(faq) }} /><ResourcesPage /></>); }
