import Link from "@/components/ui/Link";
import { Button } from "@/components/ui/Button";
import { PageHero } from "@/components/ui/PageHero";
import { SectionHeading } from "@/components/ui/SectionHeading";
import { FaqList } from "@/components/sections/Faq";
import { CtaBand } from "@/components/sections/CtaBand";
import { competitorFaqs } from "@/content/competitor-faqs";

/**
 * The two WordPress landing pages for agencies: maintenance, and the hub above
 * it. Prices and plan contents are the ones on /pricing, and the monthly
 * routine is the one described on /services/website-maintenance.
 */

const a = "font-semibold text-accent underline underline-offset-4";

function Cards({ items }: { items: { title: string; text: string; href?: string }[] }) {
  return (
    <ul className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {items.map((item) => (
        <li key={item.title} className="card p-6">
          <h3 className="ui text-[18px] font-bold leading-snug text-ink">
            {item.href ? (
              <Link href={item.href} className="hover:text-accent">
                {item.title} <span aria-hidden="true">→</span>
              </Link>
            ) : (
              item.title
            )}
          </h3>
          <p className="mt-3 text-[15px] leading-relaxed text-muted">{item.text}</p>
        </li>
      ))}
    </ul>
  );
}

function Questions({ title, faqs }: { title: string; faqs: { q: string; a: string }[] }) {
  return (
    <section className="section container-x">
      <SectionHeading eyebrow="Questions" title={title} />
      <FaqList faqs={faqs} className="mt-10" />
    </section>
  );
}

const routine = [
  { title: "Updates on staging first", text: "WordPress core, themes and plugins are updated on a staging copy, checked, then applied to the live site." },
  { title: "Backups that restore", text: "Daily backups are stored away from the server, and we run a test restore, because a backup nobody has tested is a guess." },
  { title: "Security monitoring", text: "Malware scans, login protection, file change alerts and checks for abandoned or vulnerable plugins." },
  { title: "Uptime and speed", text: "The site is watched for downtime, and Core Web Vitals are tracked so a slow plugin or heavy image is caught early." },
  { title: "Forms and checkout", text: "Contact forms and, on stores, the checkout are tested after updates. A broken form costs leads without anyone noticing." },
  { title: "Small edits", text: "Text, image and layout changes within the plan, so your client does not need a new quote for every small request." },
];

const plans = [
  { name: "Care", price: "$99", for: "Keep a finished site updated, backed up and secure", adds: "Tested updates, daily off-site backups, security and uptime monitoring, small edits, branded monthly report" },
  { name: "Grow", price: "$199", for: "Care plus SEO that gets the site found", adds: "Everything in Care, technical and on-page SEO, content shaped for AI answers, Google Business Profile and local SEO, rankings report" },
  { name: "Grow + AI", price: "$299", for: "Grow plus an AI agent that answers and books leads", adds: "Everything in Grow, AI chat and voice agent, calendar bookings, two n8n lead automations" },
];

