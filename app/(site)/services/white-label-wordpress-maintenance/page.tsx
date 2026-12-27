import type { Metadata } from "next";
import { JsonLd } from "@/components/seo/JsonLd";
import { MaintenancePage, competitorFaqs } from "@/components/sections/CompetitorPages";
import { buildMetadata } from "@/lib/seo/titles";
import { faqSchema } from "@/lib/seo/schema";
const title="White-Label WordPress Maintenance for Agencies";
const description="Resell white-label WordPress maintenance: updates, backups, security, edits and reporting under your brand. Care plans from $99/month.";
export const metadata: Metadata = buildMetadata({title,description,path:"/services/white-label-wordpress-maintenance"});
const service={"@context":"https://schema.org","@type":"Service",name:"White-Label WordPress Maintenance",serviceType:"WordPress maintenance",provider:{"@type":"Organization",name:"SoftVolt AI",url:"https://www.softvoltai.com"},areaServed:"Worldwide",offers:{"@type":"Offer",price:"99",priceCurrency:"USD",url:"https://www.softvoltai.com/pricing"}};
export default function Page(){return(<><JsonLd data={service}/><JsonLd data={faqSchema(competitorFaqs.maintenance)}/><MaintenancePage/></>);}
