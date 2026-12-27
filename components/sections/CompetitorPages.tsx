"use client";
import Link from "next/link";
import { useState } from "react";
const wrap = "mx-auto max-w-6xl px-5 py-16 sm:px-8";
const card = "rounded-2xl border border-black/10 bg-white/70 p-6 shadow-sm";
const btn = "inline-flex rounded-full bg-[#15803d] px-6 py-3 font-bold text-white";
const linkCls = "font-semibold text-[#15803d] underline";
const priority: [string, string, string][] = [
  ["White-label WordPress development", "/services/white-label-wordpress-development", "Fixed-price WordPress and WooCommerce builds under your brand."],
  ["White-label WordPress maintenance", "/services/white-label-wordpress-maintenance", "Updates, backups, security, edits and reporting you can resell."],
  ["White-label SEO services", "/services/white-label-seo-services", "Technical SEO, content and reporting for agency clients."],
  ["White-label Google Ads management", "/services/white-label-google-ads-management", "Campaign build and management with white-label reporting."],
  ["White-label Shopify development", "/services/white-label-shopify-development", "Shopify stores, themes and customisation under your brand."],
  ["White-label Laravel development", "/services/white-label-laravel-development", "Laravel apps, portals and integrations for agency clients."],
];
function PriorityLinks() {
  return (<section className="mt-12"><h2 className="text-3xl font-bold">Priority white-label services</h2><div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{priority.map(([t, h, d]) => (<Link key={h} href={h} className={card}><span className="font-bold">{t}</span><span className="mt-2 block opacity-80">{d}</span></Link>))}</div></section>);
}
function Related() {
  const links: [string, string][] = [["White-label WordPress services hub", "/services/white-label-wordpress-services"], ["Free WordPress health check", "/tools/free-wordpress-health-check"], ["White-label margin calculator", "/tools/white-label-margin-calculator"], ["Free agency resources", "/resources"], ["SoftVolt vs GoWP", "/compare/softvolt-vs-gowp"], ["SoftVolt vs WP Buffs", "/compare/softvolt-vs-wp-buffs"], ["SoftVolt vs UnlimitedWP", "/compare/softvolt-vs-unlimitedwp"], ["SoftVolt vs Seahawk", "/compare/softvolt-vs-seahawk"], ["Pricing", "/pricing"], ["Partner programme", "/partner-programme"]];
  return (<nav aria-label="Related white-label resources" className="mt-12 flex flex-wrap gap-3">{links.map(([t, h]) => (<Link key={h} href={h} className="rounded-full border border-black/15 px-4 py-2 font-semibold">{t}</Link>))}</nav>);
}
function Faqs({ items }: { items: { q: string; a: string }[] }) {
  return (<section className="mt-12"><h2 className="text-3xl font-bold">Frequently asked questions</h2><div className="mt-6 space-y-4">{items.map((f) => (<details key={f.q} className={card}><summary className="cursor-pointer font-bold">{f.q}</summary><p className="mt-3 opacity-90">{f.a}</p></details>))}</div></section>);
}
function Cta() {
  return (<section className="mt-12 rounded-3xl bg-[#052e16] p-8 text-white"><h2 className="text-3xl font-bold">Start with one pilot task</h2><p className="mt-3 max-w-2xl opacity-90">Send one real WordPress, Shopify, Laravel, SEO or Google Ads task. You approve a written scope and fixed price before work starts, and delivery stays under your brand.</p><Link href="/contact" className="mt-6 inline-flex rounded-full bg-white px-6 py-3 font-bold text-[#052e16]">Get a fixed-price quote</Link></section>);
}
export const competitorFaqs = {
  gowp: [
    { q: "Is SoftVolt AI a GoWP alternative?", a: "Yes, for agencies that want white-label WordPress maintenance plus production. GoWP focuses on white-label WordPress care plans; SoftVolt combines care and growth plans from $99/month with fixed-price builds from $99 and dedicated team hours from $299/month." },
    { q: "Who should choose GoWP instead?", a: "Choose a dedicated care-plan provider if you only need standardised per-site maintenance at scale and do not need builds, SEO, Google Ads, Shopify or Laravel production." },
    { q: "Can I resell SoftVolt maintenance under my own brand?", a: "Yes. Work, updates and reporting are delivered white-label so your agency keeps the client relationship and sets its own resale price." },
  ],
  seahawk: [
    { q: "Is SoftVolt AI a Seahawk alternative?", a: "Yes, for agencies comparing white-label WordPress development and maintenance partners. SoftVolt adds fixed-price builds, dedicated team hours, SEO, Google Ads, Shopify and Laravel capacity from one named producer." },
    { q: "Who should choose Seahawk instead?", a: "Choose Seahawk if its published plans, processes or platform coverage match your exact workflow better. Compare scope, turnaround and total monthly cost before committing." },
    { q: "Can I start small before switching partners?", a: "Yes. Start with one pilot task at a fixed price, judge quality and communication, then move recurring work only if it fits." },
  ],
  maintenance: [
    { q: "What does white-label WordPress maintenance include?", a: "Core, theme and plugin updates, backups, uptime and security checks, small content edits, performance checks and white-label reporting, scoped in writing before the plan starts." },
    { q: "How much does white-label WordPress maintenance cost?", a: "SoftVolt care plans start at $99/month, with Grow at $199/month and Grow + AI at $299/month. See the pricing page for current scope." },
    { q: "Will my clients know SoftVolt does the work?", a: "No. Delivery and reporting are white-label under your agency brand, and you keep the client relationship." },
    { q: "Can maintenance cover WooCommerce stores?", a: "Yes. WooCommerce updates, checkout checks and store edits can be included when they are written into the agreed scope." },
  ],
  hub: [
    { q: "What are white-label WordPress services?", a: "WordPress development, maintenance, support, SEO and related production delivered by a partner under your agency brand, so you can resell it without hiring in-house." },
    { q: "Which services can agencies resell through SoftVolt?", a: "WordPress development and maintenance, SEO, Google Ads management, Shopify development and Laravel development, as fixed-price builds or dedicated team hours." },
    { q: "How do I price white-label services for clients?", a: "Use the free white-label margin calculator to model your buy price, resale price and margin before you quote." },
  ],
  health: [
    { q: "Is the WordPress health check really free?", a: "Yes. The checklist runs in your browser, needs no account and stores nothing. It is a self-assessment, not a security scan of your server." },
    { q: "What should I fix first after the health check?", a: "Fix backups, updates and security basics first, then performance, SEO and conversion issues. Send the result through the contact form for a fixed-price fix plan." },
  ],
  resources: [
    { q: "Are these agency resources free?", a: "Yes. The margin calculator, WordPress health check, comparison guides and blog resources are free to use with no account required." },
    { q: "Which resource should a white-label agency use first?", a: "Start with the margin calculator to price resale offers, then the health check to find maintenance work you can sell to existing clients." },
  ],
};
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
  return (<main className={wrap}><p className="font-semibold uppercase tracking-wide text-[#15803d]">Comparison - checked December 28, 2026</p><h1 className="mt-3 text-4xl font-bold sm:text-5xl">SoftVolt AI vs {name}</h1><p className="mt-5 max-w-3xl text-lg opacity-90">{g ? "GoWP is a white-label WordPress care provider for agencies. SoftVolt AI combines white-label WordPress maintenance with fixed-price builds, dedicated team hours, SEO, Google Ads, Shopify and Laravel production. Choose dedicated per-site care for standardised maintenance only; choose SoftVolt when you also need production and growth work." : "Seahawk is a white-label WordPress partner for agencies. SoftVolt AI covers WordPress development and maintenance plus SEO, Google Ads, Shopify and Laravel, as fixed-price builds or dedicated team hours. Compare scope, turnaround and total cost, then pilot one task before switching volume."}</p><div className="mt-8 overflow-x-auto"><table className="w-full min-w-[640px] border-collapse text-left"><thead><tr className="border-b border-black/20"><th className="p-3"></th><th className="p-3">SoftVolt AI</th><th className="p-3">{name}</th></tr></thead><tbody>{rows.map((r) => (<tr key={r[0]} className="border-b border-black/10 align-top"><th className="p-3">{r[0]}</th><td className="p-3">{r[1]}</td><td className="p-3">{r[2]}</td></tr>))}</tbody></table></div><section className="mt-12 space-y-4"><h2 className="text-3xl font-bold">The honest trade-off</h2><p className="opacity-90">A specialist provider can be the right answer when its exact model matches your workflow. SoftVolt is built for agencies whose client work mixes maintenance with builds and growth: one partner, written scope, fixed price before work starts, and delivery under your brand. Model resale margin in the <Link className={linkCls} href="/tools/white-label-margin-calculator">free margin calculator</Link>, run the <Link className={linkCls} href="/tools/free-wordpress-health-check">free WordPress health check</Link>, and confirm current competitor terms on {g ? <a className={linkCls} href="https://gowp.com/agencies/" rel="noopener noreferrer" target="_blank">GoWP for agencies</a> : <a className={linkCls} href="https://seahawkmedia.com/" rel="noopener noreferrer" target="_blank">Seahawk</a>} before deciding.</p></section><PriorityLinks /><Faqs items={g ? competitorFaqs.gowp : competitorFaqs.seahawk} /><Cta /><Related /></main>);
}
export function MaintenancePage() {
  const items = ["WordPress core, theme and plugin updates", "Scheduled backups and restore checks", "Uptime, security and malware checks", "Small content and WooCommerce edits", "Speed and Core Web Vitals checks", "White-label monthly reporting for your clients"];
  return (<main className={wrap}><p className="font-semibold uppercase tracking-wide text-[#15803d]">White-label WordPress maintenance</p><h1 className="mt-3 text-4xl font-bold sm:text-5xl">White-Label WordPress Maintenance for Agencies</h1><p className="mt-5 max-w-3xl text-lg opacity-90">Resell WordPress care plans without hiring a support team. SoftVolt handles updates, backups, security, edits and reporting under your brand, with care plans from $99/month and written scope before anything starts.</p><div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{items.map((i) => (<div key={i} className={card}><span className="font-bold">{i}</span></div>))}</div><section className="mt-12 space-y-4"><h2 className="text-3xl font-bold">How agencies resell it</h2><p className="opacity-90">Package maintenance as your own monthly care plan, set your resale price with the <Link className={linkCls} href="/tools/white-label-margin-calculator">margin calculator</Link>, and use the <Link className={linkCls} href="/tools/free-wordpress-health-check">free health check</Link> to find fixable issues on existing client sites. When a site needs more than maintenance, the same partner covers <Link className={linkCls} href="/services/white-label-wordpress-development">WordPress development</Link>, <Link className={linkCls} href="/services/white-label-seo-services">SEO</Link> and <Link className={linkCls} href="/services/white-label-google-ads-management">Google Ads</Link>.</p><p className="opacity-90">Comparing providers? Read <Link className={linkCls} href="/compare/softvolt-vs-gowp">SoftVolt vs GoWP</Link>, <Link className={linkCls} href="/compare/softvolt-vs-wp-buffs">vs WP Buffs</Link>, <Link className={linkCls} href="/compare/softvolt-vs-unlimitedwp">vs UnlimitedWP</Link> and <Link className={linkCls} href="/compare/softvolt-vs-seahawk">vs Seahawk</Link>.</p></section><PriorityLinks /><Faqs items={competitorFaqs.maintenance} /><Cta /><Related /></main>);
}
export function HubPage() {
  return (<main className={wrap}><p className="font-semibold uppercase tracking-wide text-[#15803d]">For agencies and freelancers</p><h1 className="mt-3 text-4xl font-bold sm:text-5xl">White-Label WordPress Services</h1><p className="mt-5 max-w-3xl text-lg opacity-90">One white-label partner for WordPress development, WordPress maintenance, SEO, Google Ads, Shopify and Laravel. Fixed-price builds from $99, care plans from $99/month and dedicated team hours from $299/month, all delivered under your brand.</p><PriorityLinks /><section className="mt-12 space-y-4"><h2 className="text-3xl font-bold">Free tools before you commit</h2><p className="opacity-90">Price your offer with the <Link className={linkCls} href="/tools/white-label-margin-calculator">white-label margin calculator</Link>, audit a client site with the <Link className={linkCls} href="/tools/free-wordpress-health-check">free WordPress health check</Link>, and browse <Link className={linkCls} href="/resources">free agency resources</Link> and honest comparisons with GoWP, WP Buffs, UnlimitedWP and Seahawk.</p></section><Faqs items={competitorFaqs.hub} /><Cta /><Related /></main>);
}
const checks = ["Automatic backups run and a restore has been tested", "WordPress core, themes and plugins are up to date", "Admin accounts use strong passwords and two-factor login", "A security or malware scan has run this month", "SSL is active and the site forces HTTPS", "Pages load fast on mobile and images are compressed", "Contact forms and checkout have been test-submitted", "SEO titles, meta descriptions and sitemap are in place", "Analytics and Search Console are connected", "A named person owns monthly maintenance and reporting"];
export function HealthCheckPage() {
  const [done, setDone] = useState<boolean[]>(checks.map(() => false));
  const score = Math.round((done.filter(Boolean).length / checks.length) * 100);
  return (<main className={wrap}><p className="font-semibold uppercase tracking-wide text-[#15803d]">Free tool - no account needed</p><h1 className="mt-3 text-4xl font-bold sm:text-5xl">Free WordPress Health Check</h1><p className="mt-5 max-w-3xl text-lg opacity-90">Tick what is already true for a client site. You get an instant health score and a fix list you can resell as white-label WordPress maintenance. Nothing is stored or sent.</p><p className="mt-8 text-2xl font-bold" aria-live="polite">Health score: {score}%</p><div className="mt-4 h-4 overflow-hidden rounded-full bg-black/10"><div className="h-full bg-[#15803d]" style={{ width: score + "%" }} /></div><div className="mt-8 space-y-3">{checks.map((c, i) => (<label key={c} className={card + " flex cursor-pointer items-start gap-3"}><input type="checkbox" className="mt-1 h-5 w-5" checked={done[i]} onChange={() => setDone(done.map((v, j) => (j === i ? !v : v)))} /><span className="font-semibold">{c}</span></label>))}</div><section className="mt-10 space-y-4"><h2 className="text-3xl font-bold">What to do with your score</h2><p className="opacity-90">{score === 100 ? "Excellent. Package this as a monthly care plan and keep reporting it under your brand." : "Every unticked item is sellable maintenance work. Send us the site and the gaps for a written, fixed-price fix plan, then resell it under your brand."}</p><div className="flex flex-wrap gap-3"><Link href="/contact" className={btn}>Get a fixed-price fix plan</Link><Link href="/services/white-label-wordpress-maintenance" className={btn}>White-label maintenance</Link></div></section><Faqs items={competitorFaqs.health} /><Related /></main>);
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
  return (<main className={wrap}><p className="font-semibold uppercase tracking-wide text-[#15803d]">Free agency resources</p><h1 className="mt-3 text-4xl font-bold sm:text-5xl">Free White-Label Agency Resources</h1><p className="mt-5 max-w-3xl text-lg opacity-90">Free tools, comparison guides and pricing resources for agencies reselling WordPress maintenance, development, SEO, Google Ads, Shopify and Laravel services. No account and no paid tools required.</p><div className="mt-8 grid gap-4 sm:grid-cols-2">{res.map(([t, h, d]) => (<Link key={h} href={h} className={card}><span className="font-bold">{t}</span><span className="mt-2 block opacity-80">{d}</span></Link>))}</div><PriorityLinks /><Faqs items={competitorFaqs.resources} /><Cta /><Related /></main>);
}
