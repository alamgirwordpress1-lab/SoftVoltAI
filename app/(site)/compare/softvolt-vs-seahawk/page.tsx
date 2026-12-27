import type { Metadata } from "next";
import { JsonLd } from "@/components/seo/JsonLd";
import { CompetitorCompare, competitorFaqs } from "@/components/sections/CompetitorPages";
import { buildMetadata } from "@/lib/seo/titles";
import { faqSchema } from "@/lib/seo/schema";
const title="SoftVolt AI vs Seahawk: White-Label WordPress Compared";
const description="SoftVolt AI vs Seahawk compared: white-label WordPress development, maintenance, SEO, Google Ads, Shopify and Laravel for agencies.";
export const metadata: Metadata = buildMetadata({title,description,path:"/compare/softvolt-vs-seahawk"});
export default function Page(){return(<><JsonLd data={faqSchema(competitorFaqs.seahawk)}/><CompetitorCompare kind="seahawk"/></>);}
