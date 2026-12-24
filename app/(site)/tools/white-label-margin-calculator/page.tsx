import type { Metadata } from "next";
import { MarginCalculator } from "@/components/sections/GrowthPages";
export const metadata: Metadata = { title: "White-Label Margin Calculator for Agencies | SoftVolt AI", description: "Enter your resale price and see gross profit and margin at SoftVolt AI white-label costs: builds from $199 and dedicated team from $299/month.", alternates: { canonical: "/tools/white-label-margin-calculator" } };
export default function Page() { return <MarginCalculator />; }
