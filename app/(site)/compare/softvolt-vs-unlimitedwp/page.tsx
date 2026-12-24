import type { Metadata } from "next";
import { ComparePage } from "@/components/sections/GrowthPages";
export const metadata: Metadata = { title: "SoftVolt AI vs UnlimitedWP: Honest Comparison | SoftVolt AI", description: "Fixed-price white-label builds from $99 and team from $299/mo vs UnlimitedWP unlimited-task plans at $747-$2,997/mo. Published prices checked December 25, 2026.", alternates: { canonical: "/compare/softvolt-vs-unlimitedwp" } };
export default function Page() { return <ComparePage kind="unlimitedwp" />; }
