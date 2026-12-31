import type { Metadata } from "next";
import { MaintenancePage } from "@/components/sections/WordPressCarePages";
import { competitorFaqs } from "@/content/competitor-faqs";
const title = "White-Label WordPress Maintenance for Agencies";
const description = "Resell white-label WordPress maintenance: updates, backups, security, edits and reporting under your brand. Care plans from $99/month.";
export const metadata: Metadata = { title, description, alternates: { canonical: "/services/white-label-wordpress-maintenance" }, openGraph: { title, description, url: "/services/white-label-wordpress-maintenance" } };
const faq = { "@context": "https://schema.org", "@type": "FAQPage", mainEntity: competitorFaqs.maintenance.map((f) => ({ "@type": "Question", name: f.q, acceptedAnswer: { "@type": "Answer", text: f.a } })) };
const service={"@context":"https://schema.org","@type":"Service",name:"White-Label WordPress Maintenance",serviceType:"WordPress maintenance",provider:{"@type":"Organization",name:"SoftVolt AI",url:"https://www.softvoltai.com"},areaServed:"Worldwide",offers:{"@type":"Offer",price:"99",priceCurrency:"USD",url:"https://www.softvoltai.com/pricing"}};
export default function Page() { return (<><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(service) }} /><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(faq) }} /><MaintenancePage /></>); }
