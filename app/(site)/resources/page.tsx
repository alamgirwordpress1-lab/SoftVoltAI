import type { Metadata } from "next";
import { JsonLd } from "@/components/seo/JsonLd";
import { ResourcesPage, competitorFaqs } from "@/components/sections/CompetitorPages";
import { buildMetadata } from "@/lib/seo/titles";
import { faqSchema } from "@/lib/seo/schema";
const title="Free White-Label Agency Resources and Tools";
const description="Free tools and guides for white-label agencies: WordPress health check, margin calculator, comparisons, pricing and priority services.";
export const metadata: Metadata = buildMetadata({title,description,path:"/resources"});
const list={"@context":"https://schema.org","@type":"ItemList",name:"Free White-Label Agency Resources",itemListElement:["/tools/free-wordpress-health-check","/tools/white-label-margin-calculator","/services/white-label-wordpress-services","/compare/softvolt-vs-gowp","/compare/softvolt-vs-seahawk"].map((p,i)=>({"@type":"ListItem",position:i+1,url:"https://www.softvoltai.com"+p}))};
export default function Page(){return(<><JsonLd data={list}/><JsonLd data={faqSchema(competitorFaqs.resources)}/><ResourcesPage/></>);}