export function MaintenancePage() {
  return (
    <>
      <PageHero
        crumbs={[
          { name: "Services", href: "/services" },
          { name: "WordPress maintenance", href: "/services/white-label-wordpress-maintenance" },
        ]}
        eyebrow="White-label · care plans"
        title="White-label WordPress maintenance for agencies"
        lede="Sell WordPress care plans without hiring a support team. We handle updates, backups, security, small edits and the monthly report under your brand, from $99 a month per site."
        highlights={[
          { label: "Care plan", value: "From $99 a month" },
          { label: "Updates", value: "Tested on staging first" },
          { label: "Contract", value: "Month to month" },
        ]}
      />

      <section className="section container-x">
        <SectionHeading eyebrow="What is included" title="What happens on each site every month" lede="The same routine each month, written down, so you can show your client exactly what they paid for." />
        <Cards items={routine} />
      </section>

      <section className="section section-alt">
        <div className="container-x">
          <SectionHeading
            eyebrow="Plans"
            title="White-label WordPress care plans and prices"
            lede="Prices are per client site, billed monthly. Ten sites or more on the same plan get 10% off."
            aside={<Button href="/pricing" variant="secondary">See full pricing</Button>}
          />
          <div className="card mt-10 overflow-x-auto" tabIndex={0} role="region" aria-label="Care plan prices">
            <table className="w-full min-w-[680px] border-collapse text-left text-[15px]">
              <thead>
                <tr className="border-b border-line-strong">
                  <th scope="col" className="p-5">Plan</th>
                  <th scope="col" className="p-5">Price per site</th>
                  <th scope="col" className="p-5">Best for</th>
                  <th scope="col" className="p-5">What is in it</th>
                </tr>
              </thead>
              <tbody>
                {plans.map((plan) => (
                  <tr key={plan.name} className="border-b border-line align-top last:border-0">
                    <th scope="row" className="p-5 font-bold text-ink">{plan.name}</th>
                    <td className="whitespace-nowrap p-5 font-bold text-accent">{plan.price} a month</td>
                    <td className="p-5 text-muted">{plan.for}</td>
                    <td className="p-5 text-muted">{plan.adds}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <section className="section container-x">
        <div className="grid gap-10 lg:grid-cols-12 lg:gap-12">
          <div className="prose-site lg:col-span-8">
            <h2>How agencies resell WordPress maintenance</h2>
            <p>
              You buy the plan at our price, set your own price, and keep the difference. For example, a $99 Care plan sold to your client at $199 leaves $100 a month for each site, before your own time. Try your own numbers in the{" "}
              <Link href="/tools/white-label-margin-calculator">white-label margin calculator</Link>.
            </p>
            <p>
              Handover is a good moment to offer it, because the client has just seen how much work went into the site. For clients you already have, run the <Link href="/tools/free-wordpress-health-check">free WordPress health check</Link> first: every gap it shows is work you can offer to fix.
            </p>
            <h2>Taking over a site you did not build</h2>
            <p>
              Before a site joins a plan we run a short audit: plugin list and versions, hosting, backups, security, speed and anything that looks risky. You get the findings in writing, and one-off fixes are priced separately. A site that is already hacked goes through <Link href="/services/wordpress-security-malware-cleanup">WordPress malware cleanup</Link> first, and a broken one through <Link href="/services/website-rescue-and-fixes">website rescue</Link>.
            </p>
            <h2>WooCommerce stores need more care</h2>
            <p>
              We test the checkout after updates and treat payment plugins with extra caution, because a silent failure costs sales. Restoring a store is different too: rolling back the whole database would delete the orders placed since the backup, so we plan a restore around the order data. New store features are quoted as <Link href="/services/woocommerce-development">WooCommerce development</Link>.
            </p>
            <h2>What the monthly report shows</h2>
            <p>
              Updates applied, backups taken, uptime, security findings, speed and the changes made, with your agency’s logo on it. Send it as it is or build your own report from it. Our name is not on it, and we never contact your client.
            </p>
          </div>
          <aside className="lg:col-span-4">
            <div className="card p-6 lg:sticky lg:top-28">
              <h2 className="ui text-[18px] font-bold text-ink">Not only WordPress?</h2>
              <p className="mt-3 text-[15px] leading-relaxed text-muted">
                For Shopify, Webflow and mixed portfolios, see <Link href="/services/website-maintenance" className={a}>white-label website maintenance</Link>.
              </p>
              <h2 className="ui mt-6 text-[18px] font-bold text-ink">Comparing providers?</h2>
              <ul className="mt-3 grid gap-2 text-[15px]">
                <li><Link href="/compare/softvolt-vs-gowp" className={a}>SoftVolt vs GoWP</Link></li>
                <li><Link href="/compare/softvolt-vs-wp-buffs" className={a}>SoftVolt vs WP Buffs</Link></li>
                <li><Link href="/compare/softvolt-vs-unlimitedwp" className={a}>SoftVolt vs UnlimitedWP</Link></li>
                <li><Link href="/compare/softvolt-vs-seahawk" className={a}>SoftVolt vs Seahawk</Link></li>
              </ul>
            </div>
          </aside>
        </div>
      </section>

      <Questions title="White-label WordPress maintenance questions" faqs={competitorFaqs.maintenance} />
      <CtaBand copy={{ pill: "Start small", heading: "Put one client site on a care plan.", accent: "Judge the work first.", lede: "Send us one site. You get a written scope and a fixed monthly price before anything starts." }} />
    </>
  );
}

const services = [
  { title: "White-label WordPress development", href: "/services/white-label-wordpress-development", text: "Fixed-price WordPress builds from your approved design, from $199." },
  { title: "White-label WordPress maintenance", href: "/services/white-label-wordpress-maintenance", text: "Updates, backups, security, edits and a branded report, from $99 a month per site." },
  { title: "WooCommerce development", href: "/services/woocommerce-development", text: "Stores built from your design, with the checkout tested end to end, from $399." },
  { title: "Elementor development", href: "/services/elementor-development", text: "Elementor builds your client can edit without breaking the layout." },
  { title: "WordPress plugin development", href: "/services/wordpress-plugin-development", text: "Custom plugins when an off-the-shelf one does not fit the job." },
  { title: "Headless WordPress", href: "/services/headless-wordpress-development", text: "WordPress for editing and a Next.js front end for speed, from $499." },
  { title: "Malware cleanup", href: "/services/wordpress-security-malware-cleanup", text: "Hacked sites cleaned, then hardened so the same hole is closed." },
  { title: "Website migration", href: "/services/website-migration", text: "Old URLs mapped and redirected, with launch checks in Search Console." },
  { title: "White-label SEO", href: "/services/white-label-seo-services", text: "Technical fixes, on-page work and reporting, from $199 a month per site." },
];

const steps = [
  { title: "1. Send the brief", text: "A design, a site address or a list of fixes is enough. We reply within one business day." },
  { title: "2. Approve the scope", text: "Within two business days you get a written scope with a fixed price. Nothing starts until you approve it." },
  { title: "3. Get it under your brand", text: "We build, test against a checklist and hand over with your agency’s name on it. We never contact your client." },
];

export function HubPage() {
  return (
    <>
      <PageHero
        crumbs={[
          { name: "Services", href: "/services" },
          { name: "White-label WordPress services", href: "/services/white-label-wordpress-services" },
        ]}
        eyebrow="For agencies and freelancers"
        title="White-label WordPress services"
        lede="One partner for WordPress builds, stores, plugins, care plans and SEO, all delivered under your brand. Fixed-price builds start at $99 and care plans at $99 a month."
        highlights={[
          { label: "Builds", value: "Fixed price, from $99" },
          { label: "Care plans", value: "From $99 a month" },
          { label: "Scope & quote", value: "Within 2 business days" },
        ]}
      />

      <section className="section container-x">
        <SectionHeading eyebrow="Services" title="WordPress work you can resell" lede="Pick one service for one client, or combine them. Each is scoped and priced in writing first." />
        <Cards items={services} />
      </section>

      <section className="section section-alt">
        <div className="container-x">
          <SectionHeading eyebrow="How it works" title="From brief to handover in three steps" />
          <Cards items={steps} />
        </div>
      </section>

      <section className="section container-x">
        <div className="prose-site max-w-[72ch]">
          <h2>One-off build, care plan or monthly team?</h2>
          <p>
            <strong>One defined website:</strong> a fixed-price build is the easiest to resell, because you know your cost before you quote your client.
          </p>
          <p>
            <strong>Sites that are already live:</strong> a <Link href="/services/white-label-wordpress-maintenance">care plan</Link> turns finished projects into monthly income and keeps you in touch with the client.
          </p>
          <p>
            <strong>Steady work every month:</strong> a dedicated team starts at $299 a month and can cover builds and edits across your clients. The <Link href="/pricing">pricing page</Link> lists what each plan includes.
          </p>
          <p>
            Work out the margin on each option with the <Link href="/tools/white-label-margin-calculator">margin calculator</Link>, or read how to <Link href="/blog/how-to-choose-a-white-label-web-development-partner">choose a white-label partner</Link> before you decide. We also cover <Link href="/services/shopify-development">Shopify</Link>, <Link href="/services/laravel-development">Laravel</Link> and <Link href="/services/white-label-google-ads-management">Google Ads</Link>.
          </p>
        </div>
      </section>

      <Questions title="White-label WordPress services questions" faqs={competitorFaqs.hub} />
      <CtaBand copy={{ pill: "Start small", heading: "Send one WordPress task.", accent: "See how we work.", lede: "You approve a written scope and a fixed price before work starts, and delivery stays under your brand." }} />
    </>
  );
}
