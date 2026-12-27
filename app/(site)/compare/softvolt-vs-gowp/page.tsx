import type { Metadata } from "next";
import { JsonLd } from "@/components/seo/JsonLd";
import { CompetitorCompare, competitorFaqs } from "@/components/sections/CompetitorPages";
import { buildMetadata } from "@/lib/seo/titles";
import { faqSchema } from "@/lib/seo/schema";
const title="SoftVolt AI vs GoWP: White-Label WordPress Compared";
const description="SoftVolt AI vs GoWP compared: white-label WordPress maintenance, builds, pricing models and best fit for agencies.";
export const metadata: Metadata = buildMetadata({title,description,path:"/compare/softvolt-vs-gowp"});
export default function Page(){return(<><JsonLd data={faqSchema(competitorFaqs.gowp)}/><CompetitorCompare kind="gowp"/></>);}
