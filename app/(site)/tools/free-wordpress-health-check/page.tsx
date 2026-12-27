import type { Metadata } from "next";
import { JsonLd } from "@/components/seo/JsonLd";
import { HealthCheckPage, competitorFaqs } from "@/components/sections/CompetitorPages";
import { buildMetadata } from "@/lib/seo/titles";
import { faqSchema } from "@/lib/seo/schema";
const title="Free WordPress Health Check for Agencies";
const description="Free WordPress health check: score backups, updates, security, speed, SEO and maintenance in minutes. No account needed.";
export const metadata: Metadata = buildMetadata({title,description,path:"/tools/free-wordpress-health-check"});
const app={"@context":"https://schema.org","@type":"WebApplication",name:"Free WordPress Health Check",applicationCategory:"BusinessApplication",operatingSystem:"Web",offers:{"@type":"Offer",price:"0",priceCurrency:"USD"}};
export default function Page(){return(<><JsonLd data={app}/><JsonLd data={faqSchema(competitorFaqs.health)}/><HealthCheckPage/></>);}
