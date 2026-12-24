import type { Metadata } from "next";
import { ComparePage } from "@/components/sections/GrowthPages";
export const metadata: Metadata = { title: "SoftVolt AI vs WP Buffs: Honest Comparison | SoftVolt AI", description: "SoftVolt AI builds, team hours and care/growth plans from $99/mo vs WP Buffs per-site care plans at $89-$359/mo. Published prices checked December 25, 2026.", alternates: { canonical: "/compare/softvolt-vs-wp-buffs" } };
export default function Page() { return <ComparePage kind="wpbuffs" />; }
