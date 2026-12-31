"use client";
import Link from "next/link";
import { useState } from "react";
import { competitorFaqs } from "@/content/competitor-faqs";
const wrap = "container-x py-16 sm:py-20";
const card = "card p-6";
const btn = "ui inline-flex items-center justify-center rounded-md bg-ink px-5 py-3 text-[15px] font-semibold text-paper hover:bg-ink-hover";
const linkCls = "font-semibold text-accent underline underline-offset-4";
const priority: [string, string, string][] = [
  ["White-label WordPress development", "/services/white-label-wordpress-development", "Fixed-price WordPress and WooCommerce builds under your brand."],
  ["White-label WordPress maintenance", "/services/white-label-wordpress-maintenance", "Updates, backups, security, edits and reporting you can resell."],
  ["White-label SEO services", "/services/white-label-seo-services", "Technical SEO, content and reporting for agency clients."],
  ["White-label Google Ads management", "/services/white-label-google-ads-management", "Campaign build and management with white-label reporting."],
  ["White-label Shopify development", "/services/shopify-development", "Shopify stores, themes and customisation under your brand."],
  ["White-label Laravel development", "/services/laravel-development", "Laravel apps, portals and integrations for agency clients."],
];
function PriorityLinks() {
  return (<section className="mt-12"><h2 className="display display-md">Priority white-label services</h2><div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{priority.map(([t, h, d]) => (<Link key={h} href={h} className={card}><span className="font-bold">{t}</span><span className="mt-2 block opacity-80">{d}</span></Link>))}</div></section>);
}
function Related() {
  const links: [string, string][] = [["White-label WordPress services hub", "/services/white-label-wordpress-services"], ["Free WordPress health check", "/tools/free-wordpress-health-check"], ["White-label margin calculator", "/tools/white-label-margin-calculator"], ["Free agency resources", "/resources"], ["SoftVolt vs GoWP", "/compare/softvolt-vs-gowp"], ["SoftVolt vs WP Buffs", "/compare/softvolt-vs-wp-buffs"], ["SoftVolt vs UnlimitedWP", "/compare/softvolt-vs-unlimitedwp"], ["SoftVolt vs Seahawk", "/compare/softvolt-vs-seahawk"], ["Pricing", "/pricing"], ["Partner programme", "/partner-programme"]];
  return (<nav aria-label="Related white-label resources" className="mt-12 flex flex-wrap gap-3">{links.map(([t, h]) => (<Link key={h} href={h} className="rounded-full border border-line-strong px-4 py-2 font-semibold">{t}</Link>))}</nav>);
}
function Faqs({ items }: { items: { q: string; a: string }[] }) {
  return (<section className="mt-12"><h2 className="display display-md">Frequently asked questions</h2><div className="mt-6 space-y-4">{items.map((f) => (<details key={f.q} className={card}><summary className="cursor-pointer font-bold">{f.q}</summary><p className="mt-3 opacity-90">{f.a}</p></details>))}</div></section>);
}
function Cta() {
  return (<section className="mt-12 rounded-3xl bg-er-bg p-8 text-er-ink"><h2 className="display display-md">Start with one pilot task</h2><p className="mt-3 max-w-2xl opacity-90">Send one real WordPress, Shopify, Laravel, SEO or Google Ads task. You approve a written scope and fixed price before work starts, and delivery stays under your brand.</p><Link href="/contact" className="mt-6 inline-flex rounded-full bg-volt px-6 py-3 font-bold text-er-bg">Get a fixed-price quote</Link></section>);
}
export function CompetitorCompare({ kind }: { kind: "gowp" | "seahawk" }) {
  const g = kind === "gowp";
  const name = g ? "GoWP" : "Seahawk";
  const rows: [string, string, string][] = g ? [
    ["Model", "Care/growth plans plus fixed-price builds and team hours", "White-label WordPress care plans for agencies"],
    ["Published SoftVolt price", "Care $99/mo, Grow $199/mo, Grow + AI $299/mo; builds $99-$499+", "Per-site care pricing; confirm current plans on GoWP"],
    ["Scope beyond maintenance", "WordPress builds, SEO, Google Ads, Shopify and Laravel", "Primarily WordPress care, support and edits"],
    ["Best fit", "Agencies reselling maintenance plus production and growth", "Agencies reselling standardised care per client site"],
    ["Producer", "Named producer: Alamgir Hossain", "Team-based service"],
  ] : [
    ["Model", "Fixed-price builds, team hours and care/growth plans", "White-label WordPress development and maintenance partner"],
    ["Published SoftVolt price", "Builds $99-$499+; team $299-$499/mo; care from $99/mo", "Plan and project pricing; confirm current rates on Seahawk"],
    ["Scope beyond WordPress", "SEO, Google Ads, Shopify and Laravel from one partner", "WordPress-led services; confirm platform coverage"],
    ["Best fit", "Agencies wanting one partner across build, care and growth", "Agencies wanting a WordPress-focused delivery partner"],
    ["Producer", "Named producer: Alamgir Hossain", "Team-based service"],
  ];
  return (<div className={wrap}><p className="eyebrow">Comparison - checked December 28, 2026</p><h1 className="mt-3 display display-lg max-w-[24ch]">SoftVolt AI vs {name}</h1><p className="mt-5 max-w-3xl text-lg opacity-90">{g ? "GoWP is a white-label WordPress care provider for agencies. SoftVolt AI combines white-label WordPress maintenance with fixed-price builds, dedicated team hours, SEO, Google Ads, Shopify and Laravel production. Choose dedicated per-site care for standardised maintenance only; choose SoftVolt when you also need production and growth work." : "Seahawk is a white-label WordPress partner for agencies. SoftVolt AI covers WordPress development and maintenance plus SEO, Google Ads, Shopify and Laravel, as fixed-price builds or dedicated team hours. Compare scope, turnaround and total cost, then pilot one task before switching volume."}</p><div className="mt-8 overflow-x-auto"><table className="w-full min-w-[640px] border-collapse text-left"><thead><tr className="border-b border-line-strong"><th className="p-3"></th><th className="p-3">SoftVolt AI</th><th className="p-3">{name}</th></tr></thead><tbody>{rows.map((r) => (<tr key={r[0]} className="border-b border-line align-top"><th className="p-3">{r[0]}</th><td className="p-3">{r[1]}</td><td className="p-3">{r[2]}</td></tr>))}</tbody></table></div><section className="mt-12 space-y-4"><h2 className="display display-md">The honest trade-off</h2><p className="opacity-90">A specialist provider can be the right answer when its exact model matches your workflow. SoftVolt is built for agencies whose client work mixes maintenance with builds and growth: one partner, written scope, fixed price before work starts, and delivery under your brand. Model resale margin in the <Link className={linkCls} href="/tools/white-label-margin-calculator">free margin calculator</Link>, run the <Link className={linkCls} href="/tools/free-wordpress-health-check">free WordPress health check</Link>, and confirm current competitor terms on {g ? <a className={linkCls} href="https://gowp.com/agencies/" rel="noopener noreferrer" target="_blank">GoWP for agencies</a> : <a className={linkCls} href="https://seahawkmedia.com/" rel="noopener noreferrer" target="_blank">Seahawk</a>} before deciding.</p></section><PriorityLinks /><Faqs items={g ? competitorFaqs.gowp : competitorFaqs.seahawk} /><Cta /><Related /></div>);
}
const checks = ["Automatic backups run and a restore has been tested", "WordPress core, themes and plugins are up to date", "Admin accounts use strong passwords and two-factor login", "A security or malware scan has run this month", "SSL is active and the site forces HTTPS", "Pages load fast on mobile and images are compressed", "Contact forms and checkout have been test-submitted", "SEO titles, meta descriptions and sitemap are in place", "Analytics and Search Console are connected", "A named person owns monthly maintenance and reporting"];
export function HealthCheckPage() {
  const [done, setDone] = useState<boolean[]>(checks.map(() => false));
  const score = Math.round((done.filter(Boolean).length / checks.length) * 100);
  return (<div className={wrap}><p className="eyebrow">Free tool - no account needed</p><h1 className="mt-3 display display-lg max-w-[24ch]">Free WordPress Health Check</h1><p className="mt-5 max-w-3xl text-lg opacity-90">Tick what is already true for a client site. You get an instant health score and a fix list you can resell as white-label WordPress maintenance. Nothing is stored or sent.</p><p className="mt-8 display display-md" aria-live="polite">Health score: {score}%</p><div className="mt-4 h-4 overflow-hidden rounded-full bg-raised"><div className="h-full bg-accent" style={{ width: score + "%" }} /></div><div className="mt-8 space-y-3">{checks.map((c, i) => (<label key={c} className={card + " flex cursor-pointer items-start gap-3"}><input type="checkbox" className="mt-1 h-5 w-5" checked={done[i]} onChange={() => setDone(done.map((v, j) => (j === i ? !v : v)))} /><span className="font-semibold">{c}</span></label>))}</div><section className="mt-10 space-y-4"><h2 className="display display-md">What to do with your score</h2><p className="opacity-90">{score === 100 ? "Excellent. Package this as a monthly care plan and keep reporting it under your brand." : "Every unticked item is sellable maintenance work. Send us the site and the gaps for a written, fixed-price fix plan, then resell it under your brand."}</p><div className="flex flex-wrap gap-3"><Link href="/contact" className={btn}>Get a fixed-price fix plan</Link><Link href="/services/white-label-wordpress-maintenance" className={btn}>White-label maintenance</Link></div></section><Faqs items={competitorFaqs.health} /><Related /></div>);
}
export function ResourcesPage() {
  const res: [string, string, string][] = [
    ["Free WordPress health check", "/tools/free-wordpress-health-check", "Score a client site in minutes and find maintenance work to resell."],
    ["White-label margin calculator", "/tools/white-label-margin-calculator", "Model buy price, resale price and margin before you quote."],
    ["White-label WordPress services hub", "/services/white-label-wordpress-services", "Development, maintenance, SEO, Google Ads, Shopify and Laravel in one place."],
    ["SoftVolt vs GoWP", "/compare/softvolt-vs-gowp", "Honest comparison for agencies reselling WordPress care."],
    ["SoftVolt vs WP Buffs", "/compare/softvolt-vs-wp-buffs", "Per-site care plans compared with builds plus care."],
    ["SoftVolt vs UnlimitedWP", "/compare/softvolt-vs-unlimitedwp", "Unlimited tasks compared with fixed-price builds and team hours."],
    ["SoftVolt vs Seahawk", "/compare/softvolt-vs-seahawk", "White-label WordPress partners compared on scope and model."],
    ["Pricing", "/pricing", "Published build, care and team pricing."],
    ["Blog", "/blog", "White-label, WordPress, SEO and agency growth guides."],
    ["Case studies", "/case-studies", "Proof of delivered white-label work."],
  ];
  return (<div className={wrap}><p className="eyebrow">Free agency resources</p><h1 className="mt-3 display display-lg max-w-[24ch]">Free White-Label Agency Resources</h1><p className="mt-5 max-w-3xl text-lg opacity-90">Free tools, comparison guides and pricing resources for agencies reselling WordPress maintenance, development, SEO, Google Ads, Shopify and Laravel services. No account and no paid tools required.</p><div className="mt-8 grid gap-4 sm:grid-cols-2">{res.map(([t, h, d]) => (<Link key={h} href={h} className={card}><span className="font-bold">{t}</span><span className="mt-2 block opacity-80">{d}</span></Link>))}</div><PriorityLinks /><Faqs items={competitorFaqs.resources} /><Cta /><Related /></div>);
}
