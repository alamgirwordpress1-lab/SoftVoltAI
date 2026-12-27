import type { Metadata } from "next";
import { JsonLd } from "@/components/seo/JsonLd";
import { HubPage, competitorFaqs } from "@/components/sections/CompetitorPages";
import { buildMetadata } from "@/lib/seo/titles";
import { faqSchema } from "@/lib/seo/schema";
const title="White-Label WordPress Services for Agencies";
const description="White-label WordPress development, maintenance, SEO, Google Ads, Shopify and Laravel services for agencies. Builds from $99, care from $99/month.";
export const metadata: Metadata = buildMetadata({title,description,path:"/services/white-label-wordpress-services"});
const service={"@context":"https://schema.org","@type":"Service",name:"White-Label WordPress Services",serviceType:"White-label WordPress, SEO, Google Ads, Shopify and Laravel services",provider:{"@type":"Organization",name:"SoftVolt AI",url:"https://www.softvoltai.com"},areaServed:"Worldwide"};
export default function Page(){return(<><JsonLd data={service}/><JsonLd data={faqSchema(competitorFaqs.hub)}/><HubPage/></>);}
