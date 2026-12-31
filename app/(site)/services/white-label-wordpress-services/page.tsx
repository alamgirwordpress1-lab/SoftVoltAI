import type { Metadata } from "next";
import { HubPage } from "@/components/sections/WordPressCarePages";
import { competitorFaqs } from "@/content/competitor-faqs";
const title = "White-Label WordPress Services for Agencies";
const description = "White-label WordPress development, maintenance, SEO, Google Ads, Shopify and Laravel services for agencies. Builds from $99, care from $99/month.";
export const metadata: Metadata = { title, description, alternates: { canonical: "/services/white-label-wordpress-services" }, openGraph: { title, description, url: "/services/white-label-wordpress-services" } };
const faq = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: competitorFaqs.hub.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };
const service={"@context":"https://schema.org","@type":"Service",name:"White-Label WordPress Services",serviceType:"White-label WordPress, SEO, Google Ads, Shopify and Laravel services",provider:{"@type":"Organization",name:"SoftVolt AI",url:"https://www.softvoltai.com"},areaServed:"Worldwide"};
export default function Page() { return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(service) }} /><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(faq) }} /><HubPage /></>); }
