import type { Metadata } from "next";
import { HealthCheckPage } from "@/components/sections/CompetitorPages";
import { competitorFaqs } from "@/content/competitor-faqs";
const title = "Free WordPress Health Check for Agencies";
const description = "Free WordPress health check: score backups, updates, security, speed, SEO and maintenance in minutes. No account needed.";
export const metadata: Metadata = { title, description, alternates: { canonical: "/tools/free-wordpress-health-check" }, openGraph: { title, description, url: "/tools/free-wordpress-health-check" } };
const faq = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: competitorFaqs.health.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };
const service={"@context":"https://schema.org","@type":"WebApplication",name:"Free WordPress Health Check",applicationCategory:"BusinessApplication",operatingSystem:"Web",offers:{"@type":"Offer",price:"0",priceCurrency:"USD"}};
export default function Page() { return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(service) }} /><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(faq) }} /><HealthCheckPage /></>); }
